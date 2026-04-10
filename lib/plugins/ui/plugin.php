<?php

/**
 * Plugin: UI
 * Provides native OS interface controls (StatusBar, Navigation, etc.)
 */

/**
 * Dynamically set the Android Status Bar color and icon style.
 */
function native_ui_set_statusbar(string $color, string $style = 'auto', bool $overlay = true) {
    return native_invoke('App.SetStatusBar', [
        'color' => $color,
        'style' => $style,
        'overlay' => $overlay
    ]);
}
