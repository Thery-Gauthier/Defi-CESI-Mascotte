<?php

declare(strict_types=1);

enum StatutRobot: string
{
    case EN_VEILLE = 'en_veille';
    case ACTIF = 'actif';
    case EN_DEPLACEMENT = 'en_deplacement';
    case EN_RETOUR_CAMP = 'en_retour_camp';
    case AU_CAMP = 'au_camp';
    case EN_PANNE = 'en_panne';
    case HORS_LIGNE = 'hors_ligne';

    public function libelle(): string
    {
        return match ($this) {
            self::EN_VEILLE => 'En veille',
            self::ACTIF => 'Actif',
            self::EN_DEPLACEMENT => 'En déplacement',
            self::EN_RETOUR_CAMP => 'Retour au camp (simulé)',
            self::AU_CAMP => 'Au camp',
            self::EN_PANNE => 'En panne (simulation)',
            self::HORS_LIGNE => 'Hors ligne (simulation)',
        };
    }
}
