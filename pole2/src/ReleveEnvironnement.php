<?php

declare(strict_types=1);

final class ReleveEnvironnement
{
    public function __construct(
        public string $id,
        public ?string $sortieId,
        public ?float $temperatureC,
        public ?float $humiditePourcent,
        public ?float $ventKmh,
        public string $horodatage,
        public SourceEnv $source,
        public string $lieu,
        public ?string $note = null,
    ) {
    }

    public function estSimulation(): bool
    {
        return $this->source === SourceEnv::SIMULATION;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sortie_id' => $this->sortieId,
            'lieu' => $this->lieu,
            'temperature_c' => $this->temperatureC,
            'humidite_pourcent' => $this->humiditePourcent,
            'vent_kmh' => $this->ventKmh,
            'horodatage' => $this->horodatage,
            'source' => $this->source->value,
            'est_simulation' => $this->estSimulation(),
            'note' => $this->note,
            'simulation' => $this->estSimulation(),
        ];
    }

    public static function fromArray(array $ligne): self
    {
        return new self(
            (string) $ligne['id'],
            $ligne['sortie_id'] ?? null,
            isset($ligne['temperature_c']) ? (float) $ligne['temperature_c'] : null,
            isset($ligne['humidite_pourcent']) ? (float) $ligne['humidite_pourcent'] : null,
            isset($ligne['vent_kmh']) ? (float) $ligne['vent_kmh'] : null,
            (string) $ligne['horodatage'],
            SourceEnv::from((string) $ligne['source']),
            (string) ($ligne['lieu'] ?? 'Camp de base (fictif)'),
            $ligne['note'] ?? null,
        );
    }
}
