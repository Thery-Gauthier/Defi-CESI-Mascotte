<?php

declare(strict_types=1);

final class MouvementRessource
{
    public function __construct(
        public string $id,
        public string $ressourceId,
        public string $sortieId,
        public string $typeMouvement,
        public float $quantite,
        public string $horodatage,
        public ?string $note,
        public string $sourceDonnee,
        public float $quantiteAvant,
        public float $quantiteApres,
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'ressource_id' => $this->ressourceId,
            'sortie_id' => $this->sortieId,
            'type_mouvement' => $this->typeMouvement,
            'quantite' => $this->quantite,
            'horodatage' => $this->horodatage,
            'note' => $this->note,
            'source_donnee' => $this->sourceDonnee,
            'quantite_avant' => $this->quantiteAvant,
            'quantite_apres' => $this->quantiteApres,
            'simulation' => $this->sourceDonnee !== 'saisie_manuelle',
        ];
    }

    public static function fromArray(array $ligne): self
    {
        return new self(
            (string) $ligne['id'],
            (string) $ligne['ressource_id'],
            (string) $ligne['sortie_id'],
            (string) $ligne['type_mouvement'],
            (float) $ligne['quantite'],
            (string) $ligne['horodatage'],
            $ligne['note'] ?? null,
            (string) ($ligne['source_donnee'] ?? 'saisie_manuelle'),
            (float) $ligne['quantite_avant'],
            (float) $ligne['quantite_apres'],
        );
    }
}
