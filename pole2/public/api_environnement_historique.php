<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

try {
    $limite = (int) ($_GET['limite'] ?? 100);
    $releves = $app->environnement()->getHistorique(
        (string) ($_GET['debut'] ?? '') ?: null,
        (string) ($_GET['fin'] ?? '') ?: null,
        $limite > 0 ? $limite : 100
    );
    repondreJson([
        'releves' => array_map(static fn (ReleveEnvironnement $r): array => $r->toArray(), $releves),
        'simulation' => true,
    ]);
} catch (Throwable $e) {
    repondreJson(['erreur' => $e->getMessage()], 500);
}
