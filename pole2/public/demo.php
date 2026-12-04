<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_POST['confirmer'])) {
            throw new InvalidArgumentException('Cochez la confirmation : la réinitialisation remplace les données actuelles.');
        }
        $scenario = champPost('scenario');
        $anomalies = $app->demo()->reinitialiser($scenario);
        flash_definir('Scénario « ' . $scenario . ' » chargé. Anomalies : ' . count($anomalies) . '.');
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url2('demo.php'));
}
page_debut('Scénarios de démonstration');
$scenarios = [
    'preparation' => 'Expédition en préparation, sortie planifiée, checklist incomplète, un équipement à vérifier, robots en veille, météo normale. Montre le blocage au départ.',
    'en_cours' => 'Mission en cours, checklist figée, batterie CH2019 basse, équipement en maintenance, vent en attention, événements traités et non traités.',
    'historique' => 'Une mission terminée et une mission interrompue, avec checklists figées et résumés.',
];
echo '<ol>';
echo '<li>Choisir un scénario et réinitialiser.</li>';
echo '<li>Ouvrir la mission puis la sortie.</li>';
echo '<li>Sur « préparation », constater le départ refusé, cocher les obligatoires, passer la mission à « prête », démarrer.</li>';
echo '<li>Sur « en cours », ouvrir les ressources, la radio, les robots et la météo.</li>';
echo '<li>Simuler un serpent avec CH2019, puis le retour au camp du QrX16.</li>';
echo '<li>Ouvrir Santé, Alertes et le QG pour voir la transmission simulée.</li>';
echo '<li>Couper la liaison, produire une alerte, puis rétablir et synchroniser.</li>';
echo '<li>Poser une question à ORION.</li>';
echo '</ol>';
foreach ($scenarios as $code => $texte) {
    echo '<form method="post"><h2>' . h($code) . '</h2><p>' . h($texte) . '</p>';
    echo '<input type="hidden" name="scenario" value="' . h($code) . '">';
    echo '<label><input type="checkbox" name="confirmer" required> Je confirme le remplacement des données</label> ';
    echo '<button type="submit">Réinitialiser</button></form>';
}
page_fin();
