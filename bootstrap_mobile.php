<?php
// bootstrap_mobile.php — Specialized bootstrap for persistent PHP interpreter.
// Only initializes the core without dispatching to the router.

require_once __DIR__ . '/bootstrap.php';

// Set up session path from the native app environment
$path = getenv('SESSION_SAVE_PATH') ?: __DIR__ . '/storage/sessions';
if (!is_dir($path)) {
    @mkdir($path, 0777, true);
}
ini_set('session.save_path', $path);

// The persistent dispatch loop in the bridge handles session_start and router_dispatch.

// Load the procedural runtime dispatcher for NativePHP evaluation
require_once __DIR__ . '/core/native/persistent.php';
