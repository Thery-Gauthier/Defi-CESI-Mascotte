<?php

declare(strict_types=1);

final class ObservationRepository
{
    public function __construct(private StorageManager $stockage)
    {
    }

    /** @return list<array<string, mixed>> */
    public function toutes(): array
    {
        return $this->stockage->lireEnregistrements('observations_ch2019.json');
    }

    /** @param list<array<string, mixed>> $observations */
    public function sauvegarderToutes(array $observations): void
    {
        $this->stockage->ecrireEnregistrements('observations_ch2019.json', $observations);
    }
}
