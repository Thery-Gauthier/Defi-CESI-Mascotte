<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

try {
    $id = (string) ($_GET['id'] ?? '');
    $donnees = $app->expeditions()->exporterPourAutresPoles($id !== '' ? $id : null);
    if ($donnees === null) {
        repondreJson(['erreur' => 'Aucune mission connue.'], 404);
    }
    repondreJson($donnees);
} catch (InvalidArgumentException $e) {
    repondreJson(['erreur' => $e->getMessage()], 404);
} catch (Throwable $e) {
    repondreJson(['erreur' => $e->getMessage()], 500);
}
