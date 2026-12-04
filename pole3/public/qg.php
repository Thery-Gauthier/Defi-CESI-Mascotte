<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$qg = $app->synchronisation()->vueQg();
$gravite = (string) ($_GET['gravite'] ?? '');
$type = (string) ($_GET['type'] ?? '');
$source = (string) ($_GET['source'] ?? '');
page_debut('Centre de contrôle');
echo '<p class="mention">Seuls les messages dont l\'envoi est confirmé apparaissent ici.</p>';
$instantane = $qg['instantane'];
if (!is_array($instantane)) {
    echo '<p>Aucune image reçue.</p>';
} else {
    echo '<p>Image reçue le ' . h((string) ($instantane['horodatage'] ?? '')) . ' · liaison au moment de la réception : ' . h((string) ($instantane['connexion'] ?? '')) . '</p>';
    $position = $instantane['position'] ?? [];
    echo '<p>Dernière position reçue : ' . h((string) ($position['latitude'] ?? 'inconnue')) . ', ' . h((string) ($position['longitude'] ?? '')) . ' · ' . h((string) ($position['etat'] ?? '')) . ' · ' . h((string) ($position['horodatage'] ?? '')) . '</p>';
    echo '<p>Dernière confirmation reçue : ' . h((string) ($instantane['derniere_confirmation'] ?? '')) . '</p>';
}
$parGravite = ['faible' => 0, 'moyenne' => 0, 'elevee' => 0, 'critique' => 0];
foreach ($qg['alertes'] as $alerte) {
    if (in_array($alerte['statut'], ['nouvelle', 'prise_en_compte'], true)) {
        $parGravite[$alerte['gravite']] = ($parGravite[$alerte['gravite']] ?? 0) + 1;
    }
}
echo '<div class="mesures sante">';
foreach ($parGravite as $code => $nombre) {
    echo '<div class="mesure"><span class="ico ' . h(classeNiveau($code)) . '">' . icone('alerte') . '</span><b>' . (int) $nombre . '</b><span>' . h(ReferentielPole3::libelleGravite($code)) . '</span></div>';
}
echo '</div>';
echo '<p class="rubrique">Alertes reçues</p><div class="liste">';
if ($qg['alertes'] === []) {
    echo '<p class="fiche">Aucune alerte reçue.</p>';
}
foreach ($qg['alertes'] as $alerte) {
    echo '<div class="fiche"><strong>' . h(texteAutonome((string) $alerte['titre'])) . '</strong>';
    echo badge(ReferentielPole3::libelleGravite($alerte['gravite']), classeNiveau($alerte['gravite'])) . ' ';
    echo '<span class="meta">' . h(ReferentielPole3::libelleStatut($alerte['statut'])) . ' · ' . h($alerte['action_suggeree']) . '</span></div>';
}
echo '</div>';
echo '<details class="pli"><summary>Chronologie</summary>';
echo '<form method="get"><label>Gravité <input name="gravite" value="' . h($gravite) . '"></label><label>Type <input name="type" value="' . h($type) . '"></label><label>Source <input name="source" value="' . h($source) . '"></label><button type="submit">Filtrer</button></form>';
echo '<ul>';
foreach ($qg['chronologie'] as $entree) {
    if ($gravite !== '' && $entree['gravite'] !== $gravite) {
        continue;
    }
    if ($type !== '' && $entree['type'] !== $type) {
        continue;
    }
    if ($source !== '' && !str_contains((string) $entree['source'], $source)) {
        continue;
    }
    echo '<li>' . h($entree['horodatage_survenue']) . ' · ' . h($entree['type']) . ' · ' . h($entree['source']) . ' · ' . h($entree['description']) . ' · ' . h(ReferentielPole3::libelleGravite($entree['gravite']));
    if (!empty($entree['recu_avec_retard'])) {
        echo ' · reçu avec retard';
    }
    echo '</li>';
}
echo '</ul></details>';
page_fin();
