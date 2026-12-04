<?php

declare(strict_types=1);

/** Vocabulaire unique du module santé, sécurité et téléassistance. */
final class ReferentielPole3
{
    public const TYPES = ['sante', 'environnement', 'ressource', 'robot', 'navigation', 'communication', 'urgence'];
    public const GRAVITES = ['faible' => 1, 'moyenne' => 2, 'elevee' => 3, 'critique' => 4];
    public const STATUTS = ['nouvelle' => 1, 'prise_en_compte' => 2, 'resolue' => 3, 'cloturee' => 4];

    public static function libelleStatut(string $statut): string
    {
        return match ($statut) {
            'nouvelle' => 'Nouvelle',
            'prise_en_compte' => 'Prise en compte',
            'resolue' => 'Résolue',
            'cloturee' => 'Clôturée',
            default => $statut,
        };
    }

    public static function libelleGravite(string $gravite): string
    {
        return match ($gravite) {
            'faible' => 'Faible',
            'moyenne' => 'Moyenne',
            'elevee' => 'Élevée',
            'critique' => 'Critique',
            default => $gravite,
        };
    }

    public static function libelleTransmission(string $etat): string
    {
        return match ($etat) {
            'en_attente_envoi' => 'en attente d\'envoi',
            'envoi_en_cours' => 'envoi en cours',
            'synchronise_simulation' => 'synchronisé (simulation)',
            'echec' => 'Échec d\'envoi, nouvelle tentative prévue',
            default => $etat,
        };
    }

    public static function suivante(string $statut): ?string
    {
        return match ($statut) {
            'nouvelle' => 'prise_en_compte',
            'prise_en_compte' => 'resolue',
            'resolue' => 'cloturee',
            default => null,
        };
    }

    /** @param list<string> $gravitesActives */
    public static function niveauGlobal(array $gravitesActives): array
    {
        $max = 0;
        foreach ($gravitesActives as $gravite) {
            $max = max($max, self::GRAVITES[$gravite] ?? 0);
        }
        if ($max >= 3) {
            return ['code' => 'critique', 'libelle' => 'Critique'];
        }
        if ($max >= 1) {
            return ['code' => 'attention', 'libelle' => 'Attention'];
        }

        return ['code' => 'normal', 'libelle' => 'Normal'];
    }

    public static function enUtc(string $horodatage): string
    {
        if (str_ends_with($horodatage, 'Z')) {
            return $horodatage;
        }
        $date = dateVersObjet($horodatage);

        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }
}
