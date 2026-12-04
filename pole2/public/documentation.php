<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$demande = basename((string) ($_GET['fichier'] ?? 'README.md'));
$chemin = dirname(__DIR__) . '/docs/' . $demande;
page_debut('Documentation');
echo '<ul>';
foreach (glob(dirname(__DIR__) . '/docs/*.md') ?: [] as $fichier) {
    $nom = basename($fichier);
    echo '<li><a href="' . h(url2('documentation.php?fichier=' . urlencode($nom))) . '">' . h($nom) . '</a></li>';
}
echo '</ul>';
if (!is_file($chemin)) {
    echo '<p>Document absent : ' . h($demande) . '</p>';
} else {
    echo '<pre>' . h((string) file_get_contents($chemin)) . '</pre>';
}
page_fin();
