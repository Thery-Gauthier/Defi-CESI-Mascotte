<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (($_POST['action'] ?? '') === 'vieillir') {
            $app->physiologie()->vieillir((string) $_POST['mesure'], (int) $_POST['minutes']);
        }
        flash_definir('Mesure vieillie pour le test.');
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url3('physiologie.php'));
}

$mesure = (string) ($_GET['mesure'] ?? '');
page_debut('Physiologie', 'Mesures suivies par les capteurs.');
$config = $app->physiologie()->configuration();
echo '<p>' . h((string) $config['avertissement']) . '</p>';
echo '<table><thead><tr><th>Mesure</th><th>Attention</th><th>Critique</th><th>Récente</th><th>Ancienne</th><th>Règle</th></tr></thead><tbody>';
foreach ($config['mesures'] as $cle => $regle) {
    $attention = [];
    foreach (['bas_attention', 'haut_attention'] as $champ) {
        if ($regle[$champ] !== null) {
            $attention[] = $champ . ' ' . $regle[$champ];
        }
    }
    $critique = [];
    foreach (['bas_critique', 'haut_critique'] as $champ) {
        if ($regle[$champ] !== null) {
            $critique[] = $champ . ' ' . $regle[$champ];
        }
    }
    echo '<tr><td>' . h($regle['libelle']) . '</td><td>' . h(implode(' · ', $attention)) . '</td><td>' . h(implode(' · ', $critique)) . '</td>';
    echo '<td>' . h((string) $regle['recente_min']) . ' min</td><td>' . h((string) $regle['ancienne_min']) . ' min</td><td>' . h($regle['regle_id']) . '</td></tr>';
}
echo '</tbody></table>';
echo '<p>Fichier de seuils : pole3/data/config_physiologie.json. Les règles n\'y recopient pas les nombres.</p>';
echo '<form method="post"><input type="hidden" name="action" value="vieillir"><label>Mesure <input name="mesure" value="rythme_cardiaque"></label> ';
echo '<label>Minutes <input name="minutes" value="20" inputmode="numeric"></label> <button type="submit">Vieillir la dernière valeur</button></form>';
echo '<h2>Historique</h2><ul>';
foreach (array_slice($app->physiologie()->historique($mesure !== '' ? $mesure : null), 0, 30) as $point) {
    echo '<li>' . h($point['horodatage']) . ' · ' . h($point['mesure']) . ' · ' . h($point['valeur'] === null ? 'indisponible' : (string) $point['valeur']) . ' ' . h($point['unite']) . '</li>';
}
echo '</ul>';
page_fin();
