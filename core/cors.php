<?php
declare(strict_types=1);

/**
 * core/cors.php
 *
 * CORS middleware.
 *
 * CORS_ALLOWED_ORIGINS examples:
 *   https://app.example.com,https://admin.example.com
 *   http://localhost:3000
 *   *
 *
 * Security:
 * - Only explicitly allowed origins receive reflected CORS headers.
 * - Wildcard access never enables credentials.
 * - OPTIONS preflight is handled before routing/authentication.
 * - Requests without Origin are allowed to continue without CORS headers.
 *   This is normal for native mobile HTTP clients.
 * - CORS is not authentication or authorization.
 */

// -----------------------------------------------------------------------------
// Request details
// -----------------------------------------------------------------------------

$origin = trim($_SERVER['HTTP_ORIGIN'] ?? '');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');

$isOptions = $method === 'OPTIONS';

// Ensure caches distinguish responses based on Origin.
header('Vary: Origin', false);

// -----------------------------------------------------------------------------
// Parse configured allowlist
// -----------------------------------------------------------------------------

$rawAllowed = (string) env('CORS_ALLOWED_ORIGINS', '');

$configuredOrigins = array_filter(
    array_map('trim', explode(',', $rawAllowed)),
    static fn($value) => $value !== ''
);

$allowWildcard = false;
$allowedOrigins = [];

/**
 * Normalize an origin to scheme, hostname and effective port.
 *
 * Origins must not contain a path, query or fragment.
 */
$normalizeOrigin = static function (string $value): ?array {
    $value = trim($value);

    if ($value === '' || str_contains($value, '*')) {
        return null;
    }

    $parts = parse_url($value);

    if (
        !is_array($parts)
        || empty($parts['scheme'])
        || empty($parts['host'])
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['query'])
        || isset($parts['fragment'])
        || (isset($parts['path']) && $parts['path'] !== '')
    ) {
        return null;
    }

    $scheme = strtolower($parts['scheme']);
    $host = strtolower($parts['host']);

    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }

    $port = $parts['port'] ?? (
        $scheme === 'https' ? 443 : 80
    );

    return [
        'scheme' => $scheme,
        'host' => $host,
        'port' => $port,
    ];
};

foreach ($configuredOrigins as $configuredOrigin) {
    if ($configuredOrigin === '*') {
        $allowWildcard = true;
        continue;
    }

    $normalized = $normalizeOrigin($configuredOrigin);

    if ($normalized !== null) {
        $allowedOrigins[] = $normalized;
    }
}

// -----------------------------------------------------------------------------
// Determine whether the request origin is permitted
// -----------------------------------------------------------------------------

$originIsAllowed = false;
$matchedExplicitOrigin = false;

if ($origin !== '') {
    $requestOrigin = $normalizeOrigin($origin);

    // Origin headers should contain only an origin, never a URL path.
    if ($requestOrigin !== null) {
        foreach ($allowedOrigins as $allowedOrigin) {
            if (
                $requestOrigin['scheme'] === $allowedOrigin['scheme']
                && $requestOrigin['host'] === $allowedOrigin['host']
                && $requestOrigin['port'] === $allowedOrigin['port']
            ) {
                $originIsAllowed = true;
                $matchedExplicitOrigin = true;
                break;
            }
        }

        // Wildcard permits non-credentialed cross-origin access.
        if (!$originIsAllowed && $allowWildcard) {
            $originIsAllowed = true;
        }
    }
}

// -----------------------------------------------------------------------------
// CORS response headers
// -----------------------------------------------------------------------------

if ($originIsAllowed) {
    header(
        'Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS',
        true
    );

    header(
        'Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token, X-SPA, X-SPA-ACTION',
        true
    );

    header('Access-Control-Max-Age: 600', true);

    if ($matchedExplicitOrigin) {
        // Only a specifically allowlisted origin receives credential support.
        header('Access-Control-Allow-Origin: ' . $origin, true);
        header('Access-Control-Allow-Credentials: true', true);
    } else {
        // Wildcard access must never be paired with credentials.
        header('Access-Control-Allow-Origin: *', true);
    }
}

// -----------------------------------------------------------------------------
// Preflight handling
// -----------------------------------------------------------------------------

if ($isOptions) {
    // An untrusted origin receives no Access-Control-Allow-Origin header.
    // The browser will reject the cross-origin request.
    http_response_code(204);
    exit;
}

// Continue normal bootstrap/router execution for non-OPTIONS requests.
