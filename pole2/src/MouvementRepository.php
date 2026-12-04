<?php

declare(strict_types=1);

final class MouvementRepository
{
    public function __construct(private StorageManager $stockage)
    {
    }

    /** @return list<MouvementRessource> */
    public function tous(): array
    {
        return array_map(
            static fn (array $ligne): MouvementRessource => MouvementRessource::fromArray($ligne),
            $this->stockage->lireEnregistrements('mouvements_ressources.json')
        );
    }

    /** @param list<MouvementRessource> $mouvements */
    public function sauvegarderTous(array $mouvements): void
    {
        $this->stockage->ecrireEnregistrements(
            'mouvements_ressources.json',
            array_map(static fn (MouvementRessource $m): array => $m->toArray(), $mouvements)
        );
    }
}
