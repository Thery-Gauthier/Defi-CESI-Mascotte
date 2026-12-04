<?php

declare(strict_types=1);

final class ExpeditionRepository
{
    public function __construct(private StorageManager $stockage)
    {
    }

    /** @return list<Expedition> */
    public function toutes(): array
    {
        return array_map(
            static fn (array $ligne): Expedition => Expedition::fromArray($ligne),
            $this->stockage->lireEnregistrements('expeditions.json')
        );
    }

    /** @param list<Expedition> $expeditions */
    public function sauvegarderToutes(array $expeditions): void
    {
        $this->stockage->ecrireEnregistrements(
            'expeditions.json',
            array_map(static fn (Expedition $e): array => $e->toArray(), $expeditions)
        );
    }
}
