<?php

declare(strict_types=1);

/** Registre unique des règles. Les seuils de santé restent dans la configuration physiologique. */
final class MoteurRegles
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @return list<array<string, mixed>> */
    public function registre(): array
    {
        if (!is_file($this->c->stockage3()->chemin('regles.json'))) {
            $this->c->stockage3()->ecrireObjet('regles.json', ['regles' => $this->defaut()]);
        }

        return array_values($this->c->stockage3()->lireObjet('regles.json')['regles'] ?? []);
    }

    /** @return list<array<string, mixed>> */
    public function evaluer(): array
    {
        $avant = count($this->c->alertes()->actives());
        $importees = $this->c->pont()->importer();
        $this->c->physiologie()->evaluer();
        $this->c->teleassistance()->actualiser();
        $explications = [];
        foreach ($this->c->alertes()->actives() as $alerte) {
            $regle = $this->trouver((string) ($alerte['regle_id'] ?? ''));
            $explications[] = [
                'alerte_id' => $alerte['id'],
                'regle_id' => $alerte['regle_id'],
                'nom' => $regle['nom'] ?? 'Règle non enregistrée',
                'condition' => $regle['condition'] ?? '',
                'pourquoi' => 'La règle ' . ($alerte['regle_id'] ?? '?') . ' est active pour la source ' . $alerte['source'] . '.',
                'gravite' => $alerte['gravite'],
                'simulation' => true,
            ];
        }
        $this->c->stockage3()->ecrireObjet('evaluations.json', [
            'horodatage' => maintenantUtc(),
            'evenements_importes' => count($importees),
            'alertes_avant' => $avant,
            'alertes_apres' => count($this->c->alertes()->actives()),
            'explications' => $explications,
            'simulation' => true,
        ]);

        return $explications;
    }

    /** @return array<string, mixed>|null */
    public function trouver(string $id): ?array
    {
        foreach ($this->registre() as $regle) {
            if ($regle['id'] === $id) {
                return $regle;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    private function defaut(): array
    {
        return [
            ['id' => 'R-P2-01', 'nom' => 'Ressource basse', 'condition' => 'Quantité d\'eau, de nourriture ou d\'énergie sous le seuil du module ressources.', 'gravite' => 'Selon le niveau bas ou critique transmis', 'type' => 'ressource', 'retour' => 'Retour au-dessus du seuil : résolution proposée.'],
            ['id' => 'R-P2-02', 'nom' => 'Batterie basse', 'condition' => 'Batterie liée à un équipement ou à un robot sous son seuil. Une seule quantité, lue dans la ressource.', 'gravite' => 'Moyenne puis critique', 'type' => 'ressource', 'retour' => 'Recharge au-dessus du seuil : résolution proposée.'],
            ['id' => 'R-P2-03', 'nom' => 'Équipement indisponible', 'condition' => 'Équipement en panne ou à vérifier, signalé par le module équipements.', 'gravite' => 'Élevée ou critique', 'type' => 'urgence', 'retour' => 'Retour opérationnel : résolution proposée.'],
            ['id' => 'R-P2-04', 'nom' => 'Robot indisponible', 'condition' => 'Robot simulé en panne ou indisponible.', 'gravite' => 'Critique', 'type' => 'robot', 'retour' => 'Réparation simulée : résolution proposée.'],
            ['id' => 'R-P2-05', 'nom' => 'Détection CH2019', 'condition' => 'Observation de démonstration du CH2019. L\'alerte est toujours Critique, même si l\'observation est saisie plus bas.', 'gravite' => 'Critique', 'type' => 'environnement', 'retour' => 'Manuel.'],
            ['id' => 'R-P2-06', 'nom' => 'Environnement', 'condition' => 'Température, humidité ou vent hors des seuils du module environnement.', 'gravite' => 'Moyenne ou critique', 'type' => 'environnement', 'retour' => 'Retour dans la plage : résolution proposée.'],
            ['id' => 'R-SANTE-FC', 'nom' => 'Rythme cardiaque', 'condition' => 'Seuils lus uniquement dans config_physiologie.json.', 'gravite' => 'Configurée', 'type' => 'sante', 'retour' => 'Retour dans la plage, hystérésis comprise.'],
            ['id' => 'R-SANTE-TEMP', 'nom' => 'Température corporelle', 'condition' => 'Seuils lus uniquement dans config_physiologie.json.', 'gravite' => 'Configurée', 'type' => 'sante', 'retour' => 'Retour dans la plage, hystérésis comprise.'],
            ['id' => 'R-SANTE-HYD', 'nom' => 'Hydratation', 'condition' => 'Seuils lus uniquement dans config_physiologie.json.', 'gravite' => 'Configurée', 'type' => 'sante', 'retour' => 'Retour dans la plage, hystérésis comprise.'],
            ['id' => 'R-SANTE-FAT', 'nom' => 'Fatigue estimée', 'condition' => 'Score simulé. Indisponible si une entrée manque.', 'gravite' => 'Configurée', 'type' => 'sante', 'retour' => 'Retour sous le seuil.'],
            ['id' => 'R-IMMO', 'nom' => 'Immobilité', 'condition' => 'Position simulée inchangée pendant le délai de config_teleassistance.json.', 'gravite' => 'Moyenne', 'type' => 'navigation', 'retour' => 'Déplacement observé.'],
            ['id' => 'R-PRES', 'nom' => 'Présence', 'condition' => 'Confirmation locale absente après l\'échéance. Combinée à l\'immobilité, la gravité passe à Critique.', 'gravite' => 'Élevée, Critique si immobilité', 'type' => 'communication', 'retour' => 'Confirmation locale : résolution proposée.'],
            ['id' => 'R-NAV', 'nom' => 'Itinéraire', 'condition' => 'Distance simulée au plus proche point d\'itinéraire supérieure au seuil.', 'gravite' => 'Moyenne', 'type' => 'navigation', 'retour' => 'Retour à proximité de l\'itinéraire.'],
            ['id' => 'R-COM', 'nom' => 'Liaison', 'condition' => 'Changement d\'état de la liaison de démonstration, ou perte de communication d\'un robot.', 'gravite' => 'Élevée', 'type' => 'communication', 'retour' => 'Liaison rétablie : résolution proposée.'],
            ['id' => 'R-DONNEE', 'nom' => 'Donnée absente', 'condition' => 'Mesure non reçue ou météo obsolète. Ne déclenche pas un seuil.', 'gravite' => 'Moyenne', 'type' => 'communication', 'retour' => 'Nouvelle valeur récente.'],
            ['id' => 'R-AIDE', 'nom' => 'Demande d\'aide simulée', 'condition' => 'Action volontaire de l\'explorateur. Aucun secours réel.', 'gravite' => 'Élevée', 'type' => 'urgence', 'retour' => 'Manuel.'],
        ];
    }
}
