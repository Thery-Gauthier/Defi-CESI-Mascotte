<?php

declare(strict_types=1);

require dirname(__DIR__) . '/pole2/src/bootstrap.php';

function typeJson(mixed $valeur): string
{
    return match (true) {
        $valeur === null => 'null',
        is_bool($valeur) => 'bool',
        is_int($valeur) => 'int',
        is_float($valeur) => 'float',
        is_string($valeur) => 'string',
        is_array($valeur) && array_is_list($valeur) => 'list',
        is_array($valeur) => 'object',
        default => 'inconnu',
    };
}

/** @param array<string, mixed> $ligne @return array<string, string> */
function formeLigne(array $ligne): array
{
    $forme = [];
    foreach ($ligne as $cle => $valeur) {
        $forme[(string) $cle] = typeJson($valeur);
    }
    ksort($forme);

    return $forme;
}

function applicationDemo(): Conteneur
{
    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'namib-docs-' . getmypid();
    $app = new Conteneur(dirname(__DIR__), $tmp . '/p2', $tmp . '/p3');
    $app->demo()->reinitialiser('en_cours');

    return $app;
}

/** @return array<string, array<string, string>> */
function formesContrat(Conteneur $app): array
{
    $mission = $app->expeditions()->getMissionEnCours();
    $sortie = $mission ? $app->sorties()->sortieEnCours($mission->id) : null;
    if ($mission === null || $sortie === null) {
        throw new RuntimeException('Le scénario de démonstration ne fournit pas de mission en cours.');
    }
    $formes = [
        'Expedition' => formeLigne($mission->toArray()),
        'Sortie' => formeLigne($sortie->toArray()),
    ];
    $checklist = $app->checklist()->exporter($sortie->id);
    $formes['ChecklistSortie'] = formeLigne($checklist);
    if (($checklist['elements'][0] ?? null) !== null) {
        $formes['ElementChecklist'] = formeLigne($checklist['elements'][0]);
    }
    $ressources = $app->ressources()->exporterSortie($sortie->id);
    if (($ressources['ressources'][0] ?? null) !== null) {
        $formes['Ressource'] = formeLigne($ressources['ressources'][0]);
    }
    $equipements = $app->equipements()->exporterListe($sortie->id);
    if (($equipements['equipements'][0] ?? null) !== null) {
        $formes['Equipement'] = formeLigne($equipements['equipements'][0]);
    }
    $robots = $app->robots()->exporterListe($sortie->id);
    if (($robots['robots'][0] ?? null) !== null) {
        $formes['Robot'] = formeLigne($robots['robots'][0]);
    }
    $evenements = $app->evenements()->tous();
    if ($evenements !== []) {
        $formes['Evenement'] = formeLigne($evenements[0]);
    }
    $synthese = $app->environnement()->synthese();
    $formes['SyntheseEnvironnement'] = formeLigne($synthese);
    ksort($formes);

    return $formes;
}
