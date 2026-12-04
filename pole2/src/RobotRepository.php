<?php

declare(strict_types=1);

final class RobotRepository
{
    public function __construct(private StorageManager $stockage)
    {
    }

    /** @return list<Robot> */
    public function tous(): array
    {
        return array_map(
            static fn (array $ligne): Robot => Robot::fromArray($ligne),
            $this->stockage->lireEnregistrements('robots.json')
        );
    }

    /** @param list<Robot> $robots */
    public function sauvegarderTous(array $robots): void
    {
        $this->stockage->ecrireEnregistrements(
            'robots.json',
            array_map(static fn (Robot $r): array => $r->versPersistance(), $robots)
        );
    }
}
