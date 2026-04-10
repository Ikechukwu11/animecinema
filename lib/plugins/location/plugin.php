<?php

/**
 * Plugin: Location
 * Provides access to device geolocation.
 */

/**
 * Request the current GPS location.
 * Results delivered via event dispatch.
 */
function native_location_get(bool $fineAccuracy = false, ?string $id = null) {
    return native_invoke('Geolocation.GetCurrentPosition', array_filter([
        'fineAccuracy' => $fineAccuracy,
        'id' => $id
    ]));
}

/**
 * Check current location permissions status.
 */
function native_location_check_permissions() {
    return native_invoke('Geolocation.CheckPermissions');
}

/**
 * Request location permissions from the user.
 */
function native_location_request_permissions() {
    return native_invoke('Geolocation.RequestPermissions');
}
