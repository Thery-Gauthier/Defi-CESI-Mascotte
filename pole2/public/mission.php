<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$id = (string) ($_GET['id'] ?? '');
try {
    $mission = $app->expeditions()->trouver($id);
} catch (Throwable $e) {
    page_debut('Mission');
    echo '<p class="erreur">' . h($e->getMessage()) . '</p>';
    page_fin();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['statut'])) {
            $app->expeditions()->changerStatut($id, champPost('statut'));
            flash_definir('Statut mis à jour.');
        } else {
            $app->expeditions()->modifier($id, [
                'nom_mission' => champPost('nom_mission'),
                'destination' => champPost('destination'),
                'date_depart' => champPost('date_depart'),
                'duree_prevue_heures' => (float) str_replace(',', '.', champPost('duree_prevue_heures')),
                'description' => champPost('description'),
            ]);
            flash_definir('Mission modifiée.');
        }
        rediriger(url2('mission.php?id=' . urlencode($id)));
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
        rediriger(url2('mission.php?id=' . urlencode($id)));
    }
}
$mission = $app->expeditions()->trouver($id);
page_debut($mission->nomMission);
echo '<p>' . badge($mission->statut->libelle(), classeNiveau($mission->statut->value)) . ' ' . h($mission->id) . '</p>';
echo '<p><a href="' . h(url2('sorties.php?expedition_id=' . urlencode($mission->id))) . '">Sorties de cette mission</a></p>';
echo '<form method="post">';
echo '<p><label>Nom<input name="nom_mission" value="' . h($mission->nomMission) . '"></label></p>';
echo '<p><label>Destination<input name="destination" value="' . h($mission->destination) . '"></label></p>';
echo '<p><label>Départ<input name="date_depart" value="' . h($mission->dateDepart) . '"></label></p>';
echo '<p><label>Durée (h)<input name="duree_prevue_heures" value="' . h((string) $mission->dureePrevueHeures) . '"></label></p>';
echo '<p><label>Description<textarea name="description">' . h($mission->description) . '</textarea></label></p>';
echo '<button type="submit">Enregistrer les modifications</button></form>';
echo '<h2>Changer le statut</h2>';
$suivantes = $mission->statut->suivantes();
if ($suivantes === []) {
    echo '<p>Aucune transition autorisée depuis « ' . h($mission->statut->libelle()) . ' ».</p>';
}
foreach ($suivantes as $statut) {
    echo '<form method="post" class="ligne"><input type="hidden" name="statut" value="' . h($statut->value) . '">';
    echo '<button type="submit">Passer à : ' . h($statut->libelle()) . '</button></form>';
}
page_fin();
