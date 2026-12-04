<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
echo json_encode(donneesCarte(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
