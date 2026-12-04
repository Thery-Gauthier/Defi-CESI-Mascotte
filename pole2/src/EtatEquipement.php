<?php

declare(strict_types=1);

enum EtatEquipement: string
{
    case OPERATIONNEL = 'operationnel';
    case A_VERIFIER = 'a_verifier';
    case EN_PANNE = 'en_panne';
    case MAINTENANCE = 'maintenance';
    case INDISPONIBLE = 'indisponible';

    public function libelle(): string
    {
        return match ($this) {
            self::OPERATIONNEL => 'Opérationnel',
            self::A_VERIFIER => 'À vérifier',
            self::EN_PANNE => 'En panne',
            self::MAINTENANCE => 'Maintenance',
            self::INDISPONIBLE => 'Indisponible',
        };
    }

    /** Vrai uniquement pour un équipement opérationnel. « À vérifier » reste un avertissement. */
    public function estUtilisable(): bool
    {
        return $this === self::OPERATIONNEL;
    }
}
