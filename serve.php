<?php
/**
 * Router for PHP's built-in development server (used by `php ozi serve`).
 * Apache uses .htaccess for the same job in production.
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Let real files (CSS, JS, images, manifest.json, ...) be served directly.
if ($path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}

chdir(__DIR__);
require __DIR__ . '/index.php';
