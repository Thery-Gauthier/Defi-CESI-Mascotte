<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

try {
    repondreJson($app->environnement()->synthese());
} catch (Throwable $e) {
    repondreJson(['erreur' => $e->getMessage(), 'disponible' => false], 500);
}
