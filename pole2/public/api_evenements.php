<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $corps = lireCorpsJson();
        $id = (string) ($corps['id'] ?? ($_POST['id'] ?? ''));
        $app->evenements()->marquerCommeTraite($id);
        repondreJson(['traite' => $id]);
    }
    $nonTraites = (string) ($_GET['non_traites'] ?? '');
    $liste = $nonTraites === '1' ? $app->evenements()->getEvenementsNonTraites() : $app->evenements()->tous();
    repondreJson(['evenements' => $liste, 'simulation' => true]);
} catch (InvalidArgumentException $e) {
    repondreJson(['erreur' => $e->getMessage()], 404);
} catch (Throwable $e) {
    repondreJson(['erreur' => $e->getMessage()], 500);
}
