<?php

declare(strict_types=1);

require dirname(__DIR__) . '/pole2/src/bootstrap.php';

$scenario = $argv[1] ?? 'preparation';
$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'namib-' . getmypid();
$conteneur = new Conteneur(dirname(__DIR__), $tmp . '/p2', $tmp . '/p3');
$debut = microtime(true);
try {
    $anomalies = $conteneur->demo()->reinitialiser($scenario);
} catch (Throwable $e) {
    fwrite(STDERR, $e::class . ' : ' . $e->getMessage() . PHP_EOL);
    fwrite(STDERR, $e->getFile() . ':' . $e->getLine() . PHP_EOL);
    exit(1);
}
echo $scenario . ' en ' . round(microtime(true) - $debut, 2) . " s\n";
echo 'anomalies: ' . count($anomalies) . "\n";
foreach ($anomalies as $anomalie) {
    echo ' - ' . $anomalie . "\n";
}
$mission = $conteneur->expeditions()->getMissionEnCours();
echo 'mission: ' . ($mission->id ?? 'aucune') . ' ' . ($mission->statut->value ?? '') . "\n";
