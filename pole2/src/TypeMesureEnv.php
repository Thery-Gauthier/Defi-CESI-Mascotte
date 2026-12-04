<?php

declare(strict_types=1);

enum TypeMesureEnv: string
{
    case TEMPERATURE = 'temperature_c';
    case HUMIDITE = 'humidite_pourcent';
    case VENT = 'vent_kmh';

    public function libelle(): string
    {
        return match ($this) {
            self::TEMPERATURE => 'Température',
            self::HUMIDITE => 'Humidité',
            self::VENT => 'Vent',
        };
    }

    public function unite(): string
    {
        return match ($this) {
            self::TEMPERATURE => '°C',
            self::HUMIDITE => '%',
            self::VENT => 'km/h',
        };
    }
}
