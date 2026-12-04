<?php

declare(strict_types=1);

enum StatutSortie: string
{
    case PLANIFIEE = 'planifiee';
    case EN_COURS = 'en_cours';
    case TERMINEE = 'terminee';
    case INTERROMPUE = 'interrompue';

    public function libelle(): string
    {
        return match ($this) {
            self::PLANIFIEE => 'Planifiée',
            self::EN_COURS => 'En cours',
            self::TERMINEE => 'Terminée',
            self::INTERROMPUE => 'Interrompue',
        };
    }

    public function peutAllerVers(self $cible): bool
    {
        return match ($this) {
            self::PLANIFIEE => $cible === self::EN_COURS,
            self::EN_COURS => $cible === self::TERMINEE || $cible === self::INTERROMPUE,
            self::TERMINEE, self::INTERROMPUE => false,
        };
    }

    public function estFigee(): bool
    {
        return $this === self::TERMINEE || $this === self::INTERROMPUE;
    }
}
