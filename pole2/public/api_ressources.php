<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

try {
    $sortieId = (string) ($_GET['sortie_id'] ?? '');
    $app->sorties()->trouver($sortieId);
    repondreJson($app->ressources()->exporterSortie($sortieId));
} catch (InvalidArgumentException $e) {
    repondreJson(['erreur' => $e->getMessage()], 404);
} catch (Throwable $e) {
    repondreJson(['erreur' => $e->getMessage()], 500);
}
