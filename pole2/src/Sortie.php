<?php

declare(strict_types=1);

final class Sortie
{
    public function __construct(
        public string $id,
        public string $expeditionId,
        public string $objectif,
        public string $dateDebutPrevue,
        public string $dateFinPrevue,
        public float $dureeEstimeeHeures,
        public array $itineraire,
        public array $pointRetour,
        public array $pointCamp,
        public array $etapes,
        public StatutSortie $statut,
        public ?string $dateDebutReelle = null,
        public ?string $dateFinReelle = null,
        public ?string $motifInterruption = null,
        public ?array $snapshot = null,
        public ?array $resumeEnvironnement = null,
    ) {
    }

    public function avancementPourcent(): float
    {
        $utiles = array_values(array_filter(
            $this->etapes,
            static fn (array $etape): bool => ($etape['etat'] ?? '') !== 'ignoree'
        ));
        if ($utiles === []) {
            return 0.0;
        }
        $score = 0.0;
        foreach ($utiles as $etape) {
            $score += match ($etape['etat'] ?? '') {
                'terminee' => 1.0,
                'en_cours' => 0.5,
                default => 0.0,
            };
        }

        return round($score / count($utiles) * 100, 1);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'expedition_id' => $this->expeditionId,
            'objectif' => $this->objectif,
            'date_debut_prevue' => $this->dateDebutPrevue,
            'date_fin_prevue' => $this->dateFinPrevue,
            'duree_estimee_heures' => $this->dureeEstimeeHeures,
            'statut' => $this->statut->value,
            'avancement_pourcent' => $this->avancementPourcent(),
            'itineraire' => $this->itineraire,
            'point_retour' => $this->pointRetour,
            'point_camp' => $this->pointCamp,
            'etapes' => array_map(static function (array $etape): array {
                return [
                    'id' => $etape['id'],
                    'titre' => $etape['titre'],
                    'description' => $etape['description'] ?? '',
                    'heure_prevue' => $etape['heure_prevue'] ?? null,
                    'etat' => $etape['etat'],
                ];
            }, $this->etapes),
            'date_debut_reelle' => $this->dateDebutReelle,
            'date_fin_reelle' => $this->dateFinReelle,
            'motif_interruption' => $this->motifInterruption,
            'snapshot' => $this->snapshot,
            'resume_environnement' => $this->resumeEnvironnement,
            'simulation' => true,
        ];
    }

    public static function fromArray(array $ligne): self
    {
        return new self(
            (string) $ligne['id'],
            (string) $ligne['expedition_id'],
            (string) $ligne['objectif'],
            (string) $ligne['date_debut_prevue'],
            (string) $ligne['date_fin_prevue'],
            (float) $ligne['duree_estimee_heures'],
            $ligne['itineraire'] ?? [],
            $ligne['point_retour'] ?? [],
            $ligne['point_camp'] ?? ($ligne['point_retour'] ?? []),
            $ligne['etapes'] ?? [],
            StatutSortie::from((string) $ligne['statut']),
            $ligne['date_debut_reelle'] ?? null,
            $ligne['date_fin_reelle'] ?? null,
            $ligne['motif_interruption'] ?? null,
            $ligne['snapshot'] ?? null,
            $ligne['resume_environnement'] ?? null,
        );
    }
}
