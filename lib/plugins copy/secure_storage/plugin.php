<?php

/**
 * Plugin: SecureStorage
 * Provides secure key-value storage using hardware-backed encryption.
 */

/**
 * Store a value securely.
 */
function native_secure_set(string $key, ?string $value): bool {
    $res = native_invoke('SecureStorage.Set', [
        'key' => $key,
        'value' => $value
    ]);
    return $res['success'] ?? false;
}

/**
 * Retrieve a secure value.
 */
function native_secure_get(string $key): ?string {
    $res = native_invoke('SecureStorage.Get', [
        'key' => $key
    ]);
    $val = $res['value'] ?? null;
    return ($val === '' || $val === null) ? null : $val;
}

/**
 * Delete a secure value.
 */
function native_secure_delete(string $key): bool {
    $res = native_invoke('SecureStorage.Delete', [
        'key' => $key
    ]);
    return $res['success'] ?? false;
}
