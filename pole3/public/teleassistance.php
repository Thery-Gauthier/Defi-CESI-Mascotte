<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        match ($_POST['action'] ?? '') {
            'confirmer' => $app->teleassistance()->confirmer(),
            'echeance' => $app->teleassistance()->laisserEcheancePasser(),
            'immobilite' => $app->teleassistance()->simulerImmobilite(),
            'ecart' => $app->teleassistance()->deplacerHorsItineraire(),
            'aide' => $app->teleassistance()->demanderAide((string) $_POST['motif']),
            'position' => $app->teleassistance()->definirPosition((float) $_POST['latitude'], (float) $_POST['longitude']),
            default => throw new InvalidArgumentException('Action inconnue.'),
        };
        flash_definir('Téléassistance mise à jour (simulation).');
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url3('teleassistance.php'));
}

$vue = $app->teleassistance()->vue();
$connexion = $app->connexion()->etat();
page_debut('Téléassistance', 'Présence et demande d\'aide pendant la sortie.');
if ($connexion === 'deconnecte') {
    echo '<p class="erreur">Hors connexion. La confirmation reste sur cet appareil.</p>';
}
$position = $vue['position'];
$reste = (int) $vue['secondes_restantes'];
$liaison = match ($connexion) {
    'connecte', 'connectee' => 'En ligne',
    'deconnecte' => 'Hors ligne',
    default => $connexion,
};
echo '<div class="mesures">';
echo '<div class="mesure"><span class="ico ' . ($connexion === 'deconnecte' ? 'critique' : 'ok') . '">' . icone('radio') . '</span><b>' . h($liaison) . '</b><span>Liaison</span></div>';
echo '<div class="mesure"><span class="ico ' . ($reste < 0 ? 'critique' : 'ok') . '">' . icone('pas') . '</span><b>' . ($reste < 0 ? 'passée' : $reste . ' s') . '</b><span>Échéance</span></div>';
echo '<div class="mesure"><span class="ico">' . icone('carte') . '</span><b>' . ($vue['distance_itineraire_m'] === null ? '—' : h((string) round((float) $vue['distance_itineraire_m'])) . ' m') . '</b><span>Écart</span></div>';
echo '</div>';
echo '<p class="mention">Dernière confirmation ' . h(dateLisible((string) $vue['derniere_confirmation'])) . '</p>';
echo '<form method="post"><input type="hidden" name="action" value="confirmer"><button class="plein" type="submit">Je confirme ma présence</button></form>';
echo '<form method="post"><input type="hidden" name="action" value="aide"><label>Motif du besoin d\'aide<input name="motif" required></label><button class="plein danger" type="submit">Demander de l\'aide</button></form>';
echo '<details class="pli"><summary>Simulation</summary>';
echo '<form method="post"><input type="hidden" name="action" value="echeance"><button type="submit">Laisser passer l\'échéance</button></form>';
echo '<form method="post"><input type="hidden" name="action" value="immobilite"><button type="submit">Simuler une immobilité</button></form>';
echo '<form method="post"><input type="hidden" name="action" value="ecart"><button type="submit">Simuler un écart d\'itinéraire</button></form>';
echo '<form method="post"><input type="hidden" name="action" value="position">';
echo '<label>Latitude <input name="latitude" value="' . h((string) ($position['latitude'] ?? '-24.75')) . '"></label>';
echo '<label>Longitude <input name="longitude" value="' . h((string) ($position['longitude'] ?? '15.30')) . '"></label>';
echo '<button type="submit">Enregistrer la position</button></form>';
echo '</details>';
page_fin();
