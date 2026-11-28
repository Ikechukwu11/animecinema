<?php
ob_start(); // MUST be first, no whitespace above
date_default_timezone_set('UTC');

ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../storage/logs/errors.txt');

require __DIR__ . '/../bootstrap.php'; // defines env(), load_env() already ran

// Debug output only when APP_DEBUG=true; production shows a generic error.
$debug = (bool) env('APP_DEBUG', false);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('display_startup_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

// Session cookie hardening — before session_start().
session_set_cookie_params([
    'lifetime' => 0,
    'path' => (defined('APP_BASE_URL') && APP_BASE_URL !== '') ? APP_BASE_URL : '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Global error handling -------------------------------------------------
set_exception_handler(function (Throwable $e) use ($debug): void {
    error_log('[uncaught] ' . get_class($e) . ': ' . $e->getMessage()
        . ' @ ' . $e->getFile() . ':' . $e->getLine());

    if (ob_get_level() > 0) {
        ob_clean();
    }

    $isApi = str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')
        || !empty($_SERVER['HTTP_X_SPA'])
        || !empty($_SERVER['HTTP_X_SPA_ACTION']);

    if ($isApi) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => true, 'message' => 'Server error']);
        return;
    }

    http_response_code(500);
    if (function_exists('view_render_error')) {
        echo view_render_error(500, 'Server Error');
    } else {
        echo '<h1>Server Error</h1>';
    }
});

register_shutdown_function(function () use ($debug): void {
    $e = error_get_last();
    if (!$e || !in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        return;
    }
    error_log('[fatal] ' . $e['message'] . ' @ ' . $e['file'] . ':' . $e['line']);

    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code(500);

    if ($debug) {
        echo '<h1>Fatal Error</h1><pre>' . htmlspecialchars($e['message'], ENT_QUOTES, 'UTF-8')
            . "\n" . htmlspecialchars($e['file'] . ':' . $e['line'], ENT_QUOTES, 'UTF-8') . '</pre>';
        return;
    }

    $isApi = str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')
        || !empty($_SERVER['HTTP_X_SPA'])
        || !empty($_SERVER['HTTP_X_SPA_ACTION']);
    if ($isApi) {
        header('Content-Type: application/json');
        echo json_encode(['error' => true, 'message' => 'Server error']);
    } else {
        echo '<h1>Server Error</h1>';
    }
});
// ---------------------------------------------------------------------------

// Ensure the log directory exists and rotate the log if it grows unbounded.
$__logDir = __DIR__ . '/../storage/logs';
if (!is_dir($__logDir)) {
    @mkdir($__logDir, 0777, true);
}
$__errLog = $__logDir . '/errors.txt';
if (is_file($__errLog) && filesize($__errLog) > 5 * 1024 * 1024) {
    @rename($__errLog, $__logDir . '/errors-' . date('Y-m-d-His') . '.txt');
}

// Dispatch router with injected dependencies based on SOLID
router_dispatch($_SERVER);

ob_end_flush();
