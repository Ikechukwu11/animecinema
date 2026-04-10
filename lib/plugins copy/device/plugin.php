<?php

/**
 * Plugin: Device
 * Provides access to device-specific hardware and information.
 */

/**
 * Triggers a device vibration or haptic feedback.
 */
function native_device_vibrate(int $durationMs = 500) {
    return native_invoke('Haptics.Vibrate', ['duration' => $durationMs]);
}

/**
 * Triggers a standard haptic impact (Light, Medium, Heavy).
 */
function native_device_haptic(string $style = 'medium') {
    return native_invoke('Haptics.Impact', ['style' => strtolower($style)]);
}

/**
 * Check if the device is currently online
 */
function native_device_online(): bool {
    $res = native_invoke('Network.IsOnline');
    return $res['isOnline'] ?? true;
}

/**
 * Get device hardware identifier
 */
function native_device_id() {
    $res = native_invoke('Device.GetId');
    return $res['id'] ?? null;
}

/**
 * Get device system info
 */
function native_device_info() {
    $res = native_invoke('Device.GetInfo');
    return $res['info'] ?? null;
}

/**
 * Get battery status
 */
function native_device_battery() {
    $res = native_invoke('Device.GetBatteryInfo');
    return $res['info'] ?? null;
}

/**
 * Get detailed network status
 */
function native_network_status(): ?array {
    return native_invoke('Network.Status');
}

/**
 * Toggle device flashlight
 */
function native_device_flashlight() {
    return native_invoke('Device.ToggleFlashlight');
}

/**
 * Open app settings screen
 */
function native_system_app_settings() {
    return native_invoke('System.OpenAppSettings');
}
