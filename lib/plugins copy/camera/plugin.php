<?php

/**
 * Plugin: Camera
 * Provides camera photo capture, video recording, and gallery media picker.
 */

/**
 * Capture a photo using the device camera.
 * Results delivered via event dispatch.
 */
function native_camera_photo(?string $id = null) {
    return native_invoke('Camera.GetPhoto', array_filter([
        'id' => $id
    ]));
}

/**
 * Record a video using the device camera.
 */
function native_camera_video(?int $maxDuration = null, ?string $id = null) {
    return native_invoke('Camera.RecordVideo', array_filter([
        'maxDuration' => $maxDuration,
        'id' => $id
    ]));
}

/**
 * Pick media from the device gallery.
 */
function native_camera_pick(string $mediaType = 'all', bool $multiple = false, int $maxItems = 10, ?string $id = null) {
    return native_invoke('Camera.PickMedia', [
        'mediaType' => $mediaType,
        'multiple' => $multiple,
        'maxItems' => $maxItems,
        'id' => $id
    ]);
}
