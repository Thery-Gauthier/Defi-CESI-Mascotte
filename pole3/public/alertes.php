<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="alertes-simulation.csv"');
    echo "SIMULATION\n";
    echo "id;titre;gravite;type;source;statut;horodatage;etat_transmission\n";
    foreach ($app->alertes()->lister() as $alerte) {
        echo implode(';', [
            $alerte['id'],
            str_replace(';', ',', (string) $alerte['titre']),
            $alerte['gravite'],
            $alerte['type'],
            $alerte['source'],
            $alerte['statut'],
            $alerte['horodatage_survenue'],
            $alerte['etat_transmission'],
        ]) . "\n";
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'statut') {
            $app->alertes()->changerStatut((string) $_POST['id'], (string) $_POST['vers'], 'explorateur', 'interface', (string) ($_POST['note'] ?? ''));
        } elseif ($action === 'note') {
            $app->alertes()->ajouterNote((string) $_POST['id'], (string) $_POST['texte'], 'explorateur', 'interface');
        } elseif ($action === 'importer') {
            $app->pont()->importer();
        } else {
            throw new InvalidArgumentException('Action inconnue.');
        }
        flash_definir('Alerte mise à jour.');
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url3('alertes.php'));
}

$gravite = (string) ($_GET['gravite'] ?? '');
$type = (string) ($_GET['type'] ?? '');
$statut = (string) ($_GET['statut'] ?? '');
$source = (string) ($_GET['source'] ?? '');
page_debut('Alertes');
$toutes = $app->alertes()->lister();
$compte = ['critique' => 0, 'importante' => 0, 'informative' => 0, 'ouverte' => 0];
foreach ($toutes as $alerte) {
    $compte[$alerte['gravite'] === 'critique' ? 'critique' : ($alerte['gravite'] === 'elevee' ? 'importante' : 'informative')]++;
    if ($alerte['statut'] === 'nouvelle') {
        $compte['ouverte']++;
    }
}
echo '<div class="faits">';
echo '<div><b>' . $compte['critique'] . '</b><span>Critiques</span></div>';
echo '<div><b>' . $compte['importante'] . '</b><span>Importantes</span></div>';
echo '<div><b>' . $compte['informative'] . '</b><span>Informatives</span></div>';
echo '</div>';
echo '<p class="mention">' . $compte['ouverte'] . ' non prise(s) en compte. Une alerte critique ne se supprime pas : elle se prend en compte puis se résout.</p>';
echo '<div class="pastilles">';
echo '<a href="' . h(url3('alertes.php')) . '">Toutes</a>';
foreach (ReferentielPole3::TYPES as $categorie) {
    echo '<a href="' . h(url3('alertes.php?type=' . urlencode($categorie))) . '">' . h($categorie) . '</a>';
}
echo '</div>';
echo '<div class="liste">';
$alertes = $app->alertes()->lister($gravite, $type, $statut, $source);
if ($alertes === []) {
    echo '<p class="fiche">Aucune alerte pour ce filtre.</p>';
}
foreach ($alertes as $alerte) {
    echo '<a class="fiche" href="' . h(url3('alerte.php?id=' . urlencode($alerte['id']))) . '">';
    echo '<span class="ico ' . h(classeNiveau((string) $alerte['gravite'])) . '">' . icone('alerte') . '</span>';
    echo '<strong>' . h(texteAutonome((string) $alerte['titre'])) . '</strong>';
    echo badge(ReferentielPole3::libelleGravite($alerte['gravite']), classeNiveau($alerte['gravite'])) . ' ';
    echo badge(ReferentielPole3::libelleStatut($alerte['statut']), classeNiveau($alerte['statut']));
    echo '<span class="meta">' . h((string) $alerte['type']) . ' · ' . h((string) $alerte['source']) . ' · ' . h(dateLisible((string) $alerte['horodatage_survenue'])) . '</span>';
    echo '<span class="meta">' . h(texteAutonome((string) $alerte['message'])) . '</span>';
    echo '</a>';
}
echo '</div>';
echo '<details class="pli"><summary>Filtrer et transmettre</summary>';
echo '<form method="get">';
echo '<label>Gravité <input name="gravite" value="' . h($gravite) . '"></label>';
echo '<label>Type <input name="type" value="' . h($type) . '"></label>';
echo '<label>Statut <input name="statut" value="' . h($statut) . '"></label>';
echo '<label>Source <input name="source" value="' . h($source) . '"></label>';
echo '<button type="submit">Filtrer</button></form>';
echo '<p><a href="' . h(url3('alertes.php?export=csv')) . '">Export CSV</a></p>';
echo '<form method="post"><input type="hidden" name="action" value="importer"><button type="submit">Importer les événements</button></form>';
echo '</details>';
page_fin();
