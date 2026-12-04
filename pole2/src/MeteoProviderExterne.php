<?php

declare(strict_types=1);

/**
 * Squelette désactivé par défaut.
 * Aucune clé n'est écrite dans le code : l'URL et l'éventuelle clé viennent de la configuration.
 */
final class MeteoProviderExterne implements MeteoProviderInterface
{
    public function __construct(private array $config)
    {
    }

    public function lireMesures(): ReleveEnvironnement
    {
        $url = trim((string) ($this->config['url_externe'] ?? ''));
        if ($url === '') {
            throw new MeteoIndisponibleException('Fournisseur météo externe non configuré.');
        }
        if (!empty($this->config['cle_api_environnement'])) {
            $url .= (str_contains($url, '?') ? '&' : '?') . 'apikey=' . rawurlencode((string) $this->config['cle_api_environnement']);
        }
        $curl = curl_init($url);
        if ($curl === false) {
            throw new MeteoIndisponibleException('Connexion météo externe impossible.');
        }
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);
        $reponse = curl_exec($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if ($reponse === false || $code >= 400) {
            throw new MeteoIndisponibleException('Source météo externe indisponible.');
        }
        try {
            $json = json_decode($reponse, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new MeteoIndisponibleException('Réponse météo externe illisible.');
        }
        $courant = $json['current'] ?? null;
        if (!is_array($courant)) {
            throw new MeteoIndisponibleException('Réponse météo externe incomplète.');
        }

        return new ReleveEnvironnement(
            '',
            null,
            isset($courant['temperature_2m']) ? (float) $courant['temperature_2m'] : null,
            isset($courant['relative_humidity_2m']) ? (float) $courant['relative_humidity_2m'] : null,
            isset($courant['wind_speed_10m']) ? (float) $courant['wind_speed_10m'] : null,
            maintenantLocal(),
            SourceEnv::METEO_EXTERNE,
            'Source externe',
            'Valeur obtenue auprès d\'une source externe, pas d\'un capteur du camp.',
        );
    }
}
