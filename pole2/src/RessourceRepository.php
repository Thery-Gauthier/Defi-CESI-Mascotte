<?php

declare(strict_types=1);

final class RessourceRepository
{
    public function __construct(private StorageManager $stockage)
    {
    }

    /** @return list<Ressource> */
    public function toutes(): array
    {
        return array_map(
            static fn (array $ligne): Ressource => Ressource::fromArray($ligne),
            $this->stockage->lireEnregistrements('ressources.json')
        );
    }

    /** @param list<Ressource> $ressources */
    public function sauvegarderToutes(array $ressources): void
    {
        $this->stockage->ecrireEnregistrements(
            'ressources.json',
            array_map(static fn (Ressource $r): array => $r->toArray(), $ressources)
        );
    }
}
