<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$expeditionId = (string) ($_GET['expedition_id'] ?? '');
try {
    $expedition = $app->expeditions()->trouver($expeditionId);
} catch (Throwable $e) {
    page_debut('Sorties');
    echo '<p class="erreur">' . h($e->getMessage()) . '</p>';
    page_fin();
    exit;
}
page_debut('Sorties', 'Coordonnées fictives, aucun GPS réel.');
echo '<p><a class="bouton" href="' . h(url2('creer_sortie.php?expedition_id=' . urlencode($expeditionId))) . '">Planifier une sortie</a></p>';
echo '<div class="liste">';
foreach ($app->sorties()->parExpedition($expeditionId) as $sortie) {
    echo '<a class="ligne" href="' . h(url2('sortie.php?id=' . urlencode($sortie->id))) . '"><span class="ico">' . icone('boussole') . '</span><span>' . h($sortie->objectif)
        . '</span><span>' . h($sortie->statut->libelle()) . ' ›</span></a>';
}
echo '</div>';
echo '<p><a href="' . h(url2('historique.php?expedition_id=' . urlencode($expeditionId))) . '">Historique</a></p>';
page_fin();
