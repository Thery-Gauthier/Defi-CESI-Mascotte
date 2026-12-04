<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$sortieId = (string) ($_GET['sortie_id'] ?? '');
try {
    $checklist = $app->checklist()->getChecklist($sortieId);
} catch (Throwable $e) {
    page_debut('Checklist');
    echo '<p class="erreur">' . h($e->getMessage()) . '</p>';
    page_fin();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (champPost('action') === 'ajouter') {
            $app->checklist()->ajouterElement($sortieId, champPost('nom'), champPost('categorie'), isset($_POST['obligatoire']));
            flash_definir('Élément ajouté.');
        } else {
            foreach ($checklist->elements as $element) {
                $coche = isset($_POST['verifie'][$element->id]);
                $note = trim((string) ($_POST['note'][$element->id] ?? ''));
                if ($coche && !$element->verifie) {
                    $app->checklist()->cocher($sortieId, $element->id, $note !== '' ? $note : null);
                } elseif (!$coche && $element->verifie) {
                    $app->checklist()->decocher($sortieId, $element->id);
                } elseif (($element->note ?? '') !== $note) {
                    $app->checklist()->modifierNote($sortieId, $element->id, $note);
                }
            }
            flash_definir('Checklist enregistrée.');
        }
        rediriger(url2('checklist.php?sortie_id=' . urlencode($sortieId)));
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
        rediriger(url2('checklist.php?sortie_id=' . urlencode($sortieId)));
    }
}
$checklist = $app->checklist()->getChecklist($sortieId);
$progression = $app->checklist()->calculerProgression($sortieId);
$manquants = $app->checklist()->getObligatoiresManquants($sortieId);
page_debut('Checklist', 'Contrôles saisis à la main. Aucun capteur réel.');
if ($checklist->gelee) {
    echo '<p class="erreur">Checklist figée le ' . h(dateLisible((string) $checklist->dateGel)) . '. Lecture seule.</p>';
}
if ($manquants !== []) {
    echo '<div class="erreur"><strong>Obligatoires non vérifiés</strong><ul>';
    foreach ($manquants as $manquant) {
        echo '<li>' . h($manquant['nom']) . ' (' . h($manquant['categorie']) . ')</li>';
    }
    echo '</ul></div>';
}
echo '<div class="mesures">';
echo '<div class="mesure"><span class="ico ok">' . icone('sac') . '</span><b>' . h((string) $progression['pourcentage_global']) . ' %</b><span>Préparation</span></div>';
echo '<div class="mesure"><span class="ico ' . ($manquants === [] ? 'ok' : 'attention') . '">' . icone('alerte') . '</span><b>' . h((string) $progression['pourcentage_obligatoires']) . ' %</b><span>Obligatoires</span><small>' . count($manquants) . ' restant(s)</small></div>';
echo '</div>';
echo '<form method="post">';
foreach (CategorieChecklist::cases() as $categorie) {
    $bloc = $progression['par_categorie'][$categorie->value];
    echo '<h2>' . h($categorie->libelle()) . '</h2>';
    echo '<p class="mention">' . h((string) $bloc['pourcentage']) . ' % · ' . (int) $bloc['verifies'] . '/' . (int) $bloc['total'] . '</p>';
    foreach ($checklist->elements as $element) {
        if ($element->categorie !== $categorie) {
            continue;
        }
        $gel = $checklist->gelee ? ' disabled' : '';
        echo '<label class="controle"><input type="checkbox" name="verifie[' . h($element->id) . ']" ' . ($element->verifie ? 'checked' : '') . $gel . '>';
        echo '<span class="nom">' . h($element->nom);
        if ($element->obligatoire) {
            echo ' ' . badge('obligatoire', 'attention');
        }
        echo '</span>';
        echo '<input name="note[' . h($element->id) . ']" value="' . h((string) $element->note) . '" placeholder="Note"' . $gel . '></label>';
        if (str_contains($element->nom, 'QrX16') || str_contains($element->nom, 'CH2019')) {
            $fiche = str_contains($element->nom, 'QrX16') ? 'robot_qrx16.php' : 'robot_ch2019.php';
            echo '<p class="mention"><a href="' . h(url2($fiche . '?sortie_id=' . urlencode($sortieId))) . '">Ouvrir la fiche du robot</a></p>';
        }
    }
}
if (!$checklist->gelee) {
    echo '<button type="submit">Enregistrer la checklist</button>';
}
echo '</form>';
if (!$checklist->gelee) {
    echo '<h2>Ajouter un élément</h2><form method="post"><input type="hidden" name="action" value="ajouter">';
    echo '<p><input name="nom" required placeholder="Nom"><select name="categorie">';
    foreach (CategorieChecklist::cases() as $categorie) {
        echo '<option value="' . h($categorie->value) . '">' . h($categorie->libelle()) . '</option>';
    }
    echo '</select><label><input type="checkbox" name="obligatoire"> Obligatoire</label></p><button type="submit">Ajouter</button></form>';
}
page_fin();
