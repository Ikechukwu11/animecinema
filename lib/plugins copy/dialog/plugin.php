<?php

/**
 * Plugin: Dialog
 * Provides native OS notifications and choice dialogs.
 */

/**
 * Shows a native OS Toast notification.
 */
function native_dialog_toast(string $message, string $duration = 'long') {
    return native_invoke('Dialog.Toast', [
        'message' => $message,
        'duration' => $duration
    ]);
}

/**
 * Shows a native OS Alert Dialog.
 */
function native_dialog_alert(string $title, string $message, array $buttons = [], ?string $eventClass = null) {
    return native_invoke('Dialog.Alert', [
        'title' => $title,
        'message' => $message,
        'buttons' => empty($buttons) ? ['OK'] : $buttons,
        'id' => uniqid('alert_'),
        'event' => $eventClass
    ]);
}
