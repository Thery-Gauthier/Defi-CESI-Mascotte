<?php

declare(strict_types=1);

require __DIR__ . '/forme_contrat.php';

$chemin = dirname(__DIR__) . '/pole2/docs/contrat_reference.json';
if (!is_file($chemin)) {
    fwrite(STDERR, "Référence absente. Lancez : php bin/generer_docs.php --figer-contrat\n");
    exit(1);
}
$reference = json_decode((string) file_get_contents($chemin), true);
if (!is_array($reference)) {
    fwrite(STDERR, "Référence illisible.\n");
    exit(1);
}
$formes = formesContrat(applicationDemo());
$cassants = [];
$ajouts = [];
foreach ($reference['structures'] as $nom => $attendue) {
    $observee = $formes[$nom] ?? null;
    if ($observee === null) {
        $cassants[] = "$nom : structure absente";
        continue;
    }
    foreach ($attendue as $champ => $type) {
        if (!array_key_exists($champ, $observee)) {
            $cassants[] = "$nom.$champ supprimé";
        } elseif ($observee[$champ] !== $type && !($type === 'int' && $observee[$champ] === 'float') && !($type === 'float' && $observee[$champ] === 'int')) {
            $cassants[] = "$nom.$champ type $type devenu " . $observee[$champ];
        }
    }
    foreach ($observee as $champ => $type) {
        if (!array_key_exists($champ, $attendue)) {
            $ajouts[] = "$nom.$champ ajouté ($type)";
        }
    }
}
foreach ($ajouts as $ajout) {
    echo "AJOUT  $ajout\n";
}
if ($cassants !== []) {
    foreach ($cassants as $ecart) {
        echo "CASSANT  $ecart\n";
    }
    exit(1);
}
echo "OK\n";
exit(0);
