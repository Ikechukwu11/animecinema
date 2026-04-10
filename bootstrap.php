<?php
define('ROOT', __DIR__);
// Automate loading explicitly
require_once __DIR__ . '/core/autoload.php';

// Prepare environment variables from .env
load_env();

// Load entire core procedural logic seamlessly
// Toggle between SPA method and Wire method based on env
$engine = env('USE_WIRE_ENGINE') === 'true' ? 'wire' : 'main';
$jsengine = $engine === 'wire' ? 'wire' : 'spa';
$engine = 'main';
load_dir(__DIR__ . '/core/' . $engine);

load_files(['core/native/native_events.php', 'core/native/native_simple_boot.php']);

// At this point, auto-loading, helpers, or database connections could be injected here if needed.
