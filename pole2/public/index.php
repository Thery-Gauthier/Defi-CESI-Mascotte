<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$mission = $app->expeditions()->getMissionEnCours();
$precedentes = $app->expeditions()->listerSortiesPrecedentes();
$recherche = trim((string) ($_GET['q'] ?? ''));
if ($recherche !== '') {
    $precedentes = array_values(array_filter(
        $precedentes,
        static fn (Expedition $expedition): bool => str_contains(mb_strtolower($expedition->nomMission . ' ' . $expedition->destination), mb_strtolower($recherche))
    ));
}
page_debut($recherche !== '' ? 'Recherche' : 'Missions');
if ($recherche !== '') {
    echo '<p>Résultats pour « ' . h($recherche) . ' ».</p>';
}
echo '<p><a class="bouton" href="' . h(url2('creer.php')) . '">Créer une mission</a></p>';
echo '<p class="rubrique">En cours</p>';
if ($mission === null) {
    echo '<p>Aucune mission en préparation, prête ou en cours.</p>';
} else {
    echo '<div class="liste"><a class="ligne" href="' . h(url2('mission.php?id=' . urlencode($mission->id))) . '"><span class="ico">' . icone('boussole') . '</span><span>'
        . h($mission->nomMission) . '<br><small>' . h(nomLieu($mission->destination)) . '</small></span><span>' . h($mission->statut->libelle()) . ' ›</span></a></div>';
}
echo '<p class="rubrique">Précédentes</p><div class="liste">';
if ($precedentes === []) {
    echo '<p class="fiche">Aucune sortie précédente.</p>';
}
foreach ($precedentes as $expedition) {
    echo '<a class="ligne" href="' . h(url2('mission.php?id=' . urlencode($expedition->id))) . '"><span class="ico">' . icone('sac') . '</span><span>'
        . h($expedition->nomMission) . '<br><small>' . h(nomLieu($expedition->destination)) . '</small></span><span>' . h($expedition->statut->libelle()) . ' ›</span></a>';
}
echo '</div>';
page_fin();
