<?php

/**
 * Procedural Native Plugin Loader
 * Automatically discovers and loads plugins from the lib/plugins directory.
 */

function native_plugins_load_all() {
    $pluginsDir = __DIR__ . '/../../lib/plugins';
    
    if (!is_dir($pluginsDir)) {
        return;
    }

    $iterator = new DirectoryIterator($pluginsDir);
    foreach ($iterator as $fileinfo) {
        if ($fileinfo->isDir() && !$fileinfo->isDot()) {
            $pluginName = $fileinfo->getFilename();
            $pluginFile = $pluginsDir . '/' . $pluginName . '/plugin.php';
            
            if (file_exists($pluginFile)) {
                require_once $pluginFile;
            }
        }
    }
}

// Execute discovery
native_plugins_load_all();
