<?php

declare(strict_types=1);

enum CategorieEquipement: string
{
    case ENERGIE_SOLAIRE = 'energie_solaire';
    case ENERGIE_EOLIENNE = 'energie_eolienne';
    case COMMUNICATION = 'communication';
    case BATTERIE = 'batterie';
    case NAVIGATION = 'navigation';
    case SECOURS = 'secours';
    case ROBOT = 'robot';
    case AUTRE = 'autre';

    public function libelle(): string
    {
        return match ($this) {
            self::ENERGIE_SOLAIRE => 'Énergie solaire',
            self::ENERGIE_EOLIENNE => 'Énergie éolienne',
            self::COMMUNICATION => 'Communication',
            self::BATTERIE => 'Batterie',
            self::NAVIGATION => 'Navigation',
            self::SECOURS => 'Matériel de secours',
            self::ROBOT => 'Robot',
            self::AUTRE => 'Autre',
        };
    }
}
