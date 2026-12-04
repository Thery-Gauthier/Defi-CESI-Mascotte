<?php

declare(strict_types=1);

enum TypeRessource: string
{
    case EAU = 'eau';
    case NOURRITURE = 'nourriture';
    case ENERGIE = 'energie';
    case BATTERIE = 'batterie';

    public function libelle(): string
    {
        return match ($this) {
            self::EAU => 'Eau',
            self::NOURRITURE => 'Nourriture',
            self::ENERGIE => 'Énergie',
            self::BATTERIE => 'Batterie',
        };
    }
}
