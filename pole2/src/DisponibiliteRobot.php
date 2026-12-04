<?php

declare(strict_types=1);

enum DisponibiliteRobot: string
{
    case DISPONIBLE = 'disponible';
    case OCCUPE = 'occupe';
    case INDISPONIBLE = 'indisponible';

    public function libelle(): string
    {
        return match ($this) {
            self::DISPONIBLE => 'Disponible',
            self::OCCUPE => 'Occupé',
            self::INDISPONIBLE => 'Indisponible',
        };
    }
}
