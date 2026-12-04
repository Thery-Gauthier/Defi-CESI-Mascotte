<?php

declare(strict_types=1);

enum SourceEnv: string
{
    case SIMULATION = 'simulation';
    case SAISIE_MANUELLE = 'saisie_manuelle';
    case METEO_EXTERNE = 'meteo_externe';

    public function libelle(): string
    {
        return match ($this) {
            self::SIMULATION => 'Capteur',
            self::SAISIE_MANUELLE => 'Saisie manuelle',
            self::METEO_EXTERNE => 'Météo externe',
        };
    }
}
