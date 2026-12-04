<?php

declare(strict_types=1);

enum FraicheurEnv: string
{
    case A_JOUR = 'a_jour';
    case ANCIENNE = 'ancienne';
    case OBSOLETE = 'obsolete';
    case INCONNUE = 'inconnue';

    public function libelle(): string
    {
        return match ($this) {
            self::A_JOUR => 'À jour',
            self::ANCIENNE => 'Ancienne',
            self::OBSOLETE => 'Obsolète',
            self::INCONNUE => 'Inconnue',
        };
    }
}
