<?php

declare(strict_types=1);

function h(?string $valeur): string
{
    return htmlspecialchars($valeur ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function maintenantLocal(): string
{
    return (new DateTimeImmutable('now'))->format('Y-m-d\TH:i:s');
}

function maintenantUtc(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z');
}

function normaliserDateIso(string $valeur): string
{
    $valeur = trim(str_replace(' ', 'T', $valeur));
    if ($valeur === '') {
        throw new InvalidArgumentException('La date est obligatoire.');
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $valeur) === 1) {
        $valeur .= ':00';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s', substr($valeur, 0, 19));
    $erreurs = DateTimeImmutable::getLastErrors();
    if ($date === false || ($erreurs['warning_count'] ?? 0) > 0 || ($erreurs['error_count'] ?? 0) > 0) {
        throw new InvalidArgumentException('Date invalide. Format attendu : AAAA-MM-JJTHH:MM:SS.');
    }

    return $date->format('Y-m-d\TH:i:s');
}

function dateVersObjet(string $iso): DateTimeImmutable
{
    return DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s', substr(normaliserDateIso($iso), 0, 19))
        ?: throw new InvalidArgumentException('Date invalide.');
}

function ageMinutes(string $iso): float
{
    $moment = dateVersObjet($iso);
    return (time() - $moment->getTimestamp()) / 60;
}

function identifiantSuivant(string $prefixe, array $existants): string
{
    $max = 0;
    foreach ($existants as $id) {
        if (preg_match('/(\d+)$/', (string) $id, $correspondance) === 1) {
            $max = max($max, (int) $correspondance[1]);
        }
    }

    return sprintf('%s-%03d', $prefixe, $max + 1);
}

function nombreFr(float $valeur, int $decimales = 1): string
{
    return number_format($valeur, $decimales, ',', ' ');
}

function haversineMetres(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $rayon = 6371000.0;
    $p1 = deg2rad($lat1);
    $p2 = deg2rad($lat2);
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2 + cos($p1) * cos($p2) * sin($dLon / 2) ** 2;

    return $rayon * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function repondreJson(array $donnees, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    $donnees['version_contrat'] = Contrat::VERSION;
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    exit;
}

function lireCorpsJson(): array
{
    $brut = file_get_contents('php://input') ?: '';
    if (trim($brut) === '') {
        return [];
    }
    try {
        $donnees = json_decode($brut, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new InvalidArgumentException('Corps JSON invalide.');
    }

    return is_array($donnees) ? $donnees : [];
}

function champPost(string $cle): string
{
    return trim((string) ($_POST[$cle] ?? ''));
}

function flottantPost(string $cle): float
{
    $brut = str_replace(',', '.', champPost($cle));
    if ($brut === '' || !is_numeric($brut)) {
        throw new InvalidArgumentException('Nombre invalide pour « ' . $cle . ' ».');
    }

    return (float) $brut;
}

function flottantPostOptionnel(string $cle): ?float
{
    $brut = str_replace(',', '.', champPost($cle));
    if ($brut === '') {
        return null;
    }
    if (!is_numeric($brut)) {
        throw new InvalidArgumentException('Nombre invalide pour « ' . $cle . ' ».');
    }

    return (float) $brut;
}
