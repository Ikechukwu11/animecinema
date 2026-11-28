<?php
define('ROOT', __DIR__);

// Calculate dynamic base URL for subdirectory hosting
$script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
if ($script_dir === '/' || $script_dir === '.') $script_dir = '';
if (str_ends_with($script_dir, '/public')) {
    $base_url = substr($script_dir, 0, -7);
} else {
    $base_url = $script_dir;
}
define('APP_BASE_URL', $base_url);

// Autoload core
require_once __DIR__ . '/core/autoload.php';

// Load environment variables
load_env();

// CORS — must run before any output or session
require_once __DIR__ . '/core/cors.php';

// Load entire core procedural framework
load_dir(__DIR__ . '/core');

// Auto-load all application helpers (available everywhere without manual load_files)
load_recursive(__DIR__ . '/app/helpers');
