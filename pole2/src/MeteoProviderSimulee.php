<?php

declare(strict_types=1);

/** Relevés calculés en continu, comme des capteurs déjà en service. */
final class MeteoProviderSimulee implements MeteoProviderInterface
{
    public function __construct(private array $config)
    {
    }

    public function lireMesures(): ReleveEnvironnement
    {
        if (!empty($this->config['reseau_indisponible'])) {
            throw new MeteoIndisponibleException('Capteurs météo momentanément indisponibles.');
        }
        $valeurs = $this->calculer(new DateTimeImmutable('now'), $this->config['episode'] ?? null);

        return new ReleveEnvironnement(
            '',
            null,
            $valeurs['temperature_c'],
            $valeurs['humidite_pourcent'],
            $valeurs['vent_kmh'],
            maintenantLocal(),
            SourceEnv::SIMULATION,
            (string) ($this->config['lieu'] ?? 'Camp de base'),
            null,
        );
    }

    /** @return array{temperature_c: float, humidite_pourcent: float, vent_kmh: float} */
    public function calculer(DateTimeImmutable $moment, ?string $episode = null): array
    {
        $heure = (int) $moment->format('G') + ((int) $moment->format('i') / 60);
        $min = (float) ($this->config['temp_min_nuit'] ?? 12);
        $max = (float) ($this->config['temp_max_jour'] ?? 34);
        $milieu = ($min + $max) / 2;
        $amplitude = ($max - $min) / 2;
        $temperature = $milieu + $amplitude * cos((($heure - 15) / 24) * 2 * M_PI);
        $graine = (int) ($this->config['graine'] ?? 2018);
        $indice = (int) $moment->format('YmdHi');
        $bruit = (($indice + $graine) % 7 - 3) * 0.15;
        $temperature += $bruit;
        $humidite = 78 - ($temperature - 18) * 1.15 + ((($indice + 3) % 5) - 2);
        $vent = 14 + 6 * sin((($heure + ($graine % 5)) / 24) * 2 * M_PI);
        $vent += (($indice % 5) - 2) * 0.4;
        if ($episode === 'chaleur') {
            $temperature = 42.0;
            $humidite = 12.0;
        } elseif ($episode === 'froid') {
            $temperature = -6.0;
            $humidite = 40.0;
        } elseif ($episode === 'vent') {
            $vent = 65.0;
        }

        return [
            'temperature_c' => round(max(-60, min(60, $temperature)), 1),
            'humidite_pourcent' => round(max(0, min(100, $humidite)), 1),
            'vent_kmh' => round(max(0, $vent), 1),
        ];
    }
}
