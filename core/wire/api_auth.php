<?php

declare(strict_types=1);

/**
 * Helper to read environment variables with optional default.
 */
function env1(string $key, mixed $default = null): mixed
{
    $value = getenv($key);
    if ($value === false) {
        return $default;
    }
    return $value;
}

/**
 * Base64 URL safe encoding (no padding).
 */
function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Base64 URL safe decoding.
 */
function base64url_decode(string $data): string
{
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}

/**
 * Generate a simple JWT‑style token signed with HMAC‑SHA256.
 * Payload must contain at least a "sub" (subject / user id) claim.
 */
function api_generate_token(array $payload): string
{
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $iat = time();
    $exp = $iat + (int)env('API_TOKEN_TTL', 3600);
    $payload = array_merge($payload, ['iat' => $iat, 'exp' => $exp]);

    $headerB64 = base64url_encode(json_encode($header));
    $payloadB64 = base64url_encode(json_encode($payload));
    $secret = env('API_SECRET');
    $signature = hash_hmac('sha256', "$headerB64.$payloadB64", $secret, true);
    $signatureB64 = base64url_encode($signature);
    return "$headerB64.$payloadB64.$signatureB64";
}

/**
 * Verify a JWT‑style token. Returns payload array on success or false on failure.
 */
function api_verify_token(string $token): array|false
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return false;
    }
    [$headerB64, $payloadB64, $signatureB64] = $parts;
    $header = json_decode(base64url_decode($headerB64), true);
    if (!is_array($header) || ($header['alg'] ?? '') !== 'HS256') {
        return false;
    }
    $payload = json_decode(base64url_decode($payloadB64), true);
    if (!is_array($payload)) {
        return false;
    }
    $secret = env('API_SECRET');
    $expectedSig = hash_hmac('sha256', "$headerB64.$payloadB64", $secret, true);
    if (!hash_equals($expectedSig, base64url_decode($signatureB64))) {
        return false;
    }
    // Check expiration
    $now = time();
    if (isset($payload['exp']) && $now > (int)$payload['exp']) {
        return false;
    }
    return $payload;
}

/**
 * Retrieve the current authenticated user based on the Authorization header.
 * Returns user array (without password) or null.
 */
function api_get_current_user(): ?array
{
    // Look for Bearer token in Authorization header
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (str_starts_with($authHeader, 'Bearer ')) {
        $token = substr($authHeader, 7);
    } else {
        // Fallback to query param for simplicity
        $token = $_GET['access_token'] ?? '';
    }
    if (!$token) {
        return null;
    }
    $payload = api_verify_token($token);
    if ($payload === false) {
        return null;
    }
    $userId = $payload['sub'] ?? null;
    if (!$userId) {
        return null;
    }
    $user = model_find('users', $userId);
    if (!$user) {
        return null;
    }
    // Remove sensitive fields
    unset($user['password']);
    return $user;
}
