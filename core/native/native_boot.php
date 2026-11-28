<?php
// Initialize framework like index.php does, but do not execute the router immediately.
// This is the persistent script evaluated initially by NativePHP mobile-air.

ob_start(); // MUST be first, no whitespace above
date_default_timezone_set('UTC');
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/errors.txt');

// Load Core
require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/native_helpers.php';
require __DIR__ . '/native_ui.php';

// Auto-flush Edge UI state at the end of every request cycle
register_shutdown_function(function() {
    native_ui_flush();
});

// Note: We DO NOT call router_dispatch() here.
// The Android C-Bridge evaluates router_dispatch() continuously on every HTTP payload loop.
// This script simply boots the procedural environment into the persistent memory state!
