<?php
/**
 * Procedural Wrappers for NativePHP Mobile Air
 * Overrides Laravel Facades by directly using the injected `nativephp_call` C-binding.
 */

function is_native_mobile(): bool {
    return isset($_SERVER['NATIVEPHP_RUNNING']) && $_SERVER['NATIVEPHP_RUNNING'] === 'true';
}

/**
 * Core Bridge Invocation
 * The absolute primitive for talking to the native side.
 */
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
