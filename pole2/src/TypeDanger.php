<?php

declare(strict_types=1);

enum TypeDanger: string
{
    case SERPENT = 'serpent';
    case ANIMAL_DANGEREUX = 'animal_dangereux';
    case CHUTE_TEMPERATURE = 'chute_temperature';
    case AIR_DEGRADE = 'air_degrade';
    case ZONE_INSTABLE = 'zone_instable';

    public function libelle(): string
    {
        return match ($this) {
            self::SERPENT => 'Serpent',
            self::ANIMAL_DANGEREUX => 'Animal dangereux',
            self::CHUTE_TEMPERATURE => 'Chute de température',
            self::AIR_DEGRADE => 'Air dégradé',
            self::ZONE_INSTABLE => 'Zone instable',
        };
    }

    public function capteurAssocie(): string
    {
        return match ($this) {
            self::SERPENT, self::ANIMAL_DANGEREUX => 'camera_infrarouge',
            self::CHUTE_TEMPERATURE => 'temperature',
            self::AIR_DEGRADE => 'qualite_air',
            self::ZONE_INSTABLE => 'detecteur_mouvement',
        };
    }
}
