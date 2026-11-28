<?php
declare(strict_types=1);

/**
 * Middleware: routes/api/*
 *
 * API_AUTH_MODE:
 *   - session : cookie/session authentication only
 *   - token   : Bearer-token authentication only
 *   - both    : accept either (default for the mobile + web setup)
 *
 * Public routes bypass authentication and the session origin check.
 * State-changing session requests must be same-origin (or an explicitly
 * allowlisted origin). Bearer-token requests bypass the origin check because
 * native mobile clients have no browser origin.
 */

// -----------------------------------------------------------------------------
// Request details
// -----------------------------------------------------------------------------

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uriPath = is_string($uriPath) ? $uriPath : '/';

if (APP_BASE_URL !== '' && str_starts_with($uriPath, APP_BASE_URL)) {
    $uriPath = substr($uriPath, strlen(APP_BASE_URL)) ?: '/';
}

$uriPath = rtrim($uriPath, '/');
$uriPath = $uriPath === '' ? '/' : $uriPath;

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

$apiAuthMode = strtolower(trim((string) env('API_AUTH_MODE', 'both')));

if (!in_array($apiAuthMode, ['session', 'token', 'both'], true)) {
    error_log('Invalid API_AUTH_MODE configuration.');
    api_error('Server configuration error', 500);
}

// -----------------------------------------------------------------------------
// Public routes
// -----------------------------------------------------------------------------

$publicExact = ['/api'];

$publicPrefixes = [
    '/api/health',
    '/api/docs',
    '/api/manifest',
    '/api/auth/login',
    '/api/auth/register',
    '/api/anime',
];

$isPublic = in_array($uriPath, $publicExact, true);

foreach ($publicPrefixes as $prefix) {
    if ($uriPath === $prefix || str_starts_with($uriPath, $prefix . '/')) {
        $isPublic = true;
        break;
    }
}

// -----------------------------------------------------------------------------
// Authentication
// -----------------------------------------------------------------------------

$user = null;
$usedToken = false;
$bearer = api_bearer_token();

if (!$isPublic && $bearer !== null && in_array($apiAuthMode, ['token', 'both'], true)) {
    $user = api_get_current_user('user');
    if ($user && ($user['status'] ?? 'active') === 'active') {
        $usedToken = true;
    } else {
        $user = null;
    }

    // Do not silently fall back to a session when a supplied token is invalid.
    if (!$user) {
        api_error('Invalid or expired token', 401);
    }
}

if (!$isPublic && !$user && $bearer === null && in_array($apiAuthMode, ['session', 'both'], true)) {
    if (auth_check('user')) {
        $sessionUser = auth_user('user');
        if ($sessionUser && ($sessionUser['status'] ?? 'active') === 'active') {
            $user = $sessionUser;
        }
    }
}

// -----------------------------------------------------------------------------
// Authentication gate
// -----------------------------------------------------------------------------

if (!$isPublic && !$user) {
    api_error('Unauthorized', 401);
}

// -----------------------------------------------------------------------------
// Same-origin protection for session-authenticated writes
// -----------------------------------------------------------------------------

$isWrite = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);

if (!$isPublic && $isWrite && !$usedToken) {
    $origin = trim($_SERVER['HTTP_ORIGIN'] ?? '');
    $referer = trim($_SERVER['HTTP_REFERER'] ?? '');
    $source = $origin !== '' ? $origin : $referer;

    if ($source === '') {
        api_error('Missing origin header', 403);
    }

    $sourceParts = parse_url($source);
    $sourceScheme = strtolower((string) ($sourceParts['scheme'] ?? ''));
    $sourceHost = strtolower((string) ($sourceParts['host'] ?? ''));
    $sourcePort = $sourceParts['port'] ?? ($sourceScheme === 'https' ? 443 : 80);

    $requestHostHeader = $_SERVER['HTTP_HOST'] ?? '';
    $requestHostParts = parse_url('//' . $requestHostHeader);
    $requestHost = strtolower((string) ($requestHostParts['host'] ?? ''));
    $requestScheme = strtolower((string) (
        $_SERVER['REQUEST_SCHEME']
        ?? (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    ));
    $requestPort = $requestHostParts['port'] ?? ($requestScheme === 'https' ? 443 : 80);

    $isSameOrigin = (
        $sourceHost !== ''
        && $requestHost !== ''
        && in_array($sourceScheme, ['http', 'https'], true)
        && $sourceHost === $requestHost
        && $sourceScheme === $requestScheme
        && $sourcePort === $requestPort
    );

    $configuredOrigins = array_filter(
        array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))),
        static fn($value) => $value !== ''
    );

    $isExplicitlyAllowed = false;
    foreach ($configuredOrigins as $configuredOrigin) {
        if ($configuredOrigin === '*') {
            continue;
        }
        $parts = parse_url($configuredOrigin);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            continue;
        }
        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if ($sourceScheme === $scheme && $sourceHost === $host && $sourcePort === $port) {
            $isExplicitlyAllowed = true;
            break;
        }
    }

    if (!$isSameOrigin && !$isExplicitlyAllowed) {
        api_error('Cross-origin request blocked', 403);
    }
}

// -----------------------------------------------------------------------------
// Expose resolved authentication information to downstream route files
// -----------------------------------------------------------------------------

$_SERVER['API_AUTH_USER'] = $user;
$_SERVER['API_AUTH_MODE'] = $apiAuthMode;
$_SERVER['API_AUTH_VIA'] = $usedToken ? 'token' : ($user ? 'session' : 'none');
