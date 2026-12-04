<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$id = (string) ($_GET['id'] ?? '');
try {
    $equipement = $app->equipements()->getEquipement($id);
} catch (Throwable $e) {
    page_debut('Équipement');
    echo '<p class="erreur">' . h($e->getMessage()) . '</p>';
    page_fin();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = champPost('action');
        if ($action === 'etat') {
            $app->equipements()->changerEtat($id, champPost('etat'), champPost('note'));
        } elseif ($action === 'panne') {
            $app->equipements()->signalerDefaillance($id, champPost('description'), champPost('gravite') === 'doute' ? 'doute' : 'panne');
        } elseif ($action === 'controle') {
            $app->equipements()->enregistrerControle($id, champPost('note'), flottantPostOptionnel('niveau'));
        } elseif ($action === 'batterie') {
            $app->equipements()->mettreAJourBatterie($id, flottantPost('niveau'));
        } elseif ($action === 'note') {
            $app->equipements()->ajouterNoteMaintenance($id, champPost('note'));
        }
        flash_definir('Équipement mis à jour.');
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url2('equipement.php?id=' . urlencode($id)));
}
$vue = $app->equipements()->exporter($app->equipements()->getEquipement($id));
page_debut($vue['nom'], 'Suivi du matériel pendant la sortie.');
echo '<p>' . badge($vue['etat'], classeNiveau($vue['etat'])) . ' ' . h($vue['categorie']) . '</p>';
echo '<p>Note : ' . h((string) ($vue['note_maintenance'] ?? 'aucune')) . '</p>';
if ($vue['ressource_id']) {
    echo '<p>Batterie lue depuis la ressource <a href="' . h(url2('mouvements.php?ressource_id=' . urlencode((string) $vue['ressource_id']))) . '">' . h((string) $vue['ressource_id']) . '</a>. ';
    echo h($vue['niveau_batterie_pourcent'] === null ? 'Niveau indisponible.' : nombreFr((float) $vue['niveau_batterie_pourcent']) . ' %') . '</p>';
}
echo '<h2>Changer l\'état</h2><form method="post"><input type="hidden" name="action" value="etat"><select name="etat">';
foreach (EtatEquipement::cases() as $cas) {
    echo '<option value="' . h($cas->value) . '">' . h($cas->libelle()) . '</option>';
}
echo '</select><input name="note" placeholder="Note (obligatoire selon le cas)"><button>Appliquer</button></form>';
echo '<h2>Signaler une défaillance</h2><form method="post"><input type="hidden" name="action" value="panne"><select name="gravite"><option value="panne">Panne</option><option value="doute">Doute</option></select><input name="description" required><button class="danger">Signaler</button></form>';
echo '<h2>Contrôle</h2><form method="post"><input type="hidden" name="action" value="controle"><input name="note" placeholder="Note"><input name="niveau" placeholder="Batterie % si non liée"><button>Enregistrer le contrôle</button></form>';
echo '<h2>Batterie saisie sur l\'équipement</h2>';
if ($vue['ressource_id']) {
    echo '<p>Formulaire désactivé : la batterie est liée à une ressource.</p>';
} else {
    echo '<form method="post"><input type="hidden" name="action" value="batterie"><input name="niveau" required><button>Mettre à jour</button></form>';
}
echo '<h2>Note de maintenance</h2><form method="post"><input type="hidden" name="action" value="note"><input name="note" required><button>Ajouter</button></form>';
echo '<h2>Historique</h2><table><tr><th>Date</th><th>Type</th><th>Avant</th><th>Après</th><th>Description</th></tr>';
foreach ($app->equipements()->getHistorique($id) as $signalement) {
    echo '<tr><td>' . h($signalement->horodatage) . '</td><td>' . h($signalement->type) . '</td><td>' . h((string) $signalement->etatAvant)
        . '</td><td>' . h((string) $signalement->etatApres) . '</td><td>' . h((string) $signalement->description) . '</td></tr>';
}
echo '</table>';
page_fin();
