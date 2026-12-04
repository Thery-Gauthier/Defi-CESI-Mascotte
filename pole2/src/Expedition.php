<?php

declare(strict_types=1);

final class Expedition
{
    public function __construct(
        public string $id,
        public string $nomMission,
        public string $destination,
        public string $dateDepart,
        public float $dureePrevueHeures,
        public StatutExpedition $statut,
        public string $description,
    ) {
    }

    /** Contrat JSON partagé. Seul endroit où les noms de champs sont fixés. */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nom_mission' => $this->nomMission,
            'destination' => $this->destination,
            'date_depart' => $this->dateDepart,
            'duree_prevue_heures' => $this->dureePrevueHeures,
            'statut' => $this->statut->value,
            'description' => $this->description,
            'simulation' => true,
        ];
    }

    public static function fromArray(array $ligne): self
    {
        return new self(
            (string) $ligne['id'],
            (string) $ligne['nom_mission'],
            (string) $ligne['destination'],
            (string) $ligne['date_depart'],
            (float) $ligne['duree_prevue_heures'],
            StatutExpedition::from((string) $ligne['statut']),
            (string) ($ligne['description'] ?? ''),
        );
    }
}
