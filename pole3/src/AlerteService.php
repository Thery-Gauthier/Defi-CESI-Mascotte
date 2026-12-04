<?php

declare(strict_types=1);

final class AlerteService
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @param array<string, mixed> $evenement */
    public function traiterEvenement(array $evenement, string $utilisateur = 'systeme'): array
    {
        $erreurs = $this->valider($evenement);
        if ($erreurs !== []) {
            $this->decision('rejetee', null, $erreurs, $evenement);

            return ['decision' => 'rejetee', 'raisons' => $erreurs];
        }
        $evenement['id'] = $evenement['id'] ?? $this->nouvelIdEvenement();
        $evenement['simulation'] = true;
        $evenement['date_heure'] = ReferentielPole3::enUtc((string) $evenement['date_heure']);
        if (!empty($evenement['retour_normal'])) {
            return $this->proposerResolution($evenement, $utilisateur);
        }
        $cle = ($evenement['regle_id'] ?? '') . '|' . $evenement['source'] . '|' . $evenement['type'];
        $etat = $this->etat();
        foreach ($etat['alertes'] as $index => $alerte) {
            if (($alerte['cle_dedoublonnage'] ?? '') !== $cle) {
                continue;
            }
            if (in_array($alerte['statut'], ['resolue', 'cloturee'], true)) {
                continue;
            }
            $etat['alertes'][$index] = $this->mettreAJour($alerte, $evenement);
            $this->sauver($etat);
            $this->decision('mise_a_jour', $etat['alertes'][$index]['id'], ['Alerte active conservée.'], $evenement);
            $this->c->synchronisation()->publier($etat['alertes'][$index]);

            return ['decision' => 'mise_a_jour', 'alerte' => $etat['alertes'][$index]];
        }
        $alerte = $this->creer($evenement, $cle);
        $etat['alertes'][] = $alerte;
        $this->sauver($etat);
        $this->decision('creee', $alerte['id'], ['Nouvelle alerte.'], $evenement);
        $this->c->synchronisation()->publier($alerte);

        return ['decision' => 'creee', 'alerte' => $alerte];
    }

    public function changerStatut(string $id, string $vers, string $utilisateur, string $origine, ?string $note = null): array
    {
        if (!isset(ReferentielPole3::STATUTS[$vers])) {
            throw new InvalidArgumentException('Statut d\'alerte inconnu.');
        }
        $note = $note !== null ? trim($note) : null;
        if ($note !== null && mb_strlen($note) > 2000) {
            throw new InvalidArgumentException('La note est trop longue.');
        }
        $etat = $this->etat();
        foreach ($etat['alertes'] as $index => $alerte) {
            if ($alerte['id'] !== $id) {
                continue;
            }
            $attendue = ReferentielPole3::suivante($alerte['statut']);
            if ($attendue !== $vers) {
                throw new InvalidArgumentException('Transition interdite : ' . ReferentielPole3::libelleStatut($alerte['statut']) . ' vers ' . ReferentielPole3::libelleStatut($vers) . '.');
            }
            $alerte['historique'][] = [
                'horodatage' => maintenantUtc(),
                'utilisateur' => $utilisateur,
                'origine' => $origine,
                'de' => $alerte['statut'],
                'vers' => $vers,
                'commentaire' => $note,
                'simulation' => true,
            ];
            if ($note !== null && $note !== '') {
                $alerte['notes'][] = ['horodatage' => maintenantUtc(), 'utilisateur' => $utilisateur, 'origine' => $origine, 'texte' => $note, 'simulation' => true];
            }
            $alerte['statut'] = $vers;
            $alerte['horodatage_maj'] = maintenantUtc();
            $alerte['resolution_proposee'] = false;
            $etat['alertes'][$index] = $alerte;
            $this->sauver($etat);
            $this->c->synchronisation()->publier($alerte);

            return $alerte;
        }
        throw new InvalidArgumentException('Alerte inconnue.');
    }

    public function ajouterNote(string $id, string $texte, string $utilisateur, string $origine): array
    {
        $texte = trim($texte);
        if ($texte === '') {
            throw new InvalidArgumentException('La note est vide.');
        }
        $etat = $this->etat();
        foreach ($etat['alertes'] as $index => $alerte) {
            if ($alerte['id'] !== $id) {
                continue;
            }
            if ($alerte['statut'] === 'cloturee') {
                throw new InvalidArgumentException('Alerte clôturée : note refusée.');
            }
            $alerte['notes'][] = ['horodatage' => maintenantUtc(), 'utilisateur' => $utilisateur, 'origine' => $origine, 'texte' => $texte, 'simulation' => true];
            $etat['alertes'][$index] = $alerte;
            $this->sauver($etat);
            $this->c->synchronisation()->publier($alerte);

            return $alerte;
        }
        throw new InvalidArgumentException('Alerte inconnue.');
    }

    /** @return list<array<string, mixed>> */
    public function lister(?string $gravite = null, ?string $type = null, ?string $statut = null, ?string $source = null): array
    {
        $liste = $this->etat()['alertes'];
        $liste = array_values(array_filter($liste, static function (array $alerte) use ($gravite, $type, $statut, $source): bool {
            if ($gravite !== null && $gravite !== '' && $alerte['gravite'] !== $gravite) {
                return false;
            }
            if ($type !== null && $type !== '' && $alerte['type'] !== $type) {
                return false;
            }
            if ($statut !== null && $statut !== '' && $alerte['statut'] !== $statut) {
                return false;
            }
            if ($source !== null && $source !== '' && !str_contains((string) $alerte['source'], $source)) {
                return false;
            }

            return true;
        }));
        usort($liste, static fn (array $a, array $b): int => strcmp($b['horodatage_survenue'], $a['horodatage_survenue']));

        return $liste;
    }

    /** @return list<array<string, mixed>> */
    public function actives(): array
    {
        return array_values(array_filter(
            $this->lister(),
            static fn (array $a): bool => in_array($a['statut'], ['nouvelle', 'prise_en_compte'], true)
        ));
    }

    public function trouver(string $id): array
    {
        foreach ($this->etat()['alertes'] as $alerte) {
            if ($alerte['id'] === $id) {
                return $alerte;
            }
        }
        throw new InvalidArgumentException('Alerte inconnue.');
    }

    /** @return array{code: string, libelle: string, actives: int} */
    public function niveauGlobal(): array
    {
        $gravites = array_map(static fn (array $a): string => (string) $a['gravite'], $this->actives());
        $niveau = ReferentielPole3::niveauGlobal($gravites);
        $niveau['actives'] = count($gravites);

        return $niveau;
    }

    /** @return list<array<string, mixed>> */
    public function decisions(): array
    {
        return $this->etat()['decisions'];
    }

    /** @return list<array<string, mixed>> */
    public function resumePourOrion(): array
    {
        $resume = [];
        foreach ($this->actives() as $alerte) {
            $resume[] = [
                'titre' => $alerte['titre'],
                'gravite' => $alerte['gravite'],
                'message' => $alerte['message'],
                'regle_id' => $alerte['regle_id'],
                'horodatage' => $alerte['horodatage_survenue'],
                'simulation' => true,
            ];
        }

        return $resume;
    }

    public function vider(): void
    {
        $this->c->stockage3()->ecrireObjet('alertes.json', ['alertes' => [], 'decisions' => []]);
    }

    public function remplacerAlerte(array $alerte): void
    {
        $etat = $this->etat();
        $trouve = false;
        foreach ($etat['alertes'] as $index => $existant) {
            if ($existant['id'] === $alerte['id']) {
                $etat['alertes'][$index] = $alerte;
                $trouve = true;
            }
        }
        if (!$trouve) {
            $etat['alertes'][] = $alerte;
        }
        $this->sauver($etat);
    }

    /** @param array<string, mixed> $evenement */
    private function valider(array $evenement): array
    {
        $erreurs = [];
        foreach (['type', 'source', 'date_heure', 'description', 'gravite'] as $champ) {
            if (!isset($evenement[$champ]) || trim((string) $evenement[$champ]) === '') {
                $erreurs[] = 'Champ manquant : ' . $champ;
            }
        }
        if (isset($evenement['type']) && !in_array($evenement['type'], ReferentielPole3::TYPES, true)) {
            $erreurs[] = 'Type d\'événement inconnu.';
        }
        if (isset($evenement['gravite']) && !isset(ReferentielPole3::GRAVITES[$evenement['gravite']])) {
            $erreurs[] = 'Gravité inconnue.';
        }
        if (isset($evenement['date_heure'])) {
            try {
                ReferentielPole3::enUtc((string) $evenement['date_heure']);
            } catch (Throwable) {
                $erreurs[] = 'Date invalide.';
            }
        }

        return $erreurs;
    }

    /** @param array<string, mixed> $evenement */
    private function creer(array $evenement, string $cle): array
    {
        $etat = $this->etat();
        $ids = array_map(static fn (array $a): string => (string) $a['id'], $etat['alertes']);

        return [
            'id' => identifiantSuivant('ALT', $ids),
            'titre' => $this->titre($evenement),
            'message' => $this->message($evenement),
            'gravite' => $evenement['gravite'],
            'type' => $evenement['type'],
            'source' => $evenement['source'],
            'regle_id' => $evenement['regle_id'] ?? null,
            'evenement_origine_id' => $evenement['id'],
            'cle_dedoublonnage' => $cle,
            'statut' => 'nouvelle',
            'horodatage_survenue' => $evenement['date_heure'],
            'horodatage_maj' => maintenantUtc(),
            'occurrences' => 1,
            'derniere_detection' => $evenement['date_heure'],
            'action_suggeree' => $this->action($evenement['type']),
            'etat_transmission' => 'en_attente_envoi',
            'simulation' => true,
            'resolution_proposee' => false,
            'contexte' => $evenement['donnees'] ?? [],
            'historique' => [[
                'horodatage' => maintenantUtc(),
                'utilisateur' => 'systeme',
                'origine' => 'fonction_centrale',
                'de' => null,
                'vers' => 'nouvelle',
                'commentaire' => 'Créée par la fonction centrale.',
                'simulation' => true,
            ]],
            'notes' => [],
        ];
    }

    /** @param array<string, mixed> $alerte @param array<string, mixed> $evenement */
    private function mettreAJour(array $alerte, array $evenement): array
    {
        $alerte['occurrences'] = (int) $alerte['occurrences'] + 1;
        $alerte['derniere_detection'] = $evenement['date_heure'];
        $alerte['horodatage_maj'] = maintenantUtc();
        $alerte['evenement_origine_id'] = $evenement['id'];
        $alerte['contexte'] = $evenement['donnees'] ?? $alerte['contexte'];
        $alerte['message'] = $this->message($evenement);
        if ((ReferentielPole3::GRAVITES[$evenement['gravite']] ?? 0) >= (ReferentielPole3::GRAVITES[$alerte['gravite']] ?? 0)) {
            $alerte['gravite'] = $evenement['gravite'];
            $alerte['titre'] = $this->titre($evenement);
        }
        $alerte['resolution_proposee'] = false;

        return $alerte;
    }

    /** @param array<string, mixed> $evenement */
    private function proposerResolution(array $evenement, string $utilisateur): array
    {
        $etat = $this->etat();
        $touches = [];
        foreach ($etat['alertes'] as $index => $alerte) {
            if (!in_array($alerte['statut'], ['nouvelle', 'prise_en_compte'], true)) {
                continue;
            }
            if ($alerte['source'] !== $evenement['source']) {
                continue;
            }
            if (!empty($evenement['regle_id']) && $alerte['regle_id'] !== $evenement['regle_id']) {
                continue;
            }
            $alerte['resolution_proposee'] = true;
            $alerte['horodatage_maj'] = maintenantUtc();
            if (!empty($this->config()['resolution_automatique'])) {
                while (in_array($alerte['statut'], ['nouvelle', 'prise_en_compte'], true)) {
                    $suivante = ReferentielPole3::suivante($alerte['statut']);
                    if ($suivante === null || $suivante === 'cloturee') {
                        break;
                    }
                    $alerte['historique'][] = [
                        'horodatage' => maintenantUtc(),
                        'utilisateur' => 'systeme',
                        'origine' => 'resolution_automatique',
                        'de' => $alerte['statut'],
                        'vers' => $suivante,
                        'commentaire' => 'Retour à la normale détecté (simulation).',
                        'simulation' => true,
                    ];
                    $alerte['statut'] = $suivante;
                    if ($suivante === 'resolue') {
                        break;
                    }
                }
            }
            $etat['alertes'][$index] = $alerte;
            $touches[] = $alerte;
        }
        $this->sauver($etat);
        foreach ($touches as $alerte) {
            $this->c->synchronisation()->publier($alerte);
        }
        $this->decision('resolution_proposee', $touches[0]['id'] ?? null, ['Retour à la normale détecté.'], $evenement);

        return ['decision' => 'resolution_proposee', 'alertes' => $touches];
    }

    /** @param array<string, mixed> $evenement */
    private function titre(array $evenement): string
    {
        return match ($evenement['regle_id'] ?? '') {
            'R-P2-05' => 'Détection environnementale simulée',
            'R-P2-01' => 'Ressource basse',
            'R-P2-02' => 'Batterie basse',
            'R-P2-03' => 'Équipement en panne',
            'R-P2-04' => 'Robot indisponible',
            'R-P2-06' => 'Environnement préoccupant',
            'R-SANTE-FC' => 'Rythme cardiaque hors seuil',
            'R-SANTE-TEMP' => 'Température corporelle hors seuil',
            'R-SANTE-HYD' => 'Hydratation hors seuil',
            'R-SANTE-FAT' => 'Fatigue estimée hors seuil',
            'R-IMMO' => 'Immobilité prolongée',
            'R-PRES' => 'Absence de confirmation',
            'R-NAV' => 'Écart d\'itinéraire simulé',
            'R-COM' => 'Liaison interrompue',
            'R-DONNEE' => 'Mesure non reçue',
            'R-AIDE' => 'Demande d\'aide simulée',
            default => 'Situation à vérifier',
        };
    }

    /** @param array<string, mixed> $evenement */
    private function message(array $evenement): string
    {
        return (string) $evenement['description'];
    }

    private function action(string $type): string
    {
        return match ($type) {
            'sante' => 'Surveiller la valeur affichée et suivre la procédure de l\'expédition (simulation). Ceci n\'est pas un diagnostic.',
            'ressource' => 'Réduire la consommation (simulation).',
            'robot' => 'Ne pas compter sur ce robot simulé tant que son état n\'est pas revenu.',
            'navigation' => 'Revenir vers l\'itinéraire simulé.',
            'communication' => 'Contacter l\'explorateur par un autre canal simulé.',
            'urgence' => 'Appliquer la procédure d\'urgence affichée (simulation). Aucun secours réel n\'est contacté.',
            default => 'Vérifier la situation sur place (simulation). Aucun secours réel n\'est contacté.',
        };
    }

    /** @param list<string> $raisons @param array<string, mixed> $evenement */
    private function decision(string $decision, ?string $alerteId, array $raisons, array $evenement): void
    {
        $etat = $this->etat();
        $etat['decisions'][] = [
            'horodatage' => maintenantUtc(),
            'decision' => $decision,
            'alerte_id' => $alerteId,
            'raisons' => $raisons,
            'evenement_id' => $evenement['id'] ?? null,
            'simulation' => true,
        ];
        $this->sauver($etat);
    }

    private function nouvelIdEvenement(): string
    {
        return 'EVT-' . date('Y') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
    }

    /** @return array{alertes: list<array<string, mixed>>, decisions: list<array<string, mixed>>} */
    private function etat(): array
    {
        if (!is_file($this->c->stockage3()->chemin('alertes.json'))) {
            return ['alertes' => [], 'decisions' => []];
        }
        $objet = $this->c->stockage3()->lireObjet('alertes.json');

        return [
            'alertes' => array_values($objet['alertes'] ?? []),
            'decisions' => array_values($objet['decisions'] ?? []),
        ];
    }

    /** @param array{alertes: list<array<string, mixed>>, decisions: list<array<string, mixed>>} $etat */
    private function sauver(array $etat): void
    {
        $this->c->stockage3()->ecrireObjet('alertes.json', $etat);
    }

    /** @return array<string, mixed> */
    private function config(): array
    {
        $defaut = ['resolution_automatique' => false, 'delai_relance_secondes' => 60];
        if (!is_file($this->c->stockage3()->chemin('config_alertes.json'))) {
            $this->c->stockage3()->ecrireObjet('config_alertes.json', $defaut);
        }

        return array_merge($defaut, $this->c->stockage3()->lireObjet('config_alertes.json'));
    }
}
