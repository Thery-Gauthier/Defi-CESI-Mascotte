<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$sortieId = (string) ($_GET['sortie_id'] ?? '');
try {
    $robot = $app->robots()->getCH2019($sortieId);
} catch (Throwable $e) {
    page_debut('CH2019');
    echo '<p class="erreur">' . h($e->getMessage()) . '</p>';
    page_fin();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = champPost('action');
        if ($action === 'danger') {
            $message = $app->robots()->simulerDetectionDanger($robot->id, champPost('danger'), champPost('gravite'));
        } elseif ($action === 'panne') {
            $app->robots()->simulerPanne($robot->id, champPost('description'));
            $message = 'Panne simulée. Aucun robot réel n\'est en panne.';
        } elseif ($action === 'batterie') {
            $app->robots()->simulerBatterieFaible($robot->id, flottantPostOptionnel('niveau'));
            $message = 'Batterie simulée abaissée via la ressource liée.';
        } elseif ($action === 'perte') {
            $app->robots()->simulerPerteCommunication($robot->id);
            $message = 'Perte de communication simulée.';
        } elseif ($action === 'com') {
            $app->robots()->simulerRetourCommunication($robot->id);
            $message = 'Communication simulée rétablie.';
        } elseif ($action === 'reparer') {
            $app->robots()->reparerRobotSimule($robot->id, champPost('note'));
            $message = 'Réparation simulée.';
        } else {
            $app->robots()->reinitialiserSimulation($sortieId);
            $message = 'Simulation réinitialisée.';
        }
        flash_definir($message);
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url2('robot_ch2019.php?sortie_id=' . urlencode($sortieId)));
}
$fiche = $app->robots()->exporter($app->robots()->getCH2019($sortieId));
page_debut('CH2019', 'Capteurs en service. Les mesures se mettent à jour seules.');
echo '<p>' . badge((string) $fiche['statut'], classeNiveau((string) $fiche['statut'])) . ' batterie '
    . h($fiche['niveau_batterie_pourcent'] === null ? 'indisponible' : nombreFr((float) $fiche['niveau_batterie_pourcent']) . ' %') . '</p>';
echo '<h2>Capteurs</h2><table><tr><th>Capteur</th><th>État</th><th>Dernière valeur</th><th>Unité</th></tr>';
foreach ($fiche['capteurs'] as $capteur) {
    $valeur = $capteur['derniere_valeur'];
    echo '<tr><td>' . h((string) $capteur['nom']) . '</td><td>' . h((string) $capteur['etat']) . '</td><td>'
        . h($valeur === null ? 'sans valeur numérique' : (string) $valeur) . '</td><td>' . h((string) ($capteur['unite'] ?? '')) . '</td></tr>';
}
echo '</table>';
echo '<h2>Observations</h2><table><tr><th>Date</th><th>Type</th><th>Gravité</th><th>Description</th></tr>';
foreach ($fiche['dernieres_observations'] as $observation) {
    echo '<tr><td>' . h((string) $observation['horodatage']) . '</td><td>' . h((string) $observation['type']) . '</td><td>'
        . badge((string) $observation['gravite'], classeNiveau((string) $observation['gravite'])) . '</td><td>' . h((string) $observation['description']) . '</td></tr>';
}
echo '</table>';
page_fin();
