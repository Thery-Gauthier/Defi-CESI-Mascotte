<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$erreur = null;
$valeurs = [
    'nom_mission' => '',
    'destination' => 'Désert du Namib',
    'date_depart' => (new DateTimeImmutable('tomorrow'))->format('Y-m-d\T08:00'),
    'duree_prevue_heures' => '48',
    'description' => '',
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $cle => $defaut) {
        $valeurs[$cle] = champPost($cle);
    }
    try {
        $expedition = $app->expeditions()->creer(
            $valeurs['nom_mission'],
            $valeurs['destination'],
            $valeurs['date_depart'],
            (float) str_replace(',', '.', $valeurs['duree_prevue_heures']),
            $valeurs['description']
        );
        flash_definir('Mission créée au statut préparation.');
        rediriger(url2('mission.php?id=' . urlencode($expedition->id)));
    } catch (Throwable $e) {
        $erreur = $e->getMessage();
    }
}
page_debut('Créer une mission');
if ($erreur !== null) {
    echo '<p class="erreur">' . h($erreur) . '</p>';
}
echo '<form method="post">';
echo '<p><label>Nom<input name="nom_mission" required value="' . h($valeurs['nom_mission']) . '"></label></p>';
echo '<p><label>Destination<input name="destination" required value="' . h($valeurs['destination']) . '"></label></p>';
echo '<p><label>Départ<input type="datetime-local" name="date_depart" required value="' . h($valeurs['date_depart']) . '"></label></p>';
echo '<p><label>Durée prévue (heures)<input name="duree_prevue_heures" required value="' . h($valeurs['duree_prevue_heures']) . '"></label></p>';
echo '<p><label>Description<textarea name="description">' . h($valeurs['description']) . '</textarea></label></p>';
echo '<button type="submit">Enregistrer</button></form>';
page_fin();
