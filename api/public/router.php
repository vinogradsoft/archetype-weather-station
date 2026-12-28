<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/api' || str_starts_with($path, '/api/')) {
    require __DIR__ . '/index.php';

    return true;
}
if (str_starts_with($path, '/assets/') || $path === '/favicon.svg') {
    return false;
}

header('Content-Type: text/html; charset=UTF-8');
readfile(__DIR__ . '/index.html');

return true;
