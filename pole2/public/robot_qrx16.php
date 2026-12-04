<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$sortieId = (string) ($_GET['sortie_id'] ?? '');
try {
    $robot = $app->robots()->getQrX16($sortieId);
} catch (Throwable $e) {
    page_debut('QrX16');
    echo '<p class="erreur">' . h($e->getMessage()) . '</p>';
    page_fin();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = champPost('action');
        $message = 'Action simulée effectuée. Aucun robot réel n\'est contrôlé.';
        if ($action === 'retour') {
            $message = $app->robots()->demanderRetourCampSimule($robot->id);
        } elseif ($action === 'avancer') {
            $message = $app->robots()->avancerSimulation($robot->id);
        } elseif ($action === 'panne') {
            $app->robots()->simulerPanne($robot->id, champPost('description'));
            $message = 'Panne simulée. Aucun robot réel n\'est en panne.';
        } elseif ($action === 'batterie') {
            $app->robots()->simulerBatterieFaible($robot->id, flottantPostOptionnel('niveau'));
            $message = 'Batterie simulée abaissée via la ressource liée.';
        } elseif ($action === 'perte') {
            $app->robots()->simulerPerteCommunication($robot->id);
            $message = 'Communication simulée perdue.';
        } elseif ($action === 'com') {
            $app->robots()->simulerRetourCommunication($robot->id);
            $message = 'Communication simulée rétablie.';
        } elseif ($action === 'reparer') {
            $app->robots()->reparerRobotSimule($robot->id, champPost('note'));
            $message = 'Réparation simulée enregistrée.';
        } elseif ($action === 'reset') {
            $app->robots()->reinitialiserSimulation($sortieId);
            $message = 'Simulation réinitialisée.';
        } elseif ($action === 'position') {
            $app->robots()->mettreAJourPositionSimulee($robot->id, flottantPost('latitude'), flottantPost('longitude'));
            $message = 'Position simulée mise à jour.';
        }
        flash_definir($message);
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url2('robot_qrx16.php?sortie_id=' . urlencode($sortieId)));
}
$fiche = $app->robots()->exporter($app->robots()->getQrX16($sortieId));
page_debut('QrX16', 'Robot en service. Il se déplace seul.');
echo '<p>' . badge((string) $fiche['statut'], classeNiveau((string) $fiche['statut'])) . ' ';
echo badge((string) $fiche['disponibilite'], classeNiveau((string) $fiche['disponibilite'])) . '</p>';
if ($fiche['raisons_disponibilite'] !== []) {
    echo '<ul>';
    foreach ($fiche['raisons_disponibilite'] as $raison) {
        echo '<li>' . h((string) $raison) . '</li>';
    }
    echo '</ul>';
}
echo '<p>Batterie (ressource liée) : ' . h($fiche['niveau_batterie_pourcent'] === null ? 'indisponible' : nombreFr((float) $fiche['niveau_batterie_pourcent']) . ' %')
    . ' ' . badge((string) ($fiche['niveau_alerte_batterie'] ?? 'indisponible'), classeNiveau((string) ($fiche['niveau_alerte_batterie'] ?? 'neutre'))) . '</p>';
echo '<p>Mission : ' . h((string) ($fiche['mission_en_cours'] ?? 'aucune')) . '</p>';
echo '<p>Distance au camp : ' . h($fiche['distance_au_camp_metres'] === null ? 'indisponible' : (string) $fiche['distance_au_camp_metres'] . ' m') . '</p>';
$position = $fiche['position'];
if (is_array($position)) {
    echo '<p>Position : ' . h((string) $position['latitude']) . ', ' . h((string) $position['longitude']);
    if (!empty($position['mention'])) {
        echo ' — ' . h((string) $position['mention']);
    }
    echo '</p>';
} else {
    echo '<p>Position indisponible.</p>';
}
echo '<h2>Historique des statuts</h2><table><tr><th>Date</th><th>Type</th><th>Ancien</th><th>Nouveau</th></tr>';
foreach ($app->robots()->historiqueStatuts($fiche['id']) as $ligne) {
    echo '<tr><td>' . h((string) $ligne['horodatage']) . '</td><td>' . h((string) $ligne['type']) . '</td><td>' . h((string) ($ligne['ancien'] ?? '')) . '</td><td>' . h((string) ($ligne['nouveau'] ?? '')) . '</td></tr>';
}
echo '</table>';
page_fin();
