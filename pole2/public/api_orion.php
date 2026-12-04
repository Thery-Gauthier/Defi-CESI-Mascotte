<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    repondreJson(['erreur' => 'Méthode non autorisée.'], 405);
}
try {
    $corps = lireCorpsJson();
    $message = trim((string) ($corps['message'] ?? ($_POST['message'] ?? '')));
    $historique = $_SESSION['orion_historique'] ?? [];
    if (!is_array($historique)) {
        $historique = [];
    }
    $resultat = $app->orion()->repondre($message, $historique);
    if ($resultat['ok']) {
        $historique[] = ['role' => 'utilisateur', 'texte' => $message];
        $historique[] = ['role' => 'orion', 'texte' => $resultat['texte']];
        $_SESSION['orion_historique'] = array_slice($historique, -20);
    }
    repondreJson($resultat, $resultat['ok'] ? 200 : 502);
} catch (InvalidArgumentException $e) {
    repondreJson(['ok' => false, 'erreur' => $e->getMessage()], 400);
} catch (Throwable $e) {
    repondreJson(['ok' => false, 'erreur' => 'Erreur serveur lors de l\'appel à ORION.'], 500);
}
