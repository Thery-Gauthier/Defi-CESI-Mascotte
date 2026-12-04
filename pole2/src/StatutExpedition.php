<?php

declare(strict_types=1);

enum StatutExpedition: string
{
    case PREPARATION = 'preparation';
    case PRETE = 'prete';
    case EN_COURS = 'en_cours';
    case TERMINEE = 'terminee';
    case INTERROMPUE = 'interrompue';

    public function libelle(): string
    {
        return match ($this) {
            self::PREPARATION => 'Préparation',
            self::PRETE => 'Prête',
            self::EN_COURS => 'En cours',
            self::TERMINEE => 'Terminée',
            self::INTERROMPUE => 'Interrompue',
        };
    }

    public function peutAllerVers(self $cible): bool
    {
        return match ($this) {
            self::PREPARATION => $cible === self::PRETE,
            self::PRETE => $cible === self::EN_COURS,
            self::EN_COURS => $cible === self::TERMINEE || $cible === self::INTERROMPUE,
            self::INTERROMPUE => $cible === self::EN_COURS,
            self::TERMINEE => false,
        };
    }

    /** @return list<self> */
    public function suivantes(): array
    {
        return array_values(array_filter(self::cases(), fn (self $statut): bool => $this->peutAllerVers($statut)));
    }
}
