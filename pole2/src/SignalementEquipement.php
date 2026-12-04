<?php

declare(strict_types=1);

final class SignalementEquipement
{
    public function __construct(
        public string $id,
        public string $equipementId,
        public string $horodatage,
        public string $type,
        public ?string $etatAvant,
        public ?string $etatApres,
        public ?string $description,
        public string $auteur,
        public ?bool $resolu,
        public string $sourceDonnee,
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'equipement_id' => $this->equipementId,
            'horodatage' => $this->horodatage,
            'type' => $this->type,
            'etat_avant' => $this->etatAvant,
            'etat_apres' => $this->etatApres,
            'description' => $this->description,
            'auteur' => $this->auteur,
            'resolu' => $this->resolu,
            'source_donnee' => $this->sourceDonnee,
            'simulation' => $this->sourceDonnee !== 'saisie_manuelle',
        ];
    }

    public static function fromArray(array $ligne): self
    {
        return new self(
            (string) $ligne['id'],
            (string) $ligne['equipement_id'],
            (string) $ligne['horodatage'],
            (string) $ligne['type'],
            $ligne['etat_avant'] ?? null,
            $ligne['etat_apres'] ?? null,
            $ligne['description'] ?? null,
            (string) ($ligne['auteur'] ?? 'simulation'),
            isset($ligne['resolu']) ? (bool) $ligne['resolu'] : null,
            (string) ($ligne['source_donnee'] ?? 'simulation'),
        );
    }
}
