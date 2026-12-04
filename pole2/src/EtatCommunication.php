<?php

declare(strict_types=1);

enum EtatCommunication: string
{
    case CONNECTEE = 'connectee';
    case DEGRADEE = 'degradee';
    case PERDUE = 'perdue';

    public function libelle(): string
    {
        return match ($this) {
            self::CONNECTEE => 'Connectée (simulation)',
            self::DEGRADEE => 'Dégradée (simulation)',
            self::PERDUE => 'Perdue (simulation)',
        };
    }
}
