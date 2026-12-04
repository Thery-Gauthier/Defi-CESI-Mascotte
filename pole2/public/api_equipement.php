<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

try {
    $equipement = $app->equipements()->getEquipement((string) ($_GET['id'] ?? ''));
    repondreJson([
        'equipement' => $app->equipements()->exporter($equipement),
        'historique' => array_map(static fn (SignalementEquipement $s): array => $s->toArray(), $app->equipements()->getHistorique($equipement->id)),
        'simulation' => true,
    ]);
} catch (InvalidArgumentException $e) {
    repondreJson(['erreur' => $e->getMessage()], 404);
} catch (Throwable $e) {
    repondreJson(['erreur' => $e->getMessage()], 500);
}
