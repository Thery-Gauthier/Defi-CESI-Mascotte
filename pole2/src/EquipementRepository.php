<?php

declare(strict_types=1);

final class EquipementRepository
{
    public function __construct(private StorageManager $stockage)
    {
    }

    /** @return list<Equipement> */
    public function tous(): array
    {
        return array_map(
            static fn (array $ligne): Equipement => Equipement::fromArray($ligne),
            $this->stockage->lireEnregistrements('equipements.json')
        );
    }

    /** @param list<Equipement> $equipements */
    public function sauvegarderTous(array $equipements): void
    {
        $this->stockage->ecrireEnregistrements(
            'equipements.json',
            array_map(static fn (Equipement $e): array => $e->toArray(), $equipements)
        );
    }
}
