<?php

declare(strict_types=1);

final class Equipement
{
    public function __construct(
        public string $id,
        public ?string $sortieId,
        public string $nom,
        public CategorieEquipement $categorie,
        public EtatEquipement $etat,
        public bool $batterieApplicable,
        public ?float $niveauBatteriePourcent,
        public ?string $ressourceId,
        public float $seuilBatterieBas,
        public float $seuilBatterieCritique,
        public ?string $dateDernierControle,
        public ?string $noteMaintenance,
        public string $sourceDonnee,
        public bool $estCritiqueMission,
        public bool $fige = false,
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sortie_id' => $this->sortieId,
            'nom' => $this->nom,
            'categorie' => $this->categorie->value,
            'etat' => $this->etat->value,
            'batterie_applicable' => $this->batterieApplicable,
            'niveau_batterie_pourcent' => $this->niveauBatteriePourcent,
            'ressource_id' => $this->ressourceId,
            'seuil_batterie_bas' => $this->seuilBatterieBas,
            'seuil_batterie_critique' => $this->seuilBatterieCritique,
            'date_dernier_controle' => $this->dateDernierControle,
            'note_maintenance' => $this->noteMaintenance,
            'source_donnee' => $this->sourceDonnee,
            'est_critique_mission' => $this->estCritiqueMission,
            'fige' => $this->fige,
            'simulation' => $this->sourceDonnee !== 'saisie_manuelle',
        ];
    }

    public static function fromArray(array $ligne): self
    {
        return new self(
            (string) $ligne['id'],
            $ligne['sortie_id'] ?? null,
            (string) $ligne['nom'],
            CategorieEquipement::from((string) $ligne['categorie']),
            EtatEquipement::from((string) $ligne['etat']),
            (bool) $ligne['batterie_applicable'],
            isset($ligne['niveau_batterie_pourcent']) ? (float) $ligne['niveau_batterie_pourcent'] : null,
            $ligne['ressource_id'] ?? null,
            (float) ($ligne['seuil_batterie_bas'] ?? 30),
            (float) ($ligne['seuil_batterie_critique'] ?? 15),
            $ligne['date_dernier_controle'] ?? null,
            $ligne['note_maintenance'] ?? null,
            (string) ($ligne['source_donnee'] ?? 'simulation'),
            (bool) ($ligne['est_critique_mission'] ?? false),
            (bool) ($ligne['fige'] ?? false),
        );
    }
}
