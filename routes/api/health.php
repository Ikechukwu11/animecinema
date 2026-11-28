<?php
declare(strict_types=1);

/**
 * GET /api/health
 *
 * Public liveness probe. Verifies the app boots and the database answers.
 */
api_require_method('GET');

$dbOk = false;
$dbError = null;

try {
    $dbOk = (int) db('default')->query('SELECT 1')->fetchColumn() === 1;
} catch (Throwable $e) {
    $dbError = env('APP_DEBUG', false) ? $e->getMessage() : 'database unavailable';
}

api_response([
    'status' => $dbOk ? 'ok' : 'degraded',
    'version' => 1,
    'time' => gmdate('c'),
    'database' => $dbOk ? 'ok' : 'error',
    'database_error' => $dbError,
    'environment' => env('APP_ENV', 'production'),
], $dbOk ? 200 : 503);
