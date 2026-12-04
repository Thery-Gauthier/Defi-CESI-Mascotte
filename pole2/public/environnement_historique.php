<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$debut = (string) ($_GET['debut'] ?? '');
$fin = (string) ($_GET['fin'] ?? '');
$releves = $app->environnement()->getHistorique($debut !== '' ? $debut : null, $fin !== '' ? $fin : null, 80);
$stats = $app->environnement()->getStatistiques($debut !== '' ? $debut : null, $fin !== '' ? $fin : null);
$jour = array_reverse($app->environnement()->getHistorique(
    (new DateTimeImmutable('today'))->format('Y-m-d\T00:00:00'),
    null,
    null
));
page_debut('Historique météo', 'MODE SIMULATION : valeurs météo fictives, aucune source réelle connectée.');
echo '<p>Relevés utilisés pour les statistiques : ' . (int) $stats['nombre_releves'] . '</p>';
echo '<table><tr><th>Mesure</th><th>Min</th><th>Max</th><th>Moyenne</th><th>Nombre</th></tr>';
foreach (['temperature_c' => 'Température (°C)', 'humidite_pourcent' => 'Humidité (%)', 'vent_kmh' => 'Vent (km/h)'] as $cle => $libelle) {
    $ligne = $stats[$cle];
    echo '<tr><td>' . h($libelle) . '</td><td>' . h($ligne['minimum'] === null ? '—' : (string) $ligne['minimum']) . '</td><td>'
        . h($ligne['maximum'] === null ? '—' : (string) $ligne['maximum']) . '</td><td>' . h($ligne['moyenne'] === null ? '—' : (string) $ligne['moyenne'])
        . '</td><td>' . (int) $ligne['nombre'] . '</td></tr>';
}
echo '</table>';
if (count($jour) >= 2) {
    $largeur = 640;
    $hauteur = 180;
    $temps = array_map(static fn (ReleveEnvironnement $r): ?float => $r->temperatureC, $jour);
    $temps = array_values(array_filter($temps, static fn (?float $v): bool => $v !== null));
    if ($temps !== []) {
        $min = min($temps) - 2;
        $max = max(max($temps), 38) + 2;
        $points = [];
        $n = count($jour);
        foreach ($jour as $index => $releve) {
            if ($releve->temperatureC === null) {
                continue;
            }
            $x = 20 + ($index / max(1, $n - 1)) * ($largeur - 40);
            $y = 20 + (1 - (($releve->temperatureC - $min) / ($max - $min))) * ($hauteur - 40);
            $points[] = round($x, 1) . ',' . round($y, 1);
        }
        $ySeuil = static function (float $valeur) use ($min, $max, $hauteur): float {
            return 20 + (1 - (($valeur - $min) / ($max - $min))) * ($hauteur - 40);
        };
        echo '<svg viewBox="0 0 ' . $largeur . ' ' . $hauteur . '" width="100%" height="200" role="img">';
        echo '<line x1="20" x2="' . ($largeur - 20) . '" y1="' . $ySeuil(32) . '" y2="' . $ySeuil(32) . '" stroke="#e67700"/>';
        echo '<line x1="20" x2="' . ($largeur - 20) . '" y1="' . $ySeuil(38) . '" y2="' . $ySeuil(38) . '" stroke="#c92a2a"/>';
        echo '<polyline fill="none" stroke="#243447" stroke-width="2" points="' . h(implode(' ', $points)) . '"/>';
        echo '</svg>';
        echo '<p>Courbe de température du jour. Traits orange et rouge : seuils d\'attention (32 °C) et critique (38 °C) proposés.</p>';
    }
}
echo '<table><tr><th>Horodatage</th><th>Température</th><th>Humidité</th><th>Vent</th><th>Source</th></tr>';
foreach ($releves as $releve) {
    echo '<tr><td>' . h($releve->horodatage) . '</td><td>' . h($releve->temperatureC === null ? '—' : (string) $releve->temperatureC) . '</td><td>'
        . h($releve->humiditePourcent === null ? '—' : (string) $releve->humiditePourcent) . '</td><td>'
        . h($releve->ventKmh === null ? '—' : (string) $releve->ventKmh) . '</td><td>' . badge($releve->source->libelle(), 'neutre') . '</td></tr>';
}
echo '</table>';
page_fin();
