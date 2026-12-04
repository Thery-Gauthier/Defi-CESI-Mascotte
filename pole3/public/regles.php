<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $app->regles()->evaluer();
        flash_definir('Règles évaluées.');
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url3('regles.php'));
}

page_debut('Règles');
echo '<form method="post"><button type="submit">Évaluer maintenant</button></form>';
echo '<table><thead><tr><th>Id</th><th>Nom</th><th>Condition</th><th>Type</th><th>Gravité</th><th>Retour</th></tr></thead><tbody>';
foreach ($app->regles()->registre() as $regle) {
    echo '<tr><td>' . h($regle['id']) . '</td><td>' . h($regle['nom']) . '</td><td>' . h($regle['condition']) . '</td><td>' . h($regle['type']) . '</td><td>' . h($regle['gravite']) . '</td><td>' . h($regle['retour']) . '</td></tr>';
}
echo '</tbody></table>';
$evaluations = is_file($app->stockage3()->chemin('evaluations.json')) ? $app->stockage3()->lireObjet('evaluations.json') : null;
if (is_array($evaluations)) {
    echo '<h2>Dernière évaluation</h2><ul>';
    foreach ($evaluations['explications'] ?? [] as $ligne) {
        echo '<li>' . h($ligne['regle_id']) . ' · ' . h($ligne['pourquoi']) . '</li>';
    }
    echo '</ul>';
}
page_fin();
