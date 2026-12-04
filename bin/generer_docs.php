<?php

declare(strict_types=1);

require __DIR__ . '/forme_contrat.php';

$figer = in_array('--figer-contrat', $argv, true);
$docs = dirname(__DIR__) . '/pole2/docs';
if (!is_dir($docs)) {
    mkdir($docs, 0777, true);
}

$enums = '';
foreach (glob(dirname(__DIR__) . '/pole2/src/*.php') ?: [] as $fichier) {
    $classe = basename($fichier, '.php');
    if (!enum_exists($classe)) {
        continue;
    }
    $enums .= "\n## $classe\n\n| Valeur | Libellé |\n| --- | --- |\n";
    foreach ($classe::cases() as $cas) {
        $libelle = method_exists($cas, 'libelle') ? $cas->libelle() : $cas->name;
        $enums .= '| `' . $cas->value . '` | ' . $libelle . " |\n";
    }
}
file_put_contents($docs . '/ENUMS.md', "# Valeurs possibles\n\nDocument généré par bin/generer_docs.php.\n" . $enums);

$services = [
    'ExpeditionService', 'SortieService', 'ChecklistService', 'RessourceService', 'EquipementService',
    'RobotService', 'EnvironnementService', 'EvenementService', 'StorageManager', 'SauvegardeService',
    'IntegriteService', 'OrionService',
];
$fonctions = "# Fonctions publiques\n\nDocument généré par bin/generer_docs.php. Les erreurs métier lèvent InvalidArgumentException ou RuntimeException.\n";
foreach ($services as $service) {
    $fonctions .= "\n## $service\n\n| Méthode | Paramètres | Retour |\n| --- | --- | --- |\n";
    $reflection = new ReflectionClass($service);
    foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $methode) {
        if ($methode->isConstructor() || $methode->getDeclaringClass()->getName() !== $service) {
            continue;
        }
        $params = [];
        foreach ($methode->getParameters() as $parametre) {
            $params[] = ($parametre->getType() instanceof ReflectionNamedType ? $parametre->getType()->getName() . ' ' : '') . '$' . $parametre->getName();
        }
        $retour = $methode->getReturnType() instanceof ReflectionNamedType ? $methode->getReturnType()->getName() : 'mixed';
        $fonctions .= '| `' . $methode->getName() . '` | ' . implode(', ', $params) . ' | ' . $retour . " |\n";
    }
}
file_put_contents($docs . '/FONCTIONS.md', $fonctions);

$app = applicationDemo();
$formes = formesContrat($app);
$donnees = "# Structures observées\n\nLes champs ci-dessous sont lus sur le scénario fictif « en cours ». Un champ supplémentaire compatible ne change pas la version majeure.\n\n";
foreach ($formes as $nom => $champs) {
    $donnees .= "\n## $nom\n\n| Champ | Type observé |\n| --- | --- |\n";
    foreach ($champs as $champ => $type) {
        $donnees .= '| `' . $champ . '` | ' . $type . " |\n";
    }
}
$donnees .= "\nUnités utilisées dans les démonstrations : eau en L, nourriture en rations, énergie en Wh, batteries en %, températures en °C, vent en km/h, distances en mètres, durées en heures. Tout est simulé ou saisi.\n";
file_put_contents($docs . '/DONNEES.md', $donnees);

if ($figer) {
    $reference = [
        'version_contrat' => Contrat::VERSION,
        'schema_version' => Contrat::SCHEMA,
        'structures' => $formes,
    ];
    file_put_contents($docs . '/contrat_reference.json', json_encode($reference, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    echo "Contrat figé.\n";
}

echo "Documentation générée dans pole2/docs.\n";
