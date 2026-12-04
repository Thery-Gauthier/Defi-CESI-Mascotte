<?php

declare(strict_types=1);

final class CH2019 extends Robot
{
    public string $description = 'Petit robot de surveillance doté de capteurs (simulation)';

    /** @var list<array<string, mixed>> */
    public array $capteurs = [];

    public function toArray(array $contexte = []): array
    {
        return parent::toArray($contexte) + [
            'description' => $this->description,
            'capteurs' => $contexte['capteurs'] ?? $this->capteurs,
            'dernieres_observations' => $contexte['dernieres_observations'] ?? [],
        ];
    }

    public function versPersistance(): array
    {
        return parent::versPersistance() + [
            'description' => $this->description,
            'capteurs' => $this->capteurs,
        ];
    }
}
