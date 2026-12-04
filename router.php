<?php

declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$uri = rawurldecode($uri);
if ($uri === '/' || $uri === '') {
    $_SERVER['SCRIPT_NAME'] = '/pole2/cockpit.php';
    require __DIR__ . '/pole2/public/cockpit.php';
    return true;
}

$cartes = [
    '/pole2' => __DIR__ . '/pole2/public',
    '/pole3' => __DIR__ . '/pole3/public',
];
foreach ($cartes as $prefixe => $dossier) {
    if ($uri !== $prefixe && !str_starts_with($uri, $prefixe . '/')) {
        continue;
    }
    $relatif = substr($uri, strlen($prefixe));
    if ($relatif === '' || $relatif === '/') {
        $relatif = '/index.php';
    }
    $fichier = $dossier . str_replace('/', DIRECTORY_SEPARATOR, $relatif);
    if (is_dir($fichier)) {
        $fichier = rtrim($fichier, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'index.php';
        $relatif = rtrim($relatif, '/') . '/index.php';
    }
    if (!is_file($fichier)) {
        http_response_code(404);
        echo 'Page introuvable';
        return true;
    }
    $extension = strtolower(pathinfo($fichier, PATHINFO_EXTENSION));
    if ($extension === 'php') {
        $_SERVER['SCRIPT_NAME'] = $prefixe . $relatif;
        chdir(dirname($fichier));
        require $fichier;
        return true;
    }
    $types = ['css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'woff2' => 'font/woff2'];
    header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
    readfile($fichier);
    return true;
}

http_response_code(404);
echo 'Page introuvable';
return true;
