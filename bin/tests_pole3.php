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

$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'namib-p3-' . getmypid();
$app = new Conteneur(dirname(__DIR__), $tmp . '/p2', $tmp . '/p3');
$app->demo()->reinitialiser('en_cours');

$rejet = $app->alertes()->traiterEvenement(['type' => 'sante', 'description' => 'incomplet']);
verifier($rejet['decision'] === 'rejetee', 'événement incomplet rejeté');
verifier($app->alertes()->lister() !== null, 'le rejet ne vide pas le registre');

$app->physiologie()->injecter('rythme_cardiaque', 140);
$app->physiologie()->injecter('rythme_cardiaque', 141);
$fc = array_values(array_filter($app->alertes()->actives(), static fn (array $a): bool => ($a['regle_id'] ?? '') === 'R-SANTE-FC'));
verifier(count($fc) === 1, 'un second dépassement met à jour la même alerte');
verifier(($fc[0]['occurrences'] ?? 0) >= 2, 'le compteur d\'occurrences augmente');
verifier(str_contains((string) $fc[0]['message'], 'diagnostic') === false, 'le message de santé ne pose pas de diagnostic');

$id = $fc[0]['id'];
$app->alertes()->changerStatut($id, 'prise_en_compte', 'test', 'test');
$app->alertes()->changerStatut($id, 'resolue', 'test', 'test');
$app->alertes()->changerStatut($id, 'cloturee', 'test', 'test');
$interdit = false;
try {
    $app->alertes()->changerStatut($id, 'nouvelle', 'test', 'test');
} catch (InvalidArgumentException) {
    $interdit = true;
}
verifier($interdit, 'une alerte clôturée ne se rouvre pas');
$noteRefusee = false;
try {
    $app->alertes()->ajouterNote($id, 'trop tard', 'test', 'test');
} catch (InvalidArgumentException) {
    $noteRefusee = true;
}
verifier($noteRefusee, 'une note est refusée après clôture');

$app->physiologie()->initialiserNormal();
$app->physiologie()->vieillir('rythme_cardiaque', 8);
$avantSante = count(array_filter($app->alertes()->lister(), static fn (array $a): bool => $a['type'] === 'sante' && $a['regle_id'] === 'R-SANTE-FC' && $a['statut'] !== 'cloturee'));
$app->physiologie()->evaluer();
$apresAncienne = count(array_filter($app->alertes()->lister(), static fn (array $a): bool => $a['type'] === 'sante' && $a['regle_id'] === 'R-SANTE-FC' && $a['statut'] !== 'cloturee'));
verifier($apresAncienne === $avantSante, 'une mesure ancienne ne crée pas d\'alerte de seuil');
$app->physiologie()->vieillir('rythme_cardiaque', 30);
$app->physiologie()->evaluer();
$donnees = array_filter($app->alertes()->actives(), static fn (array $a): bool => ($a['regle_id'] ?? '') === 'R-DONNEE' && str_contains((string) $a['source'], 'rythme'));
verifier($donnees !== [], 'une mesure indisponible crée un événement distinct');

$app->demo()->reinitialiser('en_cours');
$resultat = $app->scenarios()->lancer('serpent');
verifier($resultat['reussi'] === true, 'scénario serpent');
verifier(($resultat['observe']['source'] ?? '') === 'CH2019', 'source CH2019');
verifier(($resultat['observe']['gravite'] ?? '') === 'critique', 'gravité critique même si l\'observation est plus basse');

$app->demo()->reinitialiser('en_cours');
$resultat = $app->scenarios()->lancer('ressources');
verifier($resultat['reussi'] === true, 'scénario eau basse puis critique');
verifier(count($resultat['observe']['alertes_regle']) === 1, 'les deux seuils mettent à jour une seule alerte');

$app->demo()->reinitialiser('en_cours');
$app->connexion()->definir('deconnecte');
$avantQg = count($app->synchronisation()->vueQg()['alertes']);
$creee = $app->alertes()->traiterEvenement([
    'type' => 'ressource',
    'source' => 'test-file',
    'date_heure' => maintenantUtc(),
    'description' => 'Ressource de test pendant la coupure.',
    'gravite' => 'moyenne',
    'regle_id' => 'R-P2-01',
    'simulation' => true,
]);
$alerte = $creee['alerte'];
verifier($alerte['etat_transmission'] === 'en_attente_envoi', 'coupure : en attente d\'envoi');
verifier(count($app->synchronisation()->vueQg()['alertes']) === $avantQg, 'le QG n\'affiche pas une alerte non confirmée');
$app->teleassistance()->laisserEcheancePasser();
$presence = array_values(array_filter($app->alertes()->actives(), static fn (array $a): bool => ($a['regle_id'] ?? '') === 'R-PRES'));
verifier($presence !== [] && $presence[0]['etat_transmission'] === 'en_attente_envoi', 'l\'absence de réponse reste locale pendant la coupure');
$app->teleassistance()->confirmer();
$app->connexion()->definir('connecte');
$sync = $app->synchronisation()->synchroniser();
verifier($sync['envoyes'] >= 1, 'la file part après le retour de liaison');
$relue = $app->alertes()->trouver($alerte['id']);
verifier($relue['etat_transmission'] === 'synchronise_simulation', 'synchronisé seulement après confirmation');
$recues = array_filter($app->synchronisation()->vueQg()['alertes'], static fn (array $a): bool => $a['id'] === $alerte['id']);
verifier(count($recues) === 1, 'le QG reçoit l\'alerte une seule fois');

$interditTexte = false;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/pole3/src')) as $fichier) {
    if (!$fichier->isFile()) {
        continue;
    }
    $texte = (string) file_get_contents($fichier->getPathname());
    foreach (['secours prévenus', 'appel de secours envoyé', 'intervention en cours', 'diagnostic médical établi'] as $formule) {
        if (str_contains($texte, $formule)) {
            $interditTexte = true;
        }
    }
}
verifier($interditTexte === false, 'formulations interdites absentes du module');

echo "\n$ok OK, $echecs échec(s)\n";
exit($echecs > 0 ? 1 : 0);
