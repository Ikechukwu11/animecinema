<?php
define('ROOT', __DIR__);
// Automate loading explicitly
require_once __DIR__ . '/core/autoload.php';

// Prepare environment variables from .env
load_env();

// Load entire core procedural logic seamlessly
load_dir(__DIR__ . '/core');

// At this point, auto-loading, helpers, or database connections could be injected here if needed.
