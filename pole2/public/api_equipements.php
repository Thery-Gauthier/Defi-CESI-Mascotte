<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

try {
    $sortieId = (string) ($_GET['sortie_id'] ?? '');
    if ($sortieId !== '') {
        $app->sorties()->trouver($sortieId);
    }
    repondreJson($app->equipements()->exporterListe(
        $sortieId !== '' ? $sortieId : null,
        (string) ($_GET['categorie'] ?? '') ?: null,
        (string) ($_GET['etat'] ?? '') ?: null
    ));
} catch (InvalidArgumentException $e) {
    repondreJson(['erreur' => $e->getMessage()], 404);
} catch (Throwable $e) {
    repondreJson(['erreur' => $e->getMessage()], 500);
}
