<?php

declare(strict_types=1);

require_once __DIR__ . '/_init.php';

function htmlPanneauCap(): string
{
    $app = application();
    $mission = $app->expeditions()->getMissionEnCours();
    $sortie = $mission ? $app->sorties()->sortieEnCours($mission->id) : $app->sorties()->sortieEnCours();
    if ($sortie === null) {
        return '<p class="releve-note">Aucune sortie en cours. Le cap s\'affichera lorsqu\'une sortie sera démarrée.</p>';
    }

$position = null;
if (class_exists('TeleassistanceService')) {
    $vue = $app->teleassistance()->vue();
    $position = $vue['position'] ?? null;
}
$gps = is_array($position) && isset($position['latitude'], $position['longitude']);
$cible = $sortie->pointCamp;
if ($gps && isset($cible['latitude'], $cible['longitude'])) {
    $cap = capDegres((float) $position['latitude'], (float) $position['longitude'], (float) $cible['latitude'], (float) $cible['longitude']);
} else {
    $cap = null;
}
$vents = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];
$sigle = $cap === null ? '' : $vents[(int) floor(fmod($cap + 22.5, 360) / 45)];
$degres = $cap === null ? null : (int) round($cap) % 360;

$duree = $sortie->dureeEstimeeHeures;
$resteHeures = $duree;
if ($sortie->dateDebutReelle) {
    $debut = strtotime($sortie->dateDebutReelle);
    if ($debut !== false) {
        $resteHeures = max(0, $duree - (time() - $debut) / 3600);
    }
}

$points = array_values($sortie->itineraire);
$totalMetres = distanceItineraireMetres($points);
$resteMetres = $totalMetres;
if ($gps && $points !== []) {
    $proche = 0;
    $plusCourt = INF;
    foreach ($points as $index => $point) {
        $ecart = haversineMetres((float) $position['latitude'], (float) $position['longitude'], (float) $point['latitude'], (float) $point['longitude']);
        if ($ecart < $plusCourt) {
            $plusCourt = $ecart;
            $proche = $index;
        }
    }
    $resteMetres = $plusCourt;
    for ($index = $proche + 1, $nombre = count($points); $index < $nombre; $index++) {
        $resteMetres += haversineMetres(
            (float) $points[$index - 1]['latitude'],
            (float) $points[$index - 1]['longitude'],
            (float) $points[$index]['latitude'],
            (float) $points[$index]['longitude']
        );
    }
}

ob_start();
echo '<div class="releve-feuille">';
echo '<span class="releve-poignee"></span>';
echo '<h2 class="releve-titre">Détail du cap</h2>';
echo '<article class="releve-mesure duree"><span class="etiquette"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 8v4.5l3 2"/></svg>Durée</span>';
echo '<b>' . h(dureeLisible($duree)) . '</b>';
$ligneDuree = $sortie->dateDebutReelle
    ? ($resteHeures <= 0 ? 'durée atteinte' : dureeLisible($resteHeures) . ' restantes')
    : 'pas encore commencée';
echo '<small>' . h($ligneDuree) . '</small></article>';
echo '<article class="releve-mesure distance"><span class="etiquette"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 17 10 7l3 5 2-3 4 8"/><path d="M5 17h14"/></svg>Distance</span>';
echo '<b>' . h(kilometresCompacts($totalMetres)) . '</b>';
echo '<small>' . h(kilometresCompacts($resteMetres) . ' restants') . '</small></article>';
echo cadranCap($degres, $sigle);
echo '<a class="releve-urgence" href="' . h(url3('teleassistance.php')) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9a6 6 0 0 1 12 0c0 5 2 6 2 6H4s2-1 2-6Z"/><path d="M10 18a2 2 0 0 0 4 0"/></svg>Alerte d\'urgence</a>';
echo '</div>';
echo '<p class="releve-note">Le cap part de la position enregistrée.</p>';

    return (string) ob_get_clean();
}

if (basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'boussole.php') {
    header('Location: ' . url2('carte.php#cap'));
    exit;
}

function kilometresCompacts(float $metres): string
{
    if ($metres >= 1000) {
        return nombreFr($metres / 1000, $metres >= 10000 ? 0 : 1) . 'km';
    }

    return (string) (int) round($metres) . 'm';
}

function cadranCap(?int $degres, string $sigle): string
{
    $cx = 188.5;
    $cy = 420.5;
    $traits = '';
    for ($angle = 0; $angle < 360; $angle += 6) {
        $radian = deg2rad($angle - 90);
        $majeur = $angle % 30 === 0;
        $rayonInterieur = $majeur ? 103.5 : 109.0;
        $traits .= '<line x1="' . r2($cx + cos($radian) * $rayonInterieur) . '" y1="' . r2($cy + sin($radian) * $rayonInterieur) . '" x2="' . r2($cx + cos($radian) * 115.2) . '" y2="' . r2($cy + sin($radian) * 115.2) . '" stroke="#d5d5d5" stroke-width="' . ($majeur ? '1.35' : '0.75') . '" stroke-linecap="round"/>';
    }
    $nombres = '';
    for ($angle = 0; $angle < 360; $angle += 30) {
        $radian = deg2rad($angle - 90);
        $x = r2($cx + cos($radian) * 93.5);
        $y = r2($cy + sin($radian) * 93.5);
        $nombres .= '<text x="' . $x . '" y="' . $y . '" fill="#dedede" font-size="11" font-weight="500" text-anchor="middle" dominant-baseline="middle" transform="rotate(' . $angle . ' ' . $x . ' ' . $y . ')">' . $angle . '</text>';
    }
    $centre = $degres === null
        ? '<text x="188.5" y="426" fill="#f4f4f4" font-size="34" font-weight="700" text-anchor="middle">—</text>'
        : '<text x="188.5" y="422" fill="#f5f5f5" font-size="36" font-weight="700" text-anchor="middle" letter-spacing="-1">' . $degres . '</text>'
            . '<text x="' . r2(188.5 + strlen((string) $degres) * 11.2) . '" y="402" fill="#f5f5f5" font-size="16" font-weight="600" text-anchor="start">°</text>'
            . '<text x="188.5" y="446" fill="#f3f3f3" font-size="15" font-weight="620" text-anchor="middle">' . h($sigle) . '</text>';
    $lettres = <<<'SVG'
<path d="M195.933 292H193.176L182.089 275.188V292H179.333V270.856H182.089L193.176 287.638V270.856H195.933V292Z"/>
<path d="M60.8689 409.886L54.7498 431H51.66L46.7525 414.006L41.6634 431L38.6038 431.03L32.6967 409.886H35.6351L40.2396 427.789L45.3288 409.886H48.4186L53.2655 427.728L57.9002 409.886H60.8689Z"/>
<path d="M323.089 412.128V419.186H330.784V421.458H323.089V428.728H331.692V431H320.333V409.856H331.692V412.128H323.089Z"/>
<path d="M188.027 570.212C186.634 570.212 185.382 569.97 184.271 569.485C183.18 568.98 182.322 568.294 181.696 567.425C181.07 566.537 180.747 565.517 180.727 564.366H183.665C183.766 565.355 184.17 566.193 184.877 566.88C185.604 567.546 186.654 567.88 188.027 567.88C189.34 567.88 190.37 567.556 191.117 566.91C191.884 566.244 192.268 565.396 192.268 564.366C192.268 563.558 192.046 562.901 191.602 562.397C191.157 561.892 190.602 561.508 189.936 561.245C189.269 560.983 188.371 560.7 187.24 560.397C185.846 560.034 184.725 559.67 183.877 559.307C183.049 558.943 182.332 558.378 181.726 557.61C181.141 556.823 180.848 555.773 180.848 554.46C180.848 553.309 181.141 552.289 181.726 551.4C182.312 550.512 183.13 549.825 184.18 549.34C185.25 548.856 186.472 548.613 187.845 548.613C189.825 548.613 191.44 549.108 192.692 550.098C193.965 551.087 194.682 552.4 194.843 554.036H191.814C191.713 553.228 191.289 552.521 190.542 551.915C189.794 551.289 188.805 550.976 187.573 550.976C186.422 550.976 185.483 551.279 184.756 551.885C184.029 552.471 183.665 553.299 183.665 554.369C183.665 555.136 183.877 555.762 184.301 556.247C184.746 556.732 185.281 557.105 185.907 557.368C186.553 557.61 187.452 557.893 188.603 558.216C189.996 558.6 191.117 558.984 191.965 559.367C192.813 559.731 193.54 560.306 194.146 561.094C194.752 561.861 195.055 562.912 195.055 564.244C195.055 565.274 194.782 566.244 194.237 567.152C193.692 568.061 192.884 568.798 191.814 569.364C190.743 569.929 189.481 570.212 188.027 570.212Z"/>
SVG;

    return '<div class="releve-compas"><svg viewBox="17 255 332 332" role="img" aria-label="' . h($degres === null ? 'Cap indisponible' : 'Cap ' . $degres . ' degrés ' . $sigle) . '">'
        . '<rect x="17" y="255" width="332" height="332" rx="58" fill="#1b1b1b"/>'
        . '<circle cx="188.5" cy="420.5" r="116.5" fill="#303030"/>'
        . $traits
        . $nombres
        . '<circle cx="188.5" cy="420.5" r="79.5" fill="#141414"/>'
        . '<circle cx="188.5" cy="420.5" r="79.5" fill="none" stroke="#4a4a4a" stroke-width="1.2"/>'
        . '<g fill="#efefef">' . $lettres . '</g>'
        . $centre
        . '</svg></div>';
}

function r2(float $valeur): string
{
    return (string) round($valeur, 2);
}
