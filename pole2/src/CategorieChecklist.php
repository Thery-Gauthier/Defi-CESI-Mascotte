<?php

declare(strict_types=1);

enum CategorieChecklist: string
{
    case SANTE_SECOURS = 'sante_secours';
    case EAU = 'eau';
    case NOURRITURE = 'nourriture';
    case ENERGIE = 'energie';
    case COMMUNICATION = 'communication';
    case NAVIGATION = 'navigation';
    case ROBOTS = 'robots';
    case CAMP_SURVIE = 'camp_survie';

    public function libelle(): string
    {
        return match ($this) {
            self::SANTE_SECOURS => 'Santé et secours',
            self::EAU => 'Eau',
            self::NOURRITURE => 'Nourriture',
            self::ENERGIE => 'Énergie',
            self::COMMUNICATION => 'Communication',
            self::NAVIGATION => 'Navigation',
            self::ROBOTS => 'Robots',
            self::CAMP_SURVIE => 'Camp et matériel de survie',
        };
    }
}
