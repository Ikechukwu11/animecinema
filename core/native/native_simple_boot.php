<?php
require __DIR__ . '/native_helpers.php';
require __DIR__ . '/native_ui.php';
require __DIR__ . '/native_plugins_loader.php';

// Auto-flush Edge UI state at the end of every request cycle
register_shutdown_function(function () {
    native_ui_flush();
});
