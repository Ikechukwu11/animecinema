<?php

/**
 * Plugin: Microphone
 * Provides audio recording with full lifecycle control.
 */

/**
 * Start recording audio.
 * Results delivered via event dispatch when stopped.
 */
function native_mic_record(?string $id = null) {
    return native_invoke('Microphone.Start', array_filter([
        'id' => $id
    ]));
}

/**
 * Stop recording audio.
 */
function native_mic_stop() {
    return native_invoke('Microphone.Stop');
}

/**
 * Pause the current recording.
 */
function native_mic_pause() {
    return native_invoke('Microphone.Pause');
}

/**
 * Resume a paused recording.
 */
function native_mic_resume() {
    return native_invoke('Microphone.Resume');
}

/**
 * Get the current recording status: "idle", "recording", or "paused".
 */
function native_mic_status(): string {
    $res = native_invoke('Microphone.GetStatus');
    return $res['status'] ?? 'idle';
}

/**
 * Get the path to the last recorded audio file.
 */
function native_mic_recording(): ?string {
    $res = native_invoke('Microphone.GetRecording');
    $path = $res['path'] ?? '';
    return $path !== '' ? $path : null;
}
