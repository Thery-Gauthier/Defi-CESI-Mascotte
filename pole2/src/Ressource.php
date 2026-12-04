<?php

declare(strict_types=1);

final class Ressource
{
    public function __construct(
        public string $id,
        public string $sortieId,
        public string $nom,
        public TypeRessource $type,
        public float $quantiteActuelle,
        public string $unite,
        public ?float $capaciteMax,
        public float $seuilBas,
        public float $seuilCritique,
        public ?float $consommationHoraireEstimee,
        public string $sourceDonnee,
        public string $derniereMiseAJour,
        public string $niveauAlerte = 'normal',
        public bool $gelee = false,
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sortie_id' => $this->sortieId,
            'nom' => $this->nom,
            'type' => $this->type->value,
            'quantite_actuelle' => $this->quantiteActuelle,
            'unite' => $this->unite,
            'capacite_max' => $this->capaciteMax,
            'seuil_bas' => $this->seuilBas,
            'seuil_critique' => $this->seuilCritique,
            'consommation_horaire_estimee' => $this->consommationHoraireEstimee,
            'source_donnee' => $this->sourceDonnee,
            'derniere_mise_a_jour' => $this->derniereMiseAJour,
            'niveau_alerte' => $this->niveauAlerte,
            'gelee' => $this->gelee,
            'simulation' => $this->sourceDonnee !== 'saisie_manuelle',
        ];
    }

    public static function fromArray(array $ligne): self
    {
        return new self(
            (string) $ligne['id'],
            (string) $ligne['sortie_id'],
            (string) $ligne['nom'],
            TypeRessource::from((string) $ligne['type']),
            (float) $ligne['quantite_actuelle'],
            (string) $ligne['unite'],
            isset($ligne['capacite_max']) ? (float) $ligne['capacite_max'] : null,
            (float) $ligne['seuil_bas'],
            (float) $ligne['seuil_critique'],
            isset($ligne['consommation_horaire_estimee']) ? (float) $ligne['consommation_horaire_estimee'] : null,
            (string) ($ligne['source_donnee'] ?? 'simulation'),
            (string) $ligne['derniere_mise_a_jour'],
            (string) ($ligne['niveau_alerte'] ?? 'normal'),
            (bool) ($ligne['gelee'] ?? false),
        );
    }
}
