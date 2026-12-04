<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$mission = $app->expeditions()->getMissionEnCours();
$sortie = $mission ? $app->sorties()->sortieEnCours($mission->id) : null;
$sortieQuery = $sortie ? '?sortie_id=' . urlencode($sortie->id) : '';
$lienSortie = $sortie ? url2('sortie.php?id=' . urlencode($sortie->id)) : url2('index.php');
page_debut('Plus');
$groupes = [
    'Expédition' => [
        [url2('index.php'), 'Missions', 'Créer et suivre les missions', 'sac'],
        [$lienSortie, $sortie ? 'Sortie en cours' : 'Sorties', 'Pilotage de l\'activité actuelle', 'boussole'],
        [$sortie ? url2('checklist.php?sortie_id=' . urlencode($sortie->id)) : url2('index.php'), 'Checklist', 'Contrôles avant et pendant la sortie', 'sac'],
        [$sortie ? url2('ressources.php?sortie_id=' . urlencode($sortie->id)) : url2('index.php'), 'Ressources', 'Eau, nourriture, énergie', 'eau'],
        [url2('equipements.php' . $sortieQuery), 'Équipements', 'État du matériel', 'energie'],
        [$sortie ? url2('robots.php?sortie_id=' . urlencode($sortie->id)) : url2('index.php'), 'Robots', 'QrX16 et CH2019', 'robot'],
        [url2('environnement.php'), 'Météo', 'Conditions autour de l\'explorateur', 'vent'],
    ],
    'Suivi et sécurité' => [
        [url3('index.php'), 'Santé', 'Mesures de surveillance', 'coeur'],
        [url3('teleassistance.php'), 'Téléassistance', 'Présence et demande d\'aide', 'radio'],
        [url3('qg.php'), 'Centre de contrôle', 'Ce qui a été transmis', 'carte'],
        [url3('alertes.php'), 'Historique des alertes', 'Toutes les alertes et leur statut', 'alerte'],
    ],
    'Assistance' => [
        [url3('synchronisation.php'), 'Hors connexion', 'Ce qui reste local', 'radio'],
    ],
    'Système et informations' => [
        [url2('admin_donnees.php'), 'Données', 'Sources, sauvegarde et intégrité', 'sac'],
        [url2('documentation.php'), 'Documentation', 'Modules et limites du système', 'recherche'],
    ],
];
foreach ($groupes as $titre => $liens) {
    echo '<p class="rubrique">' . h($titre) . '</p><div class="liste">';
    foreach ($liens as [$href, $libelle, $detail, $icone]) {
        echo '<a class="ligne" href="' . h($href) . '"><span class="ico">' . icone($icone) . '</span><span>' . h($libelle) . '<br><small>' . h($detail) . '</small></span><span>›</span></a>';
    }
    echo '</div>';
}
page_fin();
