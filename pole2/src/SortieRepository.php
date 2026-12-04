<?php

declare(strict_types=1);

final class SortieRepository
{
    public function __construct(private StorageManager $stockage)
    {
    }

    /** @return list<Sortie> */
    public function toutes(): array
    {
        return array_map(
            static fn (array $ligne): Sortie => Sortie::fromArray($ligne),
            $this->stockage->lireEnregistrements('sorties.json')
        );
    }

    /** @param list<Sortie> $sorties */
    public function sauvegarderToutes(array $sorties): void
    {
        $this->stockage->ecrireEnregistrements(
            'sorties.json',
            array_map(static fn (Sortie $s): array => $s->toArray(), $sorties)
        );
    }
}
