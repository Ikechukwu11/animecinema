<?php
declare(strict_types=1);

/**
 * AnimeCinema API Helpers
 *
 * Provides the REST primitives used by routes/api/*:
 *   - JSON responses / input parsing
 *   - JWT (HS256) issue, verify, resolve, revoke
 *   - Opaque API tokens (30-day TTL by default)
 *   - Session + CSRF bridge for browser clients
 *   - Unified resolver used by the API middleware
 */

/**
 * Send a JSON response and stop execution.
 *
 * Every API response carries X-API-Version so mobile clients can detect
 * breaking changes without parsing the body.
 */
function api_response(mixed $data, int $status = 200): void
{
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        header('X-API-Version: 1');
        header('X-Content-Type-Options: nosniff');
    }

    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function api_input(): array
{
    $json = file_get_contents('php://input');
    $decoded = json_decode($json, true);

    if (is_array($decoded)) {
        return $decoded;
    }

    // Fall back to form-encoded bodies so HTML forms and curl -d work too.
    return $_POST ?: [];
}

function api_error(string $message, int $status = 400, array $extra = []): void
{
    api_response(array_merge([
        'error' => true,
        'message' => $message,
        'status' => $status,
    ], $extra), $status);
}

/**
 * Enforce one of the allowed HTTP methods. Exits with 405 otherwise.
 *
 * @param string|string[] $methods
 */
function api_require_method(string|array $methods): string
{
    $allowed = array_map('strtoupper', (array) $methods);
    $current = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if (!in_array($current, $allowed, true)) {
        if (!headers_sent()) {
            header('Allow: ' . implode(', ', $allowed));
        }
        api_error('Method Not Allowed', 405);
    }

    return $current;
}

/** Read the Bearer token from the request, or null. */
function api_bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if (preg_match('/^Bearer\s+(.+)$/i', trim($header), $m) === 1) {
        return trim($m[1]);
    }

    return null;
}

// --- JWT Flow ---

function api_jwt_sign(array $payload, string $guard = 'user'): string
{
    $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
    $payload['iat'] = time();
    $payload['exp'] = time() + (int) env('JWT_TTL', 3600);
    $payload['guard'] = $guard;
    $payload = json_encode($payload);

    $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
    $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
    $signature = hash_hmac('sha256', $base64UrlHeader . '.' . $base64UrlPayload, env('APP_KEY', 'secret'), true);
    $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

    return $base64UrlHeader . '.' . $base64UrlPayload . '.' . $base64UrlSignature;
}

function api_jwt_verify(string $token): ?array
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return null;
    }

    [$header64, $payload64, $sig64] = $parts;

    $expectedSig = hash_hmac('sha256', $header64 . '.' . $payload64, env('APP_KEY', 'secret'), true);
    $expectedSig64 = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($expectedSig));

    if (!hash_equals($expectedSig64, $sig64)) {
        return null;
    }

    $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $payload64)), true);
    if (!$payload || !isset($payload['exp']) || $payload['exp'] < time()) {
        return null;
    }

    return $payload;
}

function api_jwt_resolve(string $token, string $expected_guard = 'user'): ?array
{
    $payload = api_jwt_verify($token);
    if (!$payload || !isset($payload['sub'])) {
        return null;
    }

    $guard = $payload['guard'] ?? 'user';
    if ($guard !== $expected_guard) {
        return null;
    }

    // Check blacklist
    $hash = hash('sha256', $token);
    $blacklisted = db_query("SELECT id FROM jwt_blacklist WHERE token_hash = ? LIMIT 1", [$hash])->fetch();
    if ($blacklisted) {
        return null;
    }

    $authConfig = config('auth.guards.' . $guard);
    if (!$authConfig) {
        return null;
    }
    load_files([$authConfig['model']]);

    return call_user_func($authConfig['by_id'], (int) $payload['sub']);
}

function api_jwt_revoke(string $token): void
{
    $payload = api_jwt_verify($token);
    if ($payload && isset($payload['exp'])) {
        $hash = hash('sha256', $token);
        try {
            db_query(
                "INSERT INTO jwt_blacklist (token_hash, expires_at) VALUES (?, datetime(?, 'unixepoch'))",
                [$hash, $payload['exp']]
            );
        } catch (Exception $e) {
            // Ignore duplicate inserts
        }
    }
}

function api_token_looks_like_jwt(string $token): bool
{
    return substr_count($token, '.') === 2;
}

// --- Opaque Token Flow ---

function api_opaque_token_create(int $userId, string $name = 'mobile', string $guard = 'user', ?int $ttlSeconds = null): string
{
    $plainTextToken = bin2hex(random_bytes(32)); // 64 hex chars
    $ttlSeconds = $ttlSeconds ?? (int) env('API_TOKEN_TTL', 60 * 60 * 24 * 30); // 30 days
    $expiresAt = date('Y-m-d H:i:s', time() + max(60, $ttlSeconds));

    db_query(
        "INSERT INTO api_tokens (user_id, name, token, guard, expires_at) VALUES (?, ?, ?, ?, ?)",
        [$userId, $name, $plainTextToken, $guard, $expiresAt]
    );

    return $plainTextToken;
}

function api_opaque_token_resolve(string $token, string $expected_guard = 'user'): ?array
{
    $tokenRow = db_query(
        "SELECT user_id, expires_at, guard FROM api_tokens WHERE token = ? LIMIT 1",
        [$token]
    )->fetch();

    if (!$tokenRow) {
        return null;
    }

    $guard = $tokenRow['guard'] ?? 'user';
    if ($guard !== $expected_guard) {
        return null;
    }

    if (!empty($tokenRow['expires_at']) && strtotime($tokenRow['expires_at']) < time()) {
        return null; // Token expired
    }

    db_query("UPDATE api_tokens SET last_used_at = CURRENT_TIMESTAMP WHERE token = ?", [$token]);

    $authConfig = config('auth.guards.' . $guard);
    if (!$authConfig) {
        return null;
    }
    load_files([$authConfig['model']]);

    return call_user_func($authConfig['by_id'], (int) $tokenRow['user_id']);
}

function api_opaque_token_revoke(string $token): void
{
    db_query("DELETE FROM api_tokens WHERE token = ?", [$token]);
}

/** Revoke every token belonging to a user (e.g. after a password change). */
function api_opaque_token_revoke_all(int $userId): void
{
    db_query("DELETE FROM api_tokens WHERE user_id = ?", [$userId]);
}

/** List a user's opaque tokens without exposing the token value. */
function api_opaque_token_list(int $userId): array
{
    return db_query(
        "SELECT id, name, guard, expires_at, last_used_at, created_at
         FROM api_tokens WHERE user_id = ? ORDER BY id DESC",
        [$userId]
    )->fetchAll();
}

// --- Cookie/Session Flow ---

function api_csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function api_session_resolve(string $expected_guard = 'user', bool $requireCsrf = true): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['auth'][$expected_guard])) {
        return null;
    }

    if ($requireCsrf) {
        $requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? null;
        $sessionToken = $_SESSION['csrf_token'] ?? null;

        if (!$requestToken || !$sessionToken || !hash_equals($sessionToken, $requestToken)) {
            return null;
        }
    }

    $authConfig = config('auth.guards.' . $expected_guard);
    if (!$authConfig) {
        return null;
    }
    load_files([$authConfig['model']]);

    return call_user_func($authConfig['by_id'], (int) $_SESSION['auth'][$expected_guard]);
}

// --- Unified Resolver ---

function api_get_current_user(string $guard = 'user'): ?array
{
    $user = null;

    // 1. Authorization: Bearer <JWT or opaque token>
    $token = api_bearer_token();
    if ($token !== null) {
        $user = api_token_looks_like_jwt($token)
            ? api_jwt_resolve($token, $guard)
            : api_opaque_token_resolve($token, $guard);
    } else {
        // 2. Cookie/session (CSRF required)
        $user = api_session_resolve($guard);
    }

    // Suspended accounts lose access immediately, even with a valid token.
    if ($user && ($user['status'] ?? 'active') !== 'active') {
        return null;
    }

    return $user;
}

function api_auth_middleware(string $guard = 'user'): array
{
    // The global API middleware (routes/api/_middleware.php) resolves the
    // user once per request and stores it here.
    if (!empty($_SERVER['API_AUTH_USER']) && is_array($_SERVER['API_AUTH_USER'])) {
        return $_SERVER['API_AUTH_USER'];
    }

    $user = api_get_current_user($guard);
    if (!$user) {
        api_error('Unauthorized', 401);
    }

    return $user;
}

// --- JWT Blacklist Maintenance ----------------------------------------------

/**
 * Remove expired JWT entries from the blacklist.
 *
 * @return int Number of rows deleted.
 */
function api_jwt_blacklist_prune(): int
{
    $db = db('default');
    $stmt = $db->prepare("DELETE FROM jwt_blacklist WHERE expires_at < datetime('now')");
    $stmt->execute();
    return (int) ($stmt->rowCount() ?? 0);
}

/**
 * Prune the JWT blacklist only when it grows beyond a threshold.
 *
 * @return int Number of rows deleted (0 when not pruning).
 */
function api_jwt_blacklist_prune_if_large(int $maxRows = 10000): int
{
    $db = db('default');
    $count = (int) $db->query("SELECT COUNT(*) FROM jwt_blacklist")->fetchColumn();
    if ($count > $maxRows) {
        return api_jwt_blacklist_prune();
    }
    return 0;
}
