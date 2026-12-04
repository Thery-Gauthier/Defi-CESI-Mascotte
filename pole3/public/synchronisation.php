<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'etat') {
            $app->connexion()->definir((string) $_POST['etat']);
        } elseif ($action === 'echec') {
            $app->connexion()->definirEchecForce(($_POST['actif'] ?? '') === '1');
        } elseif ($action === 'sync') {
            $resultat = $app->synchronisation()->synchroniser();
            flash_definir('Synchronisation simulée : ' . $resultat['envoyes'] . ' envoi(s), ' . $resultat['echecs'] . ' échec(s), ' . $resultat['restants'] . ' restant(s).');
            rediriger(url3('synchronisation.php'));
        } elseif ($action === 'sonder') {
            $app->connexion()->sonder();
        } else {
            throw new InvalidArgumentException('Action inconnue.');
        }
        flash_definir('Liaison de démonstration mise à jour.');
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url3('synchronisation.php'));
}

$etat = $app->connexion()->etat();
page_debut('Hors connexion');
if ($etat === 'deconnecte') {
    echo '<p class="banniere">Transmissions non temps réel</p>';
}
echo '<p>État ' . badge($etat, classeNiveau($etat)) . '</p>';
echo '<p>Dernière transmission confirmée : ' . h((string) ($app->connexion()->derniereTransmission() ?? 'aucune')) . '</p>';
foreach (['connecte' => 'Connecté', 'degrade' => 'Dégradé', 'deconnecte' => 'Déconnecté'] as $code => $libelle) {
    echo '<form method="post"><input type="hidden" name="action" value="etat"><input type="hidden" name="etat" value="' . h($code) . '"><button type="submit">' . h($libelle) . '</button></form> ';
}
echo '<form method="post"><input type="hidden" name="action" value="sync"><button type="submit">Synchroniser la file</button></form>';
echo '<form method="post"><input type="hidden" name="action" value="echec"><input type="hidden" name="actif" value="' . ($app->connexion()->echecForce() ? '0' : '1') . '"><button type="submit">' . ($app->connexion()->echecForce() ? 'Désactiver l\'échec forcé' : 'Simuler un échec d\'envoi') . '</button></form>';
echo '<form method="post"><input type="hidden" name="action" value="sonder"><button type="submit">Sonder le réseau (si le mode détection est actif)</button></form>';
echo '<h2>File locale</h2><table><thead><tr><th>Survenue</th><th>Mise en file</th><th>Élément</th><th>Tentatives</th><th>État</th></tr></thead><tbody>';
foreach ($app->synchronisation()->enAttente() as $element) {
    echo '<tr><td>' . h((string) $element['horodatage_survenue']) . '</td><td>' . h((string) $element['horodatage_mise_en_file']) . '</td>';
    echo '<td>' . h((string) ($element['charge']['titre'] ?? $element['element_id'])) . '</td><td>' . (int) $element['tentatives'] . '</td>';
    echo '<td>' . h(ReferentielPole3::libelleTransmission((string) $element['etat_transmission'])) . '</td></tr>';
}
echo '</tbody></table>';
page_fin();
