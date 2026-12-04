<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$sortieId = (string) ($_GET['sortie_id'] ?? '');
$erreur = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $app->equipements()->creerEquipement(
            champPost('sortie_id') !== '' ? champPost('sortie_id') : null,
            champPost('nom'),
            champPost('categorie'),
            champPost('etat'),
            isset($_POST['batterie']),
            flottantPostOptionnel('niveau'),
            null,
            flottantPost('seuil_bas'),
            flottantPost('seuil_critique'),
            maintenantLocal(),
            champPost('note') !== '' ? champPost('note') : null,
            isset($_POST['critique']),
            'saisie_manuelle'
        );
        flash_definir('Équipement créé.');
        rediriger(url2('equipements.php?sortie_id=' . urlencode(champPost('sortie_id'))));
    } catch (Throwable $e) {
        $erreur = $e->getMessage();
    }
}
page_debut('Nouvel équipement', 'MODE SIMULATION : aucun équipement réellement connecté.');
if ($erreur) {
    echo '<p class="erreur">' . h($erreur) . '</p>';
}
echo '<form method="post"><p><label>Sortie<input name="sortie_id" value="' . h($sortieId) . '"></label></p>';
echo '<p><label>Nom<input name="nom" required></label></p><p><label>Catégorie<select name="categorie">';
foreach (CategorieEquipement::cases() as $cas) {
    echo '<option value="' . h($cas->value) . '">' . h($cas->libelle()) . '</option>';
}
echo '</select></label></p><p><label>État<select name="etat">';
foreach (EtatEquipement::cases() as $cas) {
    echo '<option value="' . h($cas->value) . '">' . h($cas->libelle()) . '</option>';
}
echo '</select></label></p><p><label><input type="checkbox" name="batterie"> Batterie applicable</label></p>';
echo '<p><label>Niveau %<input name="niveau"></label></p><p><label>Seuil bas<input name="seuil_bas" value="30"></label></p>';
echo '<p><label>Seuil critique<input name="seuil_critique" value="15"></label></p><p><label>Note<input name="note"></label></p>';
echo '<p><label><input type="checkbox" name="critique"> Critique pour la mission</label></p><button>Créer</button></form>';
page_fin();
