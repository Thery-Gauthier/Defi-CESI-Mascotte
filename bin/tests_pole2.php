<?php

declare(strict_types=1);

require dirname(__DIR__) . '/pole2/src/bootstrap.php';

$echecs = 0;
$ok = 0;

function verifier(bool $condition, string $message): void
{
    global $echecs, $ok;
    if ($condition) {
        $ok++;
        echo "OK  $message\n";

        return;
    }
    $echecs++;
    echo "ECHEC  $message\n";
}

$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'namib-tests-' . getmypid();
$app = new Conteneur(dirname(__DIR__), $tmp . '/p2', $tmp . '/p3');

$anomalies = $app->demo()->reinitialiser('preparation');
verifier($anomalies === [], 'préparation cohérente');
$sortie = $app->sorties()->parExpedition('EXP-001')[0];
$decision = $app->sorties()->peutDemarrer($sortie->id);
verifier($decision['autorise'] === false, 'départ bloqué en préparation');
$app->expeditions()->changerStatut('EXP-001', 'prete');
$decision = $app->sorties()->peutDemarrer($sortie->id);
verifier($decision['autorise'] === false, 'départ encore bloqué par la checklist');
$noms = array_map(static fn (array $b): string => (string) ($b['nom'] ?? ''), $decision['evaluation']['bloquants']);
verifier(in_array('Radio testée', $noms, true), 'la radio manquante est listée');
foreach ($app->checklist()->getObligatoiresManquants($sortie->id) as $manquant) {
    $app->checklist()->cocher($sortie->id, $manquant['id']);
}
$decision = $app->sorties()->peutDemarrer($sortie->id);
verifier($decision['autorise'] === true, 'départ autorisé quand les bloquants sont levés');
$app->sorties()->demarrerSortie($sortie->id);
verifier($app->checklist()->getChecklist($sortie->id)->gelee === true, 'checklist figée au départ');
$gele = false;
try {
    $element = $app->checklist()->getChecklist($sortie->id)->elements[0];
    $app->checklist()->decocher($sortie->id, $element->id);
} catch (InvalidArgumentException) {
    $gele = true;
}
verifier($gele, 'checklist figée non modifiable');

$app->demo()->reinitialiser('en_cours');
$courante = null;
foreach ($app->sorties()->parExpedition('EXP-003') as $candidate) {
    if ($candidate->statut === StatutSortie::EN_COURS) {
        $courante = $candidate;
    }
}
verifier($courante !== null, 'sortie en cours présente');
$eau = $app->ressources()->trouverParNom($courante->id, 'Eau potable');
$avant = count(array_filter($app->evenements()->tous(), static fn (array $e): bool => ($e['ressource_id'] ?? '') === $eau->id));
$app->ressources()->enregistrerConsommation($eau->id, 5.1, 'test seuil bas');
$eau = $app->ressources()->trouver($eau->id);
verifier($eau->niveauAlerte === 'bas', 'eau au niveau bas');
$app->ressources()->enregistrerConsommation($eau->id, 1.5, 'test seuil critique');
$eau = $app->ressources()->trouver($eau->id);
verifier($eau->niveauAlerte === 'critique', 'eau au niveau critique');
$typesEau = array_map(
    static fn (array $e): string => (string) $e['type'],
    array_filter($app->evenements()->tous(), static fn (array $e): bool => ($e['ressource_id'] ?? '') === $eau->id)
);
verifier(in_array('ressource_basse', $typesEau, true) && in_array('ressource_critique', $typesEau, true), 'un événement par palier d\'eau');
$app->ressources()->enregistrerApport($eau->id, 9, 'test retour');
$eau = $app->ressources()->trouver($eau->id);
verifier($eau->niveauAlerte === 'normal', 'eau revenue au niveau normal');
$typesEau = array_map(
    static fn (array $e): string => (string) $e['type'],
    array_filter($app->evenements()->tous(), static fn (array $e): bool => ($e['ressource_id'] ?? '') === $eau->id)
);
verifier(count(array_filter($typesEau, static fn (string $t): bool => $t === 'ressource_basse')) === 1, 'pas de doublon ressource_basse');
verifier(in_array('ressource_retour_normal', $typesEau, true), 'retour à la normale émis');
$nourriture = $app->ressources()->trouverParNom($courante->id, 'Rations');
verifier($app->ressources()->calculerAutonomie($nourriture->id)['calculable'] === false, 'rations non calculables');

$radio = $app->equipements()->trouverParNom($courante->id, 'Radio VHF');
$app->equipements()->signalerDefaillance($radio->id, 'Panne simulée de test.');
$pannes = array_filter($app->evenements()->tous(), static fn (array $e): bool => ($e['type'] ?? '') === 'equipement_en_panne' && ($e['equipement_id'] ?? '') === $radio->id);
verifier(count($pannes) === 1, 'un événement de panne radio');
verifier($app->equipements()->getEquipement($radio->id)->etat === EtatEquipement::EN_PANNE, 'radio en panne');
$app->equipements()->changerEtat($radio->id, 'operationnel', 'Réparation de test.');
verifier($app->equipements()->getEquipement($radio->id)->etat === EtatEquipement::OPERATIONNEL, 'radio réparée');

$ch = $app->robots()->getCH2019($courante->id);
$avantDanger = count(array_filter($app->evenements()->tous(), static fn (array $e): bool => ($e['type'] ?? '') === 'danger_environnemental_detecte'));
$app->robots()->simulerDetectionDanger($ch->id, 'serpent', 'attention');
$apresDanger = count(array_filter($app->evenements()->tous(), static fn (array $e): bool => ($e['type'] ?? '') === 'danger_environnemental_detecte'));
verifier($apresDanger === $avantDanger + 1, 'une détection de démonstration');
$qrx = $app->robots()->getQrX16($courante->id);
$app->robots()->demanderRetourCampSimule($qrx->id);
$garde = 0;
while ($app->robots()->getQrX16($courante->id)->statut !== StatutRobot::AU_CAMP && $garde < 12) {
    $app->robots()->avancerSimulation($qrx->id);
    $garde++;
}
verifier($app->robots()->getQrX16($courante->id)->statut === StatutRobot::AU_CAMP, 'QrX16 arrivé au camp en simulation');
$app->robots()->simulerPerteCommunication($qrx->id);
$fiche = $app->robots()->exporter($app->robots()->getQrX16($courante->id));
verifier(($fiche['position']['fiable'] ?? true) === false, 'dernière position connue non fiable');
$refuse = false;
try {
    $app->robots()->demanderRetourCampSimule($qrx->id);
} catch (InvalidArgumentException) {
    $refuse = true;
}
verifier($refuse, 'retour refusé si communication perdue');
$app->robots()->simulerRetourCommunication($qrx->id);
$app->robots()->simulerBatterieFaible($qrx->id, 5);
verifier($app->ressources()->trouverParNom($courante->id, 'Batterie QrX16')->niveauAlerte === 'critique', 'batterie QrX16 critique');
$app->robots()->simulerPanne($qrx->id, 'Panne de test.');
$app->robots()->reinitialiserSimulation($courante->id);
verifier($app->robots()->getQrX16($courante->id)->statut === StatutRobot::ACTIF, 'simulation robot réinitialisée');

$avantVent = count(array_filter($app->evenements()->tous(), static fn (array $e): bool => ($e['type'] ?? '') === 'environnement_vent_fort'));
$app->environnement()->simulerEpisode('vent');
$apresVent = count(array_filter($app->evenements()->tous(), static fn (array $e): bool => ($e['type'] ?? '') === 'environnement_vent_fort'));
verifier($apresVent === $avantVent + 1, 'épisode de vent émis une fois');
$dernier = $app->environnement()->getDernierReleve();
$app->environnement()->simulerReseauIndisponible(true);
$resultat = $app->environnement()->actualiser();
verifier($resultat['ok'] === false, 'réseau indisponible signalé');
verifier($app->environnement()->getDernierReleve()?->id === $dernier?->id, 'dernière valeur conservée');
$app->environnement()->simulerReseauIndisponible(false);
$app->environnement()->enregistrerManuellement(22, 40, 10, 'relevé manuel de test');
verifier($app->environnement()->getDernierReleve()?->source === SourceEnv::SAISIE_MANUELLE, 'saisie manuelle enregistrée');

$chemin = $app->stockage2()->chemin('expeditions.json');
file_put_contents($chemin, '{');
$corrompu = false;
try {
    $app->stockage2()->lireEnregistrements('expeditions.json');
} catch (RuntimeException $e) {
    $corrompu = str_contains($e->getMessage(), 'illisible');
}
verifier($corrompu, 'JSON illisible signalé sans plantage silencieux');
$baks = glob($chemin . '.*.bak') ?: [];
verifier($baks !== [], 'copie .bak créée');

echo "\n$ok réussites, $echecs échecs\n";
exit($echecs > 0 ? 1 : 0);
