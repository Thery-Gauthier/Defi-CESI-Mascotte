<?php

declare(strict_types=1);

final class QrX16 extends Robot
{
    public string $description = 'Robot 4x4 autonome accompagnant l\'explorateur (simulation)';
    public ?string $missionEnCours = 'accompagnement';
    public ?float $capaciteChargementKg = 40.0;

    public function toArray(array $contexte = []): array
    {
        return parent::toArray($contexte) + [
            'description' => $this->description,
            'mission_en_cours' => $this->missionEnCours,
            'capacite_chargement_kg' => $this->capaciteChargementKg,
            'distance_au_camp_metres' => $contexte['distance_au_camp_metres'] ?? null,
        ];
    }

    public function versPersistance(): array
    {
        return parent::versPersistance() + [
            'description' => $this->description,
            'mission_en_cours' => $this->missionEnCours,
            'capacite_chargement_kg' => $this->capaciteChargementKg,
        ];
    }

    public static function depuis(Robot $base, ?string $mission, ?float $capacite): self
    {
        $robot = new self(
            $base->id,
            $base->sortieId,
            TypeRobot::QRX16,
            $base->nom,
            $base->statut,
            $base->communication,
            $base->seuilBatterieBas,
            $base->seuilBatterieCritique,
            $base->ressourceId,
            $base->equipementId,
            $base->derniereMiseAJour,
            $base->positionActuelle,
            $base->dernierePositionConnue,
            $base->notes,
            $base->fige,
        );
        $robot->missionEnCours = $mission;
        $robot->capaciteChargementKg = $capacite;

        return $robot;
    }
}
