<?php

declare(strict_types=1);

class Robot
{
    public function __construct(
        public string $id,
        public string $sortieId,
        public TypeRobot $type,
        public string $nom,
        public StatutRobot $statut,
        public EtatCommunication $communication,
        public float $seuilBatterieBas,
        public float $seuilBatterieCritique,
        public ?string $ressourceId,
        public ?string $equipementId,
        public string $derniereMiseAJour,
        public ?array $positionActuelle = null,
        public ?array $dernierePositionConnue = null,
        public ?string $notes = null,
        public bool $fige = false,
    ) {
    }

    /**
     * Forme JSON unique. Le contexte (batterie, disponibilité) est calculé par RobotService.
     *
     * @param array<string, mixed> $contexte
     */
    public function toArray(array $contexte = []): array
    {
        $communicationPerdue = $this->communication === EtatCommunication::PERDUE;
        $position = $communicationPerdue
            ? ($this->dernierePositionConnue ?? $this->positionActuelle)
            : $this->positionActuelle;
        if (is_array($position)) {
            $position['simulation'] = true;
            $position['fiable'] = !$communicationPerdue && ($position['fiable'] ?? true);
            if ($communicationPerdue) {
                $position['mention'] = 'dernière position connue, non mise à jour';
            }
        }

        return [
            'id' => $this->id,
            'sortie_id' => $this->sortieId,
            'type' => $this->type->value,
            'nom' => $this->nom,
            'statut' => $this->statut->value,
            'disponibilite' => $contexte['disponibilite'] ?? null,
            'raisons_disponibilite' => $contexte['raisons'] ?? [],
            'etat_communication' => $this->communication->value,
            'niveau_batterie_pourcent' => $contexte['niveau_batterie_pourcent'] ?? null,
            'niveau_alerte_batterie' => $contexte['niveau_alerte_batterie'] ?? null,
            'ressource_id' => $this->ressourceId,
            'equipement_id' => $this->equipementId,
            'position' => $position,
            'position_actuelle' => $this->positionActuelle,
            'derniere_position_connue' => $this->dernierePositionConnue,
            'derniere_mise_a_jour' => $this->derniereMiseAJour,
            'notes' => $this->notes,
            'fige' => $this->fige,
            'source_donnee' => 'simulation',
            'simulation' => true,
        ];
    }

    public function versPersistance(): array
    {
        return [
            'id' => $this->id,
            'sortie_id' => $this->sortieId,
            'type' => $this->type->value,
            'nom' => $this->nom,
            'statut' => $this->statut->value,
            'etat_communication' => $this->communication->value,
            'seuil_batterie_bas' => $this->seuilBatterieBas,
            'seuil_batterie_critique' => $this->seuilBatterieCritique,
            'ressource_id' => $this->ressourceId,
            'equipement_id' => $this->equipementId,
            'derniere_mise_a_jour' => $this->derniereMiseAJour,
            'position_actuelle' => $this->positionActuelle,
            'derniere_position_connue' => $this->dernierePositionConnue,
            'notes' => $this->notes,
            'fige' => $this->fige,
            'source_donnee' => 'simulation',
            'simulation' => true,
        ];
    }

    public static function fromArray(array $ligne): self
    {
        $type = TypeRobot::from((string) $ligne['type']);
        $robot = $type === TypeRobot::QRX16
            ? new QrX16(...self::arguments($ligne))
            : ($type === TypeRobot::CH2019 ? new CH2019(...self::arguments($ligne)) : new self(...self::arguments($ligne)));
        if ($robot instanceof QrX16) {
            $robot->missionEnCours = $ligne['mission_en_cours'] ?? null;
            $robot->capaciteChargementKg = isset($ligne['capacite_chargement_kg']) ? (float) $ligne['capacite_chargement_kg'] : null;
        }
        if ($robot instanceof CH2019) {
            $robot->capteurs = $ligne['capteurs'] ?? [];
        }

        return $robot;
    }

    /** @return array<int, mixed> */
    private static function arguments(array $ligne): array
    {
        return [
            (string) $ligne['id'],
            (string) $ligne['sortie_id'],
            TypeRobot::from((string) $ligne['type']),
            (string) $ligne['nom'],
            StatutRobot::from((string) $ligne['statut']),
            EtatCommunication::from((string) $ligne['etat_communication']),
            (float) ($ligne['seuil_batterie_bas'] ?? 25),
            (float) ($ligne['seuil_batterie_critique'] ?? 10),
            $ligne['ressource_id'] ?? null,
            $ligne['equipement_id'] ?? null,
            (string) $ligne['derniere_mise_a_jour'],
            $ligne['position_actuelle'] ?? null,
            $ligne['derniere_position_connue'] ?? null,
            $ligne['notes'] ?? null,
            (bool) ($ligne['fige'] ?? false),
        ];
    }
}
