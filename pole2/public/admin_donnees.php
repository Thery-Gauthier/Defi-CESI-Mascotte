<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$config = $app->sauvegardes()->configAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = champPost('action');
    try {
        if ($action === 'login') {
            if (hash_equals((string) $config['mot_de_passe'], champPost('mot_de_passe'))) {
                $_SESSION['admin_ok'] = true;
                flash_definir('Accès administration ouvert pour cette session.');
            } else {
                flash_definir('Mot de passe refusé.', 'erreur');
            }
        } elseif (empty($_SESSION['admin_ok'])) {
            throw new InvalidArgumentException('Accès refusé.');
        } elseif (!isset($_POST['confirmer']) && in_array($action, ['restaurer', 'reinitialiser', 'importer'], true)) {
            throw new InvalidArgumentException('Confirmation obligatoire.');
        } elseif ($action === 'export') {
            $export = $app->sauvegardes()->exporter();
            flash_definir('Export créé : ' . basename($export['chemin']));
        } elseif ($action === 'sauvegarde') {
            flash_definir('Sauvegarde créée : ' . basename($app->sauvegardes()->creerSauvegarde('manuelle')));
        } elseif ($action === 'restaurer') {
            $app->sauvegardes()->restaurer(champPost('fichier'));
            flash_definir('Sauvegarde restaurée.');
        } elseif ($action === 'reinitialiser') {
            $anomalies = $app->demo()->reinitialiser(champPost('scenario'));
            flash_definir('Données de démonstration rechargées. Anomalies : ' . count($anomalies) . '.');
        } elseif ($action === 'importer') {
            $fichier = $_FILES['archive'] ?? null;
            if (!is_array($fichier) || ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $fichier['tmp_name'])) {
                throw new InvalidArgumentException('Archive manquante.');
            }
            $extension = strtolower(pathinfo((string) $fichier['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, ['zip', 'json'], true)) {
                throw new InvalidArgumentException('Seuls les fichiers ZIP ou JSON exportés sont acceptés.');
            }
            $destination = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'namib-import-' . bin2hex(random_bytes(4)) . '.' . $extension;
            if (!move_uploaded_file((string) $fichier['tmp_name'], $destination)) {
                throw new RuntimeException('Impossible de lire l\'archive envoyée.');
            }
            try {
                $app->sauvegardes()->importer($destination);
            } finally {
                @unlink($destination);
            }
            flash_definir('Import terminé. Une sauvegarde a été créée avant le remplacement.');
        } elseif ($action === 'purger') {
            flash_definir($app->environnement()->purgerAnciensReleves() . ' fichier(s) de relevés purgé(s).');
        }
    } catch (Throwable $e) {
        flash_definir($e->getMessage(), 'erreur');
    }
    rediriger(url2('admin_donnees.php'));
}
page_debut('Administration des données');
echo '<p>Contrat ' . h(Contrat::VERSION) . '. <a href="' . h(url2('documentation.php?fichier=CHANGELOG_CONTRAT.md')) . '">Journal du contrat</a></p>';
if (empty($_SESSION['admin_ok'])) {
    echo '<form method="post"><input type="hidden" name="action" value="login"><label>Mot de passe<input type="password" name="mot_de_passe" required></label><button>Entrer</button></form>';
    echo '<p>Le mot de passe de démonstration est documenté dans config_admin.exemple.json et n\'est pas un dispositif de sécurité réel.</p>';
    page_fin();
    exit;
}
$anomalies = [];
try {
    $anomalies = $app->integrite()->verifierCoherence();
} catch (Throwable $e) {
    $anomalies = [$e->getMessage()];
}
echo $anomalies === [] ? '<p class="okmsg">Aucune anomalie</p>' : '<div class="erreur"><ul>';
foreach ($anomalies as $anomalie) {
    echo '<li>' . h($anomalie) . '</li>';
}
if ($anomalies !== []) {
    echo '</ul></div>';
}
echo '<form method="post"><input type="hidden" name="action" value="export"><button>Exporter</button></form>';
echo '<form method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="importer"><label>Archive <input type="file" name="archive" accept=".zip,.json" required></label> <label><input type="checkbox" name="confirmer"> Confirmer</label><button class="danger">Importer</button></form>';
echo '<form method="post"><input type="hidden" name="action" value="sauvegarde"><button>Créer une sauvegarde</button></form>';
echo '<form method="post"><input type="hidden" name="action" value="purger"><button>Purger les relevés anciens</button></form>';
echo '<form method="post"><input type="hidden" name="action" value="reinitialiser"><select name="scenario"><option>preparation</option><option>en_cours</option><option>historique</option></select>';
echo '<label><input type="checkbox" name="confirmer"> Confirmer</label><button class="danger">Réinitialiser</button></form>';
echo '<h2>Sauvegardes</h2><ul>';
foreach ($app->sauvegardes()->lister() as $nom) {
    echo '<li>' . h($nom) . ' <form method="post" style="display:inline"><input type="hidden" name="action" value="restaurer"><input type="hidden" name="fichier" value="' . h($nom) . '"><label><input type="checkbox" name="confirmer"> Confirmer</label><button>Restaurer</button></form></li>';
}
echo '</ul><h2>Fichiers</h2><table><tr><th>Nom</th><th>Taille</th><th>Modifié</th><th>Schéma</th><th>État</th></tr>';
foreach ($app->sauvegardes()->etatFichiers() as $fichier) {
    echo '<tr><td>' . h($fichier['nom']) . '</td><td>' . (int) $fichier['taille'] . '</td><td>' . h($fichier['modifie']) . '</td><td>'
        . h((string) $fichier['schema_version']) . '</td><td>' . h($fichier['message']) . '</td></tr>';
}
echo '</table>';
page_fin();
