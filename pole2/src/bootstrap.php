<?php

declare(strict_types=1);

require_once __DIR__ . '/fonctions.php';

spl_autoload_register(static function (string $classe): void {
    $candidats = [
        __DIR__ . '/' . $classe . '.php',
        dirname(__DIR__, 2) . '/pole3/src/' . $classe . '.php',
    ];
    foreach ($candidats as $fichier) {
        if (is_file($fichier)) {
            require_once $fichier;

            return;
        }
    }
});

function application(?Conteneur $existant = null): Conteneur
{
    static $conteneur = null;
    if ($existant !== null) {
        $conteneur = $existant;

        return $conteneur;
    }
    if ($conteneur === null) {
        $conteneur = new Conteneur(dirname(__DIR__, 2));
        if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (!is_file($conteneur->data2() . '/expeditions.json')) {
            $conteneur->demo()->reinitialiser('en_cours');
        }
        if (PHP_SAPI !== 'cli') {
            $conteneur->autonomie()->battre();
        }
    }

    return $conteneur;
}

if (PHP_SAPI !== 'cli') {
    set_exception_handler(static function (Throwable $e): void {
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!doctype html><meta charset="utf-8"><title>Erreur</title>';
        echo '<p>Une erreur est survenue.</p><pre>' . h($e->getMessage()) . '</pre>';
        echo '<p>Si un fichier JSON est illisible, une copie .bak a été créée lorsque c\'était possible. Les données invalides ne sont pas utilisées.</p>';
    });
}
