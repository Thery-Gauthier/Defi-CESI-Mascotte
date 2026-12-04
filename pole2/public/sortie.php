<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$id = (string) ($_GET['id'] ?? '');
try {
    $sortie = $app->sorties()->trouver($id);
} catch (Throwable $e) {
    page_debut('Sortie');
    echo '<p class="erreur">' . h($e->getMessage()) . '</p>';
    page_fin();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = champPost('action');
        if ($action === 'demarrer') {
            $app->sorties()->demarrerSortie($id);
            flash_definir('Sortie démarrée. La checklist est figée.');
        } elseif ($action === 'forcer') {
            $app->sorties()->demarrerSortieForce($id, champPost('justification'));
            flash_definir('Départ forcé enregistré avec la justification et les contrôles ignorés.');
        } elseif ($action === 'terminer') {
            $app->sorties()->terminerSortie($id);
            flash_definir('Sortie terminée.');
        } elseif ($action === 'interrompre') {
            $app->sorties()->interrompreSortie($id, champPost('motif'));
            flash_definir('Sortie interrompue.');
        } elseif ($action === 'etape') {
            $app->sorties()->changerEtatEtape($id, champPost('etape_id'), champPost('etat'));
            flash_definir('Étape mise à jour.');
        }
        rediriger(url2('sortie.php?id=' . urlencode($id)));
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
        rediriger(url2('sortie.php?id=' . urlencode($id)));
    }
}
$sortie = $app->sorties()->trouver($id);
$decision = $sortie->statut === StatutSortie::PLANIFIEE ? $app->sorties()->peutDemarrer($id) : null;
$check = null;
try {
    $check = $app->checklist()->exporter($id);
} catch (Throwable) {
    $check = null;
}
$ressources = $app->ressources()->exporterSortie($id);
$equipements = $app->equipements()->exporterListe($id);
$robots = $app->robots()->exporterListe($id);
$meteo = $app->environnement()->synthese();
page_debut($sortie->objectif, 'Simulation. Coordonnées fictives, aucun GPS réel.');
$ecoule = 'Pas encore démarrée';
if ($sortie->dateDebutReelle) {
    $secondes = max(0, time() - (new DateTimeImmutable($sortie->dateDebutReelle))->getTimestamp());
    $ecoule = dureeLisible($secondes / 3600);
}
echo '<div class="faits">';
echo '<div><b>' . h($sortie->statut->libelle()) . '</b><span>Statut</span></div>';
echo '<div><b>' . h(nombreFr($sortie->avancementPourcent(), 0)) . ' %</b><span>Progression</span></div>';
echo '<div><b>' . h($ecoule) . '</b><span>Temps écoulé</span></div>';
echo '</div>';
echo '<p class="mention">Départ prévu ' . h(dateLisible($sortie->dateDebutPrevue)) . ($sortie->dateDebutReelle ? ' · réel ' . h(dateLisible($sortie->dateDebutReelle)) : '') . '</p>';
$alertesRessources = 0;
foreach ($ressources['ressources'] as $ressource) {
    if (in_array($ressource['niveau_alerte'], ['bas', 'critique'], true)) {
        $alertesRessources++;
    }
}
$auto = $ressources['autonomie_globale'];
$meteoCourt = !$meteo['disponible']
    ? 'Indisponible'
    : (string) $meteo['releve']['temperature_c'] . ' °C';
echo '<div class="raccourcis">';
if ($check) {
    echo '<a href="' . h(url2('checklist.php?sortie_id=' . urlencode($id))) . '">' . icone('sac') . '<span>Checklist ' . h((string) $check['pourcentage_global']) . ' %</span></a>';
}
echo '<a href="' . h(url2('ressources.php?sortie_id=' . urlencode($id))) . '">' . icone('eau') . '<span>' . ($auto['calculable'] ? 'Eau ' . h(nombreFr((float) $auto['autonomie_heures'], 0)) . ' h' : 'Ressources') . '</span></a>';
echo '<a href="' . h(url2('equipements.php?sortie_id=' . urlencode($id))) . '">' . icone('sac') . '<span>' . (int) $equipements['resume']['operationnels'] . '/' . (int) $equipements['resume']['total'] . '</span></a>';
echo '<a href="' . h(url2('robots.php?sortie_id=' . urlencode($id))) . '">' . icone('robot') . '<span>' . count($robots['robots']) . ' robots</span></a>';
echo '<a href="' . h(url2('environnement.php')) . '">' . icone('vent') . '<span>' . h($meteoCourt) . '</span></a>';
echo '<a href="' . h(url2('carte.php')) . '">' . icone('carte') . '<span>Carte</span></a>';
echo '</div>';

if ($decision !== null) {
    echo '<h2>Départ</h2>';
    if ($decision['autorise']) {
        echo '<form method="post"><input type="hidden" name="action" value="demarrer"><button type="submit">Démarrer</button></form>';
    } else {
        echo '<button disabled>Démarrer</button><ul>';
        foreach ($decision['raisons'] as $raison) {
            echo '<li>' . h($raison) . '</li>';
        }
        echo '</ul>';
    }
    if (!empty($decision['evaluation']['avertissements'])) {
        echo '<p>Avertissements (non bloquants) :</p><ul>';
        foreach ($decision['evaluation']['avertissements'] as $avertissement) {
            echo '<li>' . h($avertissement) . '</li>';
        }
        echo '</ul>';
    }
    echo '<form method="post" onsubmit="return confirm(\'Départ forcé : des contrôles seront ignorés. Continuer ?\');">';
    echo '<input type="hidden" name="action" value="forcer"><label>Justification du départ forcé<textarea name="justification" required></textarea></label>';
    echo '<button class="danger" type="submit">Départ forcé</button></form>';
}
if ($sortie->statut === StatutSortie::EN_COURS) {
    echo '<form method="post" onsubmit="return confirm(\'Terminer cette sortie ?\');"><input type="hidden" name="action" value="terminer"><button type="submit">Terminer</button></form>';
    echo '<form method="post" onsubmit="return confirm(\'Interrompre cette sortie ?\');"><input type="hidden" name="action" value="interrompre"><label>Motif<input name="motif" required></label><button class="danger" type="submit">Interrompre</button></form>';
}

echo '<h2>Itinéraire</h2><div class="liste">';
foreach ($sortie->itineraire as $point) {
    echo '<p class="fiche"><strong>' . h(nomLieu((string) $point['nom'])) . '</strong><span class="meta">'
        . h((string) $point['latitude']) . ', ' . h((string) $point['longitude']) . '</span></p>';
}
echo '</div>';
echo '<h2>Étapes</h2><div class="liste">';
foreach ($sortie->etapes as $etape) {
    echo '<div class="fiche"><strong>' . h((string) $etape['titre']) . '</strong> ' . badge((string) $etape['etat'], classeNiveau((string) $etape['etat']));
    if (!$sortie->statut->estFigee()) {
        echo '<form method="post"><input type="hidden" name="action" value="etape"><input type="hidden" name="etape_id" value="' . h((string) $etape['id']) . '">';
        echo '<select name="etat"><option>a_faire</option><option>en_cours</option><option>terminee</option><option>ignoree</option></select><button type="submit">Changer</button></form>';
    }
    echo '</div>';
}
echo '</div>';
echo '<p class="mention">Retour au camp : ' . h(nomLieu((string) ($sortie->pointRetour['nom'] ?? ''))) . '</p>';
echo '<details class="pli"><summary>Journal</summary>';
echo '<div class="liste">';
foreach ($app->journal()->pourSortie($id) as $ligne) {
    echo '<div class="fiche"><strong>' . h(phraseJournal($ligne)) . '</strong><span class="meta">' . h(dateLisible((string) $ligne['horodatage'])) . '</span></div>';
}
echo '</div></details>';
page_fin();
