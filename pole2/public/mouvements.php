<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$id = (string) ($_GET['ressource_id'] ?? '');
try {
    $ressource = $app->ressources()->trouver($id);
} catch (Throwable $e) {
    page_debut('Mouvements');
    echo '<p class="erreur">' . h($e->getMessage()) . '</p>';
    page_fin();
    exit;
}
page_debut('Mouvements — ' . $ressource->nom, 'Mouvements enregistrés pendant la sortie.');
echo '<table><tr><th>Horodatage</th><th>Type</th><th>Quantité</th><th>Avant</th><th>Après</th><th>Note</th><th>Source</th></tr>';
foreach ($app->ressources()->getMouvements($id) as $mouvement) {
    echo '<tr><td>' . h($mouvement->horodatage) . '</td><td>' . h($mouvement->typeMouvement) . '</td><td>' . h(nombreFr($mouvement->quantite))
        . '</td><td>' . h(nombreFr($mouvement->quantiteAvant)) . '</td><td>' . h(nombreFr($mouvement->quantiteApres)) . '</td><td>'
        . h((string) $mouvement->note) . '</td><td>' . badge($mouvement->sourceDonnee, 'neutre') . '</td></tr>';
}
echo '</table>';
page_fin();
