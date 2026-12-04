<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$sortieId = (string) ($_GET['sortie_id'] ?? '');
try {
    $robots = $app->robots()->exporterListe($sortieId);
} catch (Throwable $e) {
    page_debut('Robots');
    echo '<p class="erreur">' . h($e->getMessage()) . '</p>';
    page_fin();
    exit;
}
page_debut('Robots', 'Les robots se déplacent et consomment leur batterie seuls.');
echo '<div class="mesures robots">';
foreach ($robots['robots'] as $robot) {
    $lien = $robot['type'] === 'qrx16' ? 'robot_qrx16.php' : 'robot_ch2019.php';
    $niveau = $robot['niveau_batterie_pourcent'];
    $alerte = (string) ($robot['niveau_alerte_batterie'] ?? 'normal');
    echo '<a class="mesure robot" href="' . h(url2($lien . '?sortie_id=' . urlencode($sortieId))) . '">';
    echo '<span class="ico ' . h(classeNiveau($alerte)) . '">' . icone('robot') . '</span>';
    echo '<b>' . h((string) $robot['nom']) . '</b>';
    echo '<span>' . h(libelleStatutRobot((string) $robot['statut'])) . '</span>';
    echo '<small>' . h((string) $robot['disponibilite']) . ' · ' . h((string) $robot['etat_communication']) . '</small>';
    if ($niveau !== null) {
        echo jauge((float) $niveau, 100, $alerte !== '' ? $alerte : 'normal');
    }
    echo '</a>';
}
echo '</div>';
page_fin();
