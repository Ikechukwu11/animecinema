<?php
/**
 * Dev-only router for `php -S` (serves static assets, PHP otherwise).
 */
if (php_sapi_name() !== 'cli-server') {
    return false;
}
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__ . $path)) {
    return false; // let the built-in server stream the static file
}
require __DIR__ . '/index.php';
