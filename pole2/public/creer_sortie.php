<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$expeditionId = (string) ($_GET['expedition_id'] ?? champPost('expedition_id'));
$erreur = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $points = [];
        for ($i = 1; $i <= 6; $i++) {
            $nom = trim((string) ($_POST['point_nom'][$i] ?? ''));
            if ($nom === '') {
                continue;
            }
            $points[] = [
                'nom' => $nom,
                'latitude' => (float) str_replace(',', '.', (string) ($_POST['point_lat'][$i] ?? '0')),
                'longitude' => (float) str_replace(',', '.', (string) ($_POST['point_lon'][$i] ?? '0')),
            ];
        }
        $etapes = [];
        for ($i = 1; $i <= 6; $i++) {
            $titre = trim((string) ($_POST['etape_titre'][$i] ?? ''));
            if ($titre === '') {
                continue;
            }
            $etapes[] = ['titre' => $titre, 'description' => (string) ($_POST['etape_description'][$i] ?? ''), 'heure_prevue' => (string) ($_POST['etape_heure'][$i] ?? '')];
        }
        $sortie = $app->sorties()->creerSortie(
            $expeditionId,
            champPost('objectif'),
            champPost('date_debut'),
            champPost('date_fin'),
            (float) str_replace(',', '.', champPost('duree')),
            $points,
            [
                'nom' => champPost('retour_nom'),
                'latitude' => (float) str_replace(',', '.', champPost('retour_lat')),
                'longitude' => (float) str_replace(',', '.', champPost('retour_lon')),
            ],
            $etapes
        );
        flash_definir('Sortie planifiée. Checklist, ressources, équipements et robots de démonstration ont été créés.');
        rediriger(url2('sortie.php?id=' . urlencode($sortie->id)));
    } catch (Throwable $e) {
        $erreur = $e->getMessage();
    }
}
page_debut('Planifier une sortie', 'SIMULATION : aucun GPS ni service de cartographie réel connecté. Les coordonnées sont fictives.');
if ($erreur) {
    echo '<p class="erreur">' . h($erreur) . '</p>';
}
echo '<form method="post"><input type="hidden" name="expedition_id" value="' . h($expeditionId) . '">';
echo '<p><label>Objectif<input name="objectif" required></label></p>';
echo '<p><label>Début<input type="datetime-local" name="date_debut" required></label></p>';
echo '<p><label>Fin<input type="datetime-local" name="date_fin" required></label></p>';
echo '<p><label>Durée estimée (h)<input name="duree" required value="8"></label></p>';
echo '<h2>Itinéraire (au moins un point)</h2>';
for ($i = 1; $i <= 4; $i++) {
    echo '<p>Point ' . $i . ' <input name="point_nom[' . $i . ']" placeholder="Nom"> ';
    echo '<input name="point_lat[' . $i . ']" placeholder="Latitude" size="8"> ';
    echo '<input name="point_lon[' . $i . ']" placeholder="Longitude" size="8"></p>';
}
echo '<h2>Point de retour</h2>';
echo '<p><input name="retour_nom" required placeholder="Nom" value="Camp de base"> ';
echo '<input name="retour_lat" required value="-24.75"> <input name="retour_lon" required value="15.30"></p>';
echo '<h2>Étapes</h2>';
for ($i = 1; $i <= 4; $i++) {
    echo '<p>Étape ' . $i . ' <input name="etape_titre[' . $i . ']" placeholder="Titre"> ';
    echo '<input name="etape_heure[' . $i . ']" placeholder="HH:MM" size="6"></p>';
}
echo '<button type="submit">Créer la sortie</button></form>';
page_fin();
