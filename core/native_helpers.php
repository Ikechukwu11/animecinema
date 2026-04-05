<?php
/**
 * Procedural Wrappers for NativePHP Mobile Air
 * Overrides Laravel Facades by directly using the injected `nativephp_call` C-binding.
 */

function is_native_mobile(): bool {
    return isset($_SERVER['NATIVEPHP_RUNNING']) && $_SERVER['NATIVEPHP_RUNNING'] === 'true';
}

function native_invoke(string $action, array $payload = []) {
    if (!is_native_mobile() || !function_exists('nativephp_call')) {
        return false;
    }
    
    // Using the statically-linked C-Bridge function
    if (function_exists('nativephp_can') && !nativephp_can($action)) {
        return false; // Function unavailable on device
    }

    $jsonResponse = nativephp_call($action, json_encode($payload));
    
    if (!$jsonResponse) return true; // Successfully executed without return data

    return json_decode($jsonResponse, true);
}


// ==============================================================================
// HARDWARE PROCEDURAL ACTIONS
// ==============================================================================

/**
 * Triggers a device vibration.
 */
function native_sys_vibrate(int $durationMs = 500) {
    return native_invoke('Haptics.Vibrate', ['duration' => $durationMs]);
}

/**
 * Shows a native OS Alert Dialog.
 */
function native_sys_alert(string $title, string $message, array $buttons = [], ?string $eventClass = null) {
    return native_invoke('Dialog.Alert', [
        'title' => $title,
        'message' => $message,
        'buttons' => empty($buttons) ? ['OK'] : $buttons,
        'id' => uniqid(),
        'event' => $eventClass
    ]);
}

/**
 * Saves a secure key to the OS Keychain / Keystore
 */
function native_secure_set(string $key, string $value) {
    return native_invoke('SecureStorage.Set', ['key' => $key, 'value' => $value]);
}

/**
 * Retrieves a secure key from the OS Keychain / Keystore
 */
function native_secure_get(string $key) {
    $result = native_invoke('SecureStorage.Get', ['key' => $key]);
    return $result['value'] ?? null;
}

/**
 * Opens a URL in the external native OS internet browser
 */
function native_browser_open(string $url) {
    return native_invoke('Browser.OpenUrl', ['url' => $url]);
}

/**
 * Check if the device is currently online
 */
function native_network_online(): bool {
    $res = native_invoke('Network.IsOnline');
    return $res['isOnline'] ?? true;
}
