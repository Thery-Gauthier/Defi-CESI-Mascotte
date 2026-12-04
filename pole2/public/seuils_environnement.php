<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $app->environnement()->modifierSeuils($_POST, champPost('auteur'));
        flash_definir('Seuils enregistrés.');
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url2('seuils_environnement.php'));
}
$seuils = $app->environnement()->seuils();
page_debut('Seuils environnementaux', 'MODE SIMULATION : valeurs météo fictives, aucune source réelle connectée.');
echo '<p>Seuils par défaut proposés, à valider avec les pôles 1 et 3. Dernière modification : '
    . h((string) ($seuils['modifie_par'] ?? '')) . ' ' . h((string) ($seuils['modifie_le'] ?? '')) . '</p>';
echo '<form method="post"><p><label>Modifié par<input name="auteur" required></label></p>';
foreach (['temperature_c' => 'Température (°C)', 'humidite_pourcent' => 'Humidité (%)', 'vent_kmh' => 'Vent (km/h)'] as $mesure => $libelle) {
    echo '<h2>' . h($libelle) . '</h2>';
    foreach (['bas_attention', 'bas_critique', 'haut_attention', 'haut_critique'] as $cle) {
        $valeur = $seuils[$mesure][$cle] ?? '';
        echo '<label>' . h($cle) . '<input name="' . h($mesure . '__' . $cle) . '" value="' . h($valeur === null ? '' : (string) $valeur) . '"></label> ';
    }
}
echo '<p><button>Enregistrer</button></p></form>';
page_fin();
