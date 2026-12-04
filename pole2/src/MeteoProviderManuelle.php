<?php

declare(strict_types=1);

final class MeteoProviderManuelle implements MeteoProviderInterface
{
    public function __construct(private ?float $temperature, private ?float $humidite, private ?float $vent, private ?string $note)
    {
    }

    public function lireMesures(): ReleveEnvironnement
    {
        return new ReleveEnvironnement(
            '',
            null,
            $this->temperature,
            $this->humidite,
            $this->vent,
            maintenantLocal(),
            SourceEnv::SAISIE_MANUELLE,
            'Camp de base (fictif)',
            $this->note,
        );
    }
}
