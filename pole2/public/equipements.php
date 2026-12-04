<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$sortieId = (string) ($_GET['sortie_id'] ?? '');
$categorie = (string) ($_GET['categorie'] ?? '');
$etat = (string) ($_GET['etat'] ?? '');
$liste = $app->equipements()->getEquipements($sortieId !== '' ? $sortieId : null, $categorie !== '' ? $categorie : null, $etat !== '' ? $etat : null);
$resume = $app->equipements()->getResume($sortieId !== '' ? $sortieId : null);
page_debut('Équipements', 'État du matériel suivi pendant la sortie.');
echo '<div class="mesures">';
foreach ([
    ['Opérationnels', (int) ($resume['operationnels'] ?? 0), 'ok'],
    ['À vérifier', count($resume['controles_anciens'] ?? []), 'attention'],
    ['En panne', (int) ($resume['en_panne'] ?? 0), 'critique'],
] as [$libelle, $nombre, $classe]) {
    echo '<div class="mesure"><span class="ico ' . $classe . '">' . icone('sac') . '</span><b>' . $nombre . '</b><span>' . h($libelle) . '</span></div>';
}
echo '</div>';
if ($resume['non_operationnels'] !== []) {
    echo '<div class="erreur"><strong>Non opérationnels</strong><ul>';
    foreach ($resume['non_operationnels'] as $nom) {
        echo '<li>' . h($nom) . '</li>';
    }
    echo '</ul></div>';
}
echo '<form method="get" class="ligne"><input type="hidden" name="sortie_id" value="' . h($sortieId) . '"><select name="categorie"><option value="">Toutes catégories</option>';
foreach (CategorieEquipement::cases() as $cas) {
    echo '<option value="' . h($cas->value) . '"' . ($categorie === $cas->value ? ' selected' : '') . '>' . h($cas->libelle()) . '</option>';
}
echo '</select><select name="etat"><option value="">Tous états</option>';
foreach (EtatEquipement::cases() as $cas) {
    echo '<option value="' . h($cas->value) . '"' . ($etat === $cas->value ? ' selected' : '') . '>' . h($cas->libelle()) . '</option>';
}
echo '</select><button type="submit">Filtrer</button></form>';
echo '<p><a href="' . h(url2('creer_equipement.php?sortie_id=' . urlencode($sortieId))) . '">Ajouter un équipement</a></p>';
echo '<div class="liste">';
foreach ($liste as $equipement) {
    $vue = $app->equipements()->exporter($equipement);
    $batterie = $vue['niveau_batterie_pourcent'] === null ? '' : ' · ' . nombreFr((float) $vue['niveau_batterie_pourcent']) . ' %';
    echo '<a class="ligne" href="' . h(url2('equipement.php?id=' . urlencode($equipement->id))) . '"><span class="ico ' . h(classeNiveau($equipement->etat->value)) . '">' . icone('sac') . '</span><span>' . h($equipement->nom)
        . '<br><small>' . h($equipement->categorie->libelle()) . h($batterie) . '</small></span><span>'
        . h($equipement->etat->libelle()) . ' ›</span></a>';
}
echo '</div>';
page_fin();
