<?php

declare(strict_types=1);

final class SignalementRepository
{
    public function __construct(private StorageManager $stockage)
    {
    }

    /** @return list<SignalementEquipement> */
    public function tous(): array
    {
        return array_map(
            static fn (array $ligne): SignalementEquipement => SignalementEquipement::fromArray($ligne),
            $this->stockage->lireEnregistrements('signalements_equipements.json')
        );
    }

    /** @param list<SignalementEquipement> $signalements */
    public function sauvegarderTous(array $signalements): void
    {
        $this->stockage->ecrireEnregistrements(
            'signalements_equipements.json',
            array_map(static fn (SignalementEquipement $s): array => $s->toArray(), $signalements)
        );
    }
}
