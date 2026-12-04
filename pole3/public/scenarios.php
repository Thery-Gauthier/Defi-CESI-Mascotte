<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (($_POST['action'] ?? '') === 'reset') {
            $app->demo()->reinitialiser('en_cours');
            flash_definir('Scénario de données « en cours » rechargé.');
        } else {
            $resultat = $app->scenarios()->lancer((string) $_POST['scenario']);
            $_SESSION['dernier_scenario'] = $resultat;
            flash_definir($resultat['reussi'] ? 'Scénario conforme à la fiche.' : 'Écarts : ' . implode(' ', $resultat['ecarts']));
        }
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url3('scenarios.php'));
}

page_debut('Scénarios d\'urgence');
echo '<p>Chaque scénario est simulé. Aucun secours réel n\'est contacté.</p>';
echo '<form method="post"><input type="hidden" name="action" value="reset"><button type="submit">Recharger les données « en cours »</button></form>';
foreach ($app->scenarios()->fiches() as $fiche) {
    echo '<article class="poste"><div class="entete"><span class="ico ' . h(classeNiveau((string) $fiche['gravite'])) . '">' . icone('alerte') . '</span><div><h2>' . h($fiche['nom']) . '</h2></div></div>';
    echo '<p>' . h($fiche['objectif']) . '</p>';
    echo '<p class="mention">Type ' . h($fiche['type']) . ' · gravité attendue ' . h($fiche['gravite']) . ' · simulation</p>';
    echo '<form method="post"><input type="hidden" name="scenario" value="' . h($fiche['id']) . '"><button type="submit">Lancer</button></form></article>';
}
if (isset($_SESSION['dernier_scenario']) && is_array($_SESSION['dernier_scenario'])) {
    echo '<h2>Dernier résultat</h2><pre>' . h(json_encode($_SESSION['dernier_scenario'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '') . '</pre>';
}
page_fin();
