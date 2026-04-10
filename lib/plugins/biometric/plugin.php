<?php

/**
 * Plugin: Biometric
 * Provides biometric authentication (Face ID, Fingerprint, etc.)
 */

/**
 * Launch a biometric authentication prompt.
 * Results are delivered via event dispatch.
 */
function native_biometric_prompt(?string $id = null) {
    return native_invoke('Biometric.Prompt', array_filter([
        'id' => $id
    ]));
}
