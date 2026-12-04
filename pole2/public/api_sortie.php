<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

try {
    $id = (string) ($_GET['id'] ?? '');
    $sortie = $id !== '' ? $app->sorties()->trouver($id) : $app->sorties()->sortieEnCours();
    if ($sortie === null) {
        repondreJson(['erreur' => 'Aucune sortie en cours.'], 404);
    }
    repondreJson($sortie->toArray());
} catch (InvalidArgumentException $e) {
    repondreJson(['erreur' => $e->getMessage()], 404);
} catch (Throwable $e) {
    repondreJson(['erreur' => $e->getMessage()], 500);
}
