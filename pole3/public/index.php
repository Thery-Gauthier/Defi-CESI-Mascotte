<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        match ($_POST['action'] ?? '') {
            'tic' => $app->physiologie()->tic(),
            'injecter' => $app->physiologie()->injecter((string) $_POST['mesure'], (float) $_POST['valeur']),
            'absence' => $app->physiologie()->simulerAbsence((string) $_POST['mesure']),
            'evaluer' => $app->regles()->evaluer(),
            default => throw new InvalidArgumentException('Action inconnue.'),
        };
        flash_definir('Action de simulation enregistrée.');
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url3('index.php'));
}

$niveau = $app->alertes()->niveauGlobal();
page_debut('Santé', 'Mesures suivies par les capteurs.');
echo '<a class="bande-secu ' . h(classeNiveau((string) $niveau['code'])) . '" href="' . h(url3('alertes.php')) . '"><span class="ico">' . icone('alerte') . '</span><span><b>Niveau ' . h($niveau['libelle']) . '</b><small>' . (int) $niveau['actives'] . ' alerte(s)</small></span><span>›</span></a>';
echo '<div class="mesures sante">';
$iconesSante = ['rythme_cardiaque' => 'coeur', 'temperature_corporelle' => 'thermo', 'activite' => 'pas', 'hydratation' => 'eau'];
foreach ($app->physiologie()->cartes() as $carte) {
    $valeur = $carte['valeur'] === null ? '—' : (string) $carte['valeur'];
    echo '<a class="mesure" href="' . h(url3('physiologie.php')) . '"><span class="ico ' . h(classeNiveau((string) $carte['etat'])) . '">' . icone($iconesSante[$carte['mesure']] ?? 'coeur') . '</span>';
    echo '<b>' . h($valeur) . '</b><span>' . h((string) $carte['libelle']) . '</span><small>' . h((string) $carte['unite'] . ' · ' . $carte['etat']) . '</small></a>';
}
echo '</div>';
echo '<p><a href="' . h(url3('physiologie.php')) . '">Historique et seuils</a></p>';
page_fin();
