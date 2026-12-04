<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$id = (string) ($_GET['id'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (($_POST['action'] ?? '') === 'statut') {
            $app->alertes()->changerStatut($id, (string) $_POST['vers'], 'explorateur', 'interface', '');
            flash_definir('Alerte mise à jour.');
        } else {
            $app->alertes()->ajouterNote($id, (string) $_POST['texte'], 'explorateur', 'interface');
            flash_definir('Note ajoutée.');
        }
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url3('alerte.php?id=' . urlencode($id)));
}

try {
    $alerte = $app->alertes()->trouver($id);
} catch (InvalidArgumentException $e) {
    page_debut('Alerte');
    echo '<p class="erreur">' . h($e->getMessage()) . '</p>';
    page_fin();
    return;
}

page_debut(texteAutonome((string) $alerte['titre']));
echo '<p>' . badge(ReferentielPole3::libelleGravite($alerte['gravite']), classeNiveau($alerte['gravite'])) . ' ';
echo badge(ReferentielPole3::libelleStatut($alerte['statut']), classeNiveau($alerte['statut'])) . '</p>';
echo '<p>' . h($alerte['message']) . '</p>';
echo '<p class="mention">' . h($alerte['horodatage_survenue']) . ' · ' . h(ReferentielPole3::libelleTransmission($alerte['etat_transmission'])) . '</p>';
echo '<p>Action suggérée : ' . h($alerte['action_suggeree']) . '</p>';
$suivante = ReferentielPole3::suivante($alerte['statut']);
if ($suivante !== null) {
    echo '<form method="post"><input type="hidden" name="action" value="statut"><input type="hidden" name="vers" value="' . h($suivante) . '">';
    echo '<button type="submit">' . h(ReferentielPole3::libelleStatut($suivante)) . '</button></form>';
}
if (!empty($alerte['resolution_proposee'])) {
    echo '<p class="okmsg">Un retour à la normale a été détecté. La résolution reste une action de l\'utilisateur.</p>';
}
echo '<details class="pli"><summary>Contexte</summary><pre>' . h(json_encode($alerte['contexte'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '') . '</pre></details>';
echo '<h2>Notes</h2><ul>';
foreach ($alerte['notes'] as $note) {
    echo '<li>' . h($note['horodatage']) . ' · ' . h($note['texte']) . '</li>';
}
echo '</ul>';
if ($alerte['statut'] !== 'cloturee') {
    echo '<form method="post"><label>Note <input name="texte" required></label> <button type="submit">Ajouter</button></form>';
}
echo '<p><a href="' . h(url3('alertes.php')) . '">Retour</a></p>';
page_fin();
