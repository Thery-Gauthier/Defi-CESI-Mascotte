<?php

declare(strict_types=1);

final class ChecklistRepository
{
    public function __construct(private StorageManager $stockage)
    {
    }

    /** @return list<ChecklistSortie> */
    public function toutes(): array
    {
        return array_map(
            static fn (array $ligne): ChecklistSortie => ChecklistSortie::fromArray($ligne),
            $this->stockage->lireEnregistrements('checklists.json')
        );
    }

    /** @param list<ChecklistSortie> $listes */
    public function sauvegarderToutes(array $listes): void
    {
        $this->stockage->ecrireEnregistrements(
            'checklists.json',
            array_map(static fn (ChecklistSortie $c): array => $c->toArray(), $listes)
        );
    }

    public function lireModele(): array
    {
        $chemin = 'checklist_modele.json';
        if (!is_file($this->stockage->chemin($chemin))) {
            $this->stockage->ecrireEnregistrements($chemin, ChecklistService::modeleParDefaut());
        }

        return $this->stockage->lireEnregistrements($chemin);
    }
}
