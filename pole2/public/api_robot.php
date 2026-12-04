<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

try {
    $robot = $app->robots()->getRobot((string) ($_GET['id'] ?? ''));
    repondreJson([
        'robot' => $app->robots()->exporter($robot),
        'historique' => $app->robots()->historiqueStatuts($robot->id),
        'simulation' => true,
    ]);
} catch (InvalidArgumentException $e) {
    repondreJson(['erreur' => $e->getMessage()], 404);
} catch (Throwable $e) {
    repondreJson(['erreur' => $e->getMessage()], 500);
}
