<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$sortieId = (string) ($_GET['sortie_id'] ?? '');
try {
    $app->sorties()->trouver($sortieId);
} catch (Throwable $e) {
    page_debut('Ressources');
    echo '<p class="erreur">' . h($e->getMessage()) . '</p>';
    page_fin();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = champPost('ressource_id');
        $action = champPost('action');
        $message = 'Enregistré.';
        if ($action === 'consommation') {
            $resultat = $app->ressources()->enregistrerConsommation($id, flottantPost('quantite'), champPost('note'));
            $message = $resultat['avertissement'] ?? 'Consommation enregistrée.';
        } elseif ($action === 'apport') {
            $resultat = $app->ressources()->enregistrerApport($id, flottantPost('quantite'), champPost('note'));
            $message = $resultat['avertissement'] ?? 'Apport enregistré.';
        } elseif ($action === 'correction') {
            $app->ressources()->corrigerQuantite($id, flottantPost('quantite'), champPost('justification'));
            $message = 'Correction tracée.';
        } elseif ($action === 'seuils') {
            $app->ressources()->modifierSeuils($id, flottantPost('seuil_bas'), flottantPost('seuil_critique'));
            $message = 'Seuils mis à jour.';
        }
        flash_definir($message);
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url2('ressources.php?sortie_id=' . urlencode($sortieId)));
}
$export = $app->ressources()->exporterSortie($sortieId);
page_debut('Ressources', 'Eau, nourriture et énergie suivis pendant la sortie.');
$alertes = array_filter($export['ressources'], static fn (array $r): bool => in_array($r['niveau_alerte'], ['bas', 'critique'], true));
if ($alertes !== []) {
    echo '<div class="erreur"><strong>Ressources en alerte</strong><ul>';
    foreach ($alertes as $ressource) {
        echo '<li>' . h($ressource['nom']) . ' — ' . h($ressource['niveau_alerte']) . '</li>';
    }
    echo '</ul></div>';
}
foreach ($export['ressources'] as $ressource) {
    $max = $ressource['capacite_max'] ?? $ressource['quantite_actuelle'];
    $autonomie = $ressource['autonomie']['calculable']
        ? 'Autonomie ' . nombreFr((float) $ressource['autonomie']['autonomie_heures']) . ' h'
        : 'Autonomie indisponible';
    $nomBas = mb_strtolower((string) $ressource['nom']);
    $iconeRessource = str_contains($nomBas, 'eau') ? 'eau' : (str_contains($nomBas, 'ration') ? 'nourriture' : (str_contains($nomBas, 'nergie') ? 'energie' : 'sac'));
    echo '<article class="poste"><div class="entete"><span class="ico ' . h(classeNiveau((string) $ressource['niveau_alerte'])) . '">' . icone($iconeRessource) . '</span>';
    echo '<div><h2><a href="' . h(url2('mouvements.php?ressource_id=' . urlencode($ressource['id']))) . '">' . h($ressource['nom']) . '</a></h2>';
    echo '<p class="chiffre">' . h(nombreFr((float) $ressource['quantite_actuelle'])) . ' ' . h($ressource['unite']) . '</p></div>';
    echo badge($ressource['niveau_alerte'], classeNiveau($ressource['niveau_alerte'])) . '</div>';
    echo '<p>' . jauge((float) $ressource['quantite_actuelle'], (float) ($max ?: 1), $ressource['niveau_alerte'])
        . ' <span class="mention">sur ' . h($ressource['capacite_max'] === null ? 'capacité inconnue' : nombreFr((float) $ressource['capacite_max']) . ' ' . $ressource['unite']) . '</span></p>';
    echo '<p class="mention">' . h($autonomie) . '</p>';
    if (empty($ressource['gelee'])) {
        echo '<details class="pli"><summary>Ajuster</summary>';
        echo '<form method="post"><input type="hidden" name="ressource_id" value="' . h($ressource['id']) . '"><input type="hidden" name="action" value="consommation"><label>Consommation<input name="quantite" required inputmode="decimal" placeholder="Quantité"></label><input name="note" placeholder="Note"><button type="submit">Consommer</button></form>';
        echo '<form method="post"><input type="hidden" name="ressource_id" value="' . h($ressource['id']) . '"><input type="hidden" name="action" value="apport"><label>Apport<input name="quantite" required inputmode="decimal"></label><input name="note" placeholder="Note"><button type="submit">Ajouter</button></form>';
        echo '<form method="post"><input type="hidden" name="ressource_id" value="' . h($ressource['id']) . '"><input type="hidden" name="action" value="correction"><label>Nouvelle quantité<input name="quantite" required inputmode="decimal"></label><label>Justification<input name="justification" required></label><button type="submit">Corriger</button></form>';
        echo '<form method="post"><input type="hidden" name="ressource_id" value="' . h($ressource['id']) . '"><input type="hidden" name="action" value="seuils"><label>Seuil bas<input name="seuil_bas" value="' . h((string) $ressource['seuil_bas']) . '"></label><label>Seuil critique<input name="seuil_critique" value="' . h((string) $ressource['seuil_critique']) . '"></label><button type="submit">Enregistrer les seuils</button></form>';
        echo '</details>';
    }
    echo '</article>';
}
page_fin();
