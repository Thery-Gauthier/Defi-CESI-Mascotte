<?php

declare(strict_types=1);

final class ScenariosUrgence
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @return list<array<string, mixed>> */
    public function fiches(): array
    {
        return [
            $this->fiche('serpent', 'Serpent', 'Le CH2019 signale un serpent de démonstration.', 'environnement', 'critique', 'Détection environnementale simulée'),
            $this->fiche('absence', 'Absence de réponse', 'L\'échéance de confirmation locale est dépassée.', 'communication', 'elevee', 'Absence de confirmation'),
            $this->fiche('sante', 'Santé', 'Le rythme cardiaque simulé dépasse le seuil critique.', 'sante', 'critique', 'Rythme cardiaque hors seuil'),
            $this->fiche('ressources', 'Ressources', 'L\'eau passe au niveau bas puis au niveau critique.', 'ressource', 'critique', 'Ressource basse'),
            $this->fiche('robot', 'Panne robot', 'Le QrX16 passe en panne simulée.', 'robot', 'critique', 'Robot indisponible'),
            $this->fiche('connexion', 'Perte de connexion', 'La liaison est coupée, un événement est mis en file, puis la liaison revient.', 'communication', 'elevee', 'Liaison interrompue'),
        ];
    }

    /** @return array<string, mixed> */
    public function lancer(string $id): array
    {
        $fiche = $this->parId($id);
        $observe = match ($id) {
            'serpent' => $this->serpent(),
            'absence' => $this->absence(),
            'sante' => $this->sante(),
            'ressources' => $this->ressources(),
            'robot' => $this->robot(),
            'connexion' => $this->connexion(),
            default => throw new InvalidArgumentException('Scénario inconnu.'),
        };
        $ecarts = [];
        if (($observe['gravite'] ?? '') !== $fiche['gravite']) {
            $ecarts[] = 'Gravité observée : ' . ($observe['gravite'] ?? 'aucune') . '.';
        }
        if (($observe['type'] ?? '') !== $fiche['type']) {
            $ecarts[] = 'Type observé : ' . ($observe['type'] ?? 'aucun') . '.';
        }
        if (count($observe['alertes_regle'] ?? []) !== 1 && $id !== 'connexion') {
            $ecarts[] = 'Nombre d\'alertes actives pour la règle : ' . count($observe['alertes_regle'] ?? []) . '.';
        }
        $resultat = [
            'fiche' => $fiche,
            'observe' => $observe,
            'reussi' => $ecarts === [],
            'ecarts' => $ecarts,
            'simulation' => true,
        ];
        $journal = [];
        if (is_file($this->c->stockage3()->chemin('scenarios.json'))) {
            $journal = $this->c->stockage3()->lireObjet('scenarios.json')['journal'] ?? [];
        }
        $journal[] = ['id' => $id, 'horodatage' => maintenantUtc(), 'reussi' => $resultat['reussi'], 'ecarts' => $ecarts];
        $this->c->stockage3()->ecrireObjet('scenarios.json', ['journal' => $journal]);

        return $resultat;
    }

    /** @return array<string, mixed> */
    private function serpent(): array
    {
        $robot = $this->ch2019();
        $this->c->robots()->simulerDetectionDanger($robot->id, 'serpent', 'attention');
        $this->c->regles()->evaluer();
        $alertes = $this->activesRegle('R-P2-05');

        return $this->observation($alertes, 'R-P2-05');
    }

    /** @return array<string, mixed> */
    private function absence(): array
    {
        $this->c->teleassistance()->laisserEcheancePasser();
        $alertes = $this->activesRegle('R-PRES');

        return $this->observation($alertes, 'R-PRES');
    }

    /** @return array<string, mixed> */
    private function sante(): array
    {
        $this->c->physiologie()->injecter('rythme_cardiaque', 140);
        $alertes = $this->activesRegle('R-SANTE-FC');

        return $this->observation($alertes, 'R-SANTE-FC');
    }

    /** @return array<string, mixed> */
    private function ressources(): array
    {
        $eau = $this->eau();
        $this->c->ressources()->corrigerQuantite($eau->id, $eau->seuilBas - 0.1, 'scénario eau basse', null, 'simulation');
        $this->c->ressources()->corrigerQuantite($eau->id, max(0, $eau->seuilCritique - 0.1), 'scénario eau critique', null, 'simulation');
        $this->c->pont()->importer();
        $alertes = $this->activesRegle('R-P2-01', 'ressource:' . $eau->id);

        return $this->observation($alertes, 'R-P2-01');
    }

    /** @return array<string, mixed> */
    private function robot(): array
    {
        $robot = $this->qrx16();
        $this->c->robots()->simulerPanne($robot->id, 'Scénario de panne.');
        $this->c->pont()->importer();
        $alertes = $this->activesRegle('R-P2-04', 'robot:' . $robot->id);

        return $this->observation($alertes, 'R-P2-04');
    }

    /** @return array<string, mixed> */
    private function connexion(): array
    {
        $this->c->connexion()->definir('deconnecte');
        $this->c->alertes()->traiterEvenement([
            'type' => 'ressource',
            'source' => 'scenario-connexion',
            'date_heure' => maintenantUtc(),
            'description' => 'Événement de démonstration survenu pendant la coupure.',
            'gravite' => 'faible',
            'regle_id' => 'R-P2-01',
            'simulation' => true,
        ]);
        $enAttente = count($this->c->synchronisation()->enAttente());
        $this->c->connexion()->definir('connecte');
        $sync = $this->c->synchronisation()->synchroniser();
        $alerte = $this->activesRegle('R-COM', 'liaison-qg');

        return [
            'gravite' => $alerte[0]['gravite'] ?? null,
            'type' => $alerte[0]['type'] ?? null,
            'titre' => $alerte[0]['titre'] ?? null,
            'etat_transmission' => $alerte[0]['etat_transmission'] ?? null,
            'en_attente_pendant_coupure' => $enAttente,
            'synchronises' => $sync['envoyes'],
            'alertes_regle' => $alerte,
            'qg' => count($this->c->synchronisation()->vueQg()['alertes']),
        ];
    }

    /** @param list<array<string, mixed>> $alertes @return array<string, mixed> */
    private function observation(array $alertes, string $regle): array
    {
        $alerte = $alertes[0] ?? null;

        return [
            'regle_id' => $regle,
            'gravite' => $alerte['gravite'] ?? null,
            'type' => $alerte['type'] ?? null,
            'titre' => $alerte['titre'] ?? null,
            'message' => $alerte['message'] ?? null,
            'source' => $alerte['source'] ?? null,
            'etat_transmission' => $alerte['etat_transmission'] ?? null,
            'action' => $alerte['action_suggeree'] ?? null,
            'occurrences' => $alerte['occurrences'] ?? 0,
            'alertes_regle' => $alertes,
            'locale' => $alerte !== null,
            'qg' => $alerte !== null && ($alerte['etat_transmission'] ?? '') === 'synchronise_simulation',
        ];
    }

    /** @return list<array<string, mixed>> */
    private function activesRegle(string $regle, ?string $source = null): array
    {
        return array_values(array_filter(
            $this->c->alertes()->actives(),
            static function (array $alerte) use ($regle, $source): bool {
                if (($alerte['regle_id'] ?? '') !== $regle) {
                    return false;
                }

                return $source === null || $alerte['source'] === $source;
            }
        ));
    }

    private function ch2019(): Robot
    {
        return $this->robotDeType(TypeRobot::CH2019);
    }

    private function qrx16(): Robot
    {
        return $this->robotDeType(TypeRobot::QRX16);
    }

    private function robotDeType(TypeRobot $type): Robot
    {
        $mission = $this->c->expeditions()->getMissionEnCours();
        $sortie = $mission ? $this->c->sorties()->sortieEnCours($mission->id) : null;
        if ($sortie === null) {
            throw new InvalidArgumentException('Aucune sortie en cours pour ce scénario.');
        }
        foreach ($this->c->robots()->getRobots($sortie->id) as $robot) {
            if ($robot->type === $type) {
                return $robot;
            }
        }
        throw new InvalidArgumentException('Robot de démonstration introuvable.');
    }

    private function eau(): Ressource
    {
        $mission = $this->c->expeditions()->getMissionEnCours();
        $sortie = $mission ? $this->c->sorties()->sortieEnCours($mission->id) : null;
        if ($sortie === null) {
            throw new InvalidArgumentException('Aucune sortie en cours.');
        }
        foreach ($this->c->ressources()->getResourcesSortie($sortie->id) as $ressource) {
            if ($ressource->type === TypeRessource::EAU) {
                return $ressource;
            }
        }
        throw new InvalidArgumentException('Ressource eau introuvable.');
    }

    /** @return array<string, mixed> */
    private function fiche(string $id, string $nom, string $objectif, string $type, string $gravite, string $alerte): array
    {
        return [
            'id' => $id,
            'nom' => $nom,
            'objectif' => $objectif,
            'type' => $type,
            'gravite' => $gravite,
            'alerte_attendue' => $alerte,
            'action' => 'Action suggérée simulée, sans contact réel des secours.',
            'preconditions' => 'Scénario de données « en cours ».',
            'simulation' => true,
        ];
    }

    /** @return array<string, mixed> */
    private function parId(string $id): array
    {
        foreach ($this->fiches() as $fiche) {
            if ($fiche['id'] === $id) {
                return $fiche;
            }
        }
        throw new InvalidArgumentException('Scénario inconnu.');
    }
}
