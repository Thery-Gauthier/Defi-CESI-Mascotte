<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$expeditionId = (string) ($_GET['expedition_id'] ?? '');
$lignes = $app->sorties()->getHistorique($expeditionId !== '' ? $expeditionId : null);
page_debut('Historique des sorties', 'SIMULATION : aucun GPS ni service de cartographie réel connecté. Les coordonnées sont fictives.');
echo '<table><tr><th>Sortie</th><th>Objectif</th><th>Statut</th><th>Durée réelle (h)</th><th>Préparation</th><th>Checklist</th></tr>';
foreach ($lignes as $ligne) {
    $prep = $ligne['preparation']['pourcentage_global'] ?? null;
    echo '<tr><td>' . h((string) $ligne['id']) . '</td><td>' . h((string) $ligne['objectif']) . '</td><td>' . h((string) $ligne['statut']) . '</td>';
    echo '<td>' . h($ligne['duree_reelle_heures'] === null ? 'inconnue' : (string) $ligne['duree_reelle_heures']) . '</td>';
    echo '<td>' . h($prep === null ? 'indisponible' : (string) $prep . ' %') . '</td>';
    echo '<td><a href="' . h(url2('checklist.php?sortie_id=' . urlencode((string) $ligne['id']))) . '">Checklist figée</a></td></tr>';
}
if ($lignes === []) {
    echo '<tr><td colspan="6">Aucune sortie terminée ou interrompue.</td></tr>';
}
echo '</table>';
page_fin();
