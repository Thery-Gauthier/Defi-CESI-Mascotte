<?php

declare(strict_types=1);

/** Traduit les événements du module expédition vers le format commun, puis les remet à la fonction centrale. */
final class PontPole2
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @return list<array<string, mixed>> */
    public function importer(): array
    {
        $decisions = [];
        foreach ($this->c->evenements()->getEvenementsNonTraites() as $evenement) {
            $converti = $this->convertir($evenement);
            if ($converti === null) {
                $decisions[] = ['decision' => 'ignore', 'type' => $evenement['type'] ?? null];
            } else {
                $decisions[] = $this->c->alertes()->traiterEvenement($converti);
            }
            $this->c->evenements()->marquerCommeTraite((string) $evenement['id']);
        }

        return $decisions;
    }

    /** @param array<string, mixed> $evenement @return array<string, mixed>|null */
    public function convertir(array $evenement): ?array
    {
        $type = (string) ($evenement['type'] ?? '');
        $retour = str_contains($type, 'retour_normal');
        $gravite = $this->gravite((string) ($evenement['gravite'] ?? 'info'));
        $commun = [
            'id' => $evenement['id'] ?? null,
            'date_heure' => (string) ($evenement['horodatage'] ?? maintenantUtc()),
            'description' => (string) ($evenement['description'] ?? $type),
            'simulation' => true,
            'retour_normal' => $retour,
            'donnees' => [
                'evenement_pole2' => $type,
                'position' => $evenement['position'] ?? null,
                'quantite' => $evenement['quantite_actuelle'] ?? null,
                'unite' => $evenement['unite'] ?? null,
                'seuil' => $evenement['seuil_declenche'] ?? null,
            ],
        ];
        if ($type === 'danger_environnemental_detecte') {
            return $commun + [
                'type' => 'environnement',
                'source' => 'CH2019',
                'gravite' => 'critique',
                'regle_id' => 'R-P2-05',
                'description' => (string) ($evenement['description'] ?? 'Détection de démonstration.') . ' Position simulée jointe lorsqu\'elle est connue.',
            ];
        }
        if (str_starts_with($type, 'ressource_') || str_starts_with($type, 'equipement_batterie_') || str_starts_with($type, 'robot_batterie_')) {
            $regle = str_contains($type, 'batterie') ? 'R-P2-02' : 'R-P2-01';

            return $commun + [
                'type' => 'ressource',
                'source' => 'ressource:' . (string) ($evenement['ressource_id'] ?? 'inconnue'),
                'gravite' => $retour ? 'faible' : $gravite,
                'regle_id' => $regle,
            ];
        }
        if (str_starts_with($type, 'equipement_')) {
            return $commun + [
                'type' => 'urgence',
                'source' => 'equipement:' . (string) ($evenement['equipement_id'] ?? 'inconnu'),
                'gravite' => $retour ? 'faible' : ($gravite === 'critique' ? 'critique' : 'elevee'),
                'regle_id' => 'R-P2-03',
            ];
        }
        if (str_starts_with($type, 'robot_')) {
            if (in_array($type, ['robot_retour_camp_demande', 'robot_arrive_au_camp'], true)) {
                return null;
            }
            $communication = $type === 'robot_communication_perdue';

            return $commun + [
                'type' => $communication ? 'communication' : 'robot',
                'source' => 'robot:' . (string) ($evenement['robot_id'] ?? 'inconnu'),
                'gravite' => $retour ? 'faible' : $gravite,
                'regle_id' => $communication ? 'R-COM' : 'R-P2-04',
            ];
        }
        if (str_starts_with($type, 'environnement_')) {
            if ($type === 'environnement_donnees_obsoletes') {
                return $commun + [
                    'type' => 'communication',
                    'source' => 'environnement',
                    'gravite' => 'moyenne',
                    'regle_id' => 'R-DONNEE',
                ];
            }

            return $commun + [
                'type' => 'environnement',
                'source' => 'environnement:' . (string) ($evenement['mesure'] ?? 'globale'),
                'gravite' => $retour ? 'faible' : $gravite,
                'regle_id' => 'R-P2-06',
            ];
        }

        return null;
    }

    private function gravite(string $gravite): string
    {
        return match ($gravite) {
            'critique' => 'critique',
            'attention' => 'moyenne',
            'elevee' => 'elevee',
            'moyenne' => 'moyenne',
            'faible' => 'faible',
            default => 'faible',
        };
    }
}
