<?php

/**
 * m CLI - Native Plugin Management
 */

/**
 * Compiles plugins: syncs manifestations, permissions, and native code.
 */
function compile_plugins() {
    echo "=== Compiling Native Plugins ===\n";
    $root = realpath(__DIR__ . '/../../../');
    $pluginsDir = $root . '/lib/plugins';
    $androidDir = $root . '/native/android';
    $packageName = m_env('MOBILE_APP_ID', 'com.phplite.mobile');
    $packagePath = str_replace('.', '/', $packageName);

    if (!is_dir($pluginsDir)) {
        echo "No plugins found in lib/plugins.\n";
        return;
    }

    $manifestPath = $androidDir . '/app/src/main/AndroidManifest.xml';
    $registrationPath = $androidDir . "/app/src/main/java/{$packagePath}/bridge/plugins/PluginBridgeFunctionRegistration.kt";

    if (!file_exists($manifestPath)) {
        echo "Warning: Android project not found. Run 'php m install' first.\n";
        return;
    }

    $permissionsToAdd = [];
    $dependenciesToAdd = [];
    $bridgeFunctions = [];
    $allBridgeFunctions = []; // For duplicate detection

    $imports = [];
    $registrations = [];

    // 1. Scan Plugins
    $dir = new DirectoryIterator($pluginsDir);
    foreach ($dir as $fileinfo) {
        if ($fileinfo->isDir() && !$fileinfo->isDot()) {
            $pluginName = $fileinfo->getFilename();
            $confFile = $pluginsDir . '/' . $pluginName . '/plugin.json';
            
            if (file_exists($confFile)) {
                $conf = json_decode(file_get_contents($confFile), true);
                if (!$conf) continue;

                $pluginAndroidDir = $pluginsDir . '/' . $pluginName . '/android';
                $hasKotlin = false;
                if (is_dir($pluginAndroidDir)) {
                    $ktSearch = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pluginAndroidDir));
                    foreach ($ktSearch as $kt) {
                        if ($kt->isFile() && $kt->getExtension() === 'kt') {
                            $hasKotlin = true;
                            break;
                        }
                    }
                }

                if (!$hasKotlin) {
                    echo "Skipping native sync for plugin: $pluginName (No Kotlin source found)\n";
                    continue;
                }

                echo "Processing plugin: " . ($conf['name'] ?? $pluginName) . "\n";
                
                // Collect permissions
                if (!empty($conf['permissions'])) {
                    $permissionsToAdd = array_unique(array_merge($permissionsToAdd, $conf['permissions']));
                }

                // Collect dependencies
                if (!empty($conf['dependencies'])) {
                    $dependenciesToAdd = array_unique(array_merge($dependenciesToAdd, $conf['dependencies']));
                }
                
                // Collect bridge functions and check for duplicates
                if (!empty($conf['bridge']['functions'])) {
                    foreach($conf['bridge']['functions'] as $func) {
                        if (isset($allBridgeFunctions[$func])) {
                            echo "\n[ERROR] Duplicate bridge function registration detected: '$func'\n";
                            echo "Conflict found in plugins: '{$allBridgeFunctions[$func]}' and '$pluginName'\n\n";
                            exit(1);
                        }
                        $allBridgeFunctions[$func] = $pluginName;
                    }
                }

                // Handle Kotlin registration (DYNAMIC NAMESPACE)
                $targetPluginPackage = $packageName . '.plugins.' . $pluginName;
                
                // Convert snake_case to CamelCase for the class name (e.g. secure_storage -> SecureStorageFunctions)
                $domain = str_replace(' ', '', ucwords(str_replace('_', ' ', $pluginName)));
                
                $imports[] = "import {$targetPluginPackage}.{$domain}Functions";
                
                if (!empty($conf['bridge']['functions'])) {
                    foreach ($conf['bridge']['functions'] as $bridgeFunc) {
                        $parts = explode('.', $bridgeFunc);
                        $method = end($parts);
                        $registrations[] = "    registry.register(\"$bridgeFunc\", {$domain}Functions.{$method}(activity))";
                    }
                }

                // Sync Kotlin files with DEEP REWRITING
                $rii = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($pluginAndroidDir, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::SELF_FIRST
                );
                foreach ($rii as $ktFile) {
                    if ($ktFile->isFile() && $ktFile->getExtension() === 'kt') {
                        $content = file_get_contents($ktFile->getPathname());
                        
                        // 1. Detect and Replace Package Header
                        $sourcePackage = $conf['bridge']['kotlin_namespace'] ?? "com.nativephp." . $pluginName;
                        if (preg_match('/package\s+([\w\.]+)/', $content, $matches)) {
                            $sourcePackage = $matches[1];
                        }
                        $content = str_replace("package $sourcePackage", "package $targetPluginPackage", $content);

                        // 2. DEEP SYNC: Replace Core Bridge Imports (com.nativephp.mobile -> Project APP_ID)
                        $content = str_replace("com.nativephp.mobile", $packageName, $content);

                        $ktPackagePath = str_replace('.', '/', $targetPluginPackage);
                        $targetDir = $androidDir . "/app/src/main/java/{$ktPackagePath}";
                        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
                        
                        file_put_contents($targetDir . '/' . $ktFile->getFilename(), $content);
                        echo "  -> Deep Synced & Rewritten " . $ktFile->getFilename() . " into $targetPluginPackage\n";
                    }
                }
            }
        }
    }

    // 2. Inject Permissions into Manifest
    if (!empty($permissionsToAdd)) {
        echo "Injecting permissions into Manifest...\n";
        $manifest = file_get_contents($manifestPath);
        foreach ($permissionsToAdd as $perm) {
            if (!str_contains($manifest, $perm)) {
                $manifest = preg_replace(
                    '/(<manifest[^>]*>)/',
                    "$1\n    <uses-permission android:name=\"$perm\" />",
                    $manifest
                );
                echo "  + Added $perm\n";
            }
        }
        file_put_contents($manifestPath, $manifest);
    }

    // 2b. Inject Dependencies into build.gradle.kts
    if (!empty($dependenciesToAdd)) {
        echo "Injecting dependencies into build.gradle.kts...\n";
        $gradlePath = $androidDir . '/app/build.gradle.kts';
        if (file_exists($gradlePath)) {
            $gradle = file_get_contents($gradlePath);
            $modified = false;
            foreach ($dependenciesToAdd as $dep) {
                // Check if already present in any form (implementation, api, etc.)
                if (!str_contains($gradle, $dep)) {
                    // Find the dependencies block and append
                    // Using a simple regex to find the end of dependencies { ... }
                    $gradle = preg_replace(
                        '/(dependencies\s*\{)/',
                        "$1\n    implementation(\"$dep\")",
                        $gradle
                    );
                    echo "  + Added dependency: $dep\n";
                    $modified = true;
                }
            }
            if ($modified) file_put_contents($gradlePath, $gradle);
        } else {
            echo "Warning: build.gradle.kts not found at $gradlePath\n";
        }
    }

    // 3. Update Bridge Registration
    echo "Updating Bridge Registry...\n";
    
    // Core Bridge Imports (using project package)
    $coreImports = [
        "import androidx.fragment.app.FragmentActivity",
        "import android.content.Context",
        "import {$packageName}.bridge.BridgeFunctionRegistry"
    ];
    
    $allImports = array_unique(array_merge($coreImports, $imports));
    sort($allImports);
    $importLines = implode("\n", $allImports);
    $regLines = implode("\n", $registrations);

    $ktTemplate = <<<KOTLIN
package {$packageName}.bridge.plugins

{$importLines}

// AUTO-GENERATED FILE - DO NOT EDIT
// Generated via 'php m plugins'

fun registerPluginBridgeFunctions(activity: FragmentActivity, context: Context) {
    val registry = BridgeFunctionRegistry.shared

{$regLines}
}

fun registerContextOnlyBridgeFunctions(context: Context) {
    val registry = BridgeFunctionRegistry.shared
}
KOTLIN;

    file_put_contents($registrationPath, $ktTemplate);
    echo "  + Bridge registration updated.\n";
    
    echo "Native plugins compiled successfully.\n";
}

/**
 * Lists all installed plugins and their bridge methods.
 */
function list_plugins() {
    $root = realpath(__DIR__ . '/../../../');
    $pluginsDir = $root . '/lib/plugins';

    if (!is_dir($pluginsDir)) {
        echo "No plugins directory found.\n";
        return;
    }

    echo "\n=== Installed Native Plugins ===\n";
    echo str_pad("NAME", 15) . " | " . "METHODS\n";
    echo str_repeat("-", 40) . "\n";

    $dir = new DirectoryIterator($pluginsDir);
    foreach ($dir as $fileinfo) {
        if ($fileinfo->isDir() && !$fileinfo->isDot()) {
            $pluginName = $fileinfo->getFilename();
            $confFile = $pluginsDir . '/' . $pluginName . '/plugin.json';
            
            if (file_exists($confFile)) {
                $conf = json_decode(file_get_contents($confFile), true);
                if (!$conf) continue;

                $methods = !empty($conf['bridge']['functions']) ? implode(", ", $conf['bridge']['functions']) : "None";
                echo str_pad($pluginName, 15) . " | " . $methods . "\n";
            }
        }
    }
    echo "\n";
}

/**
 * Scaffolds a new native plugin.
 */
function create_plugin($name) {
    $root = realpath(__DIR__ . '/../../../');
    $pluginDir = $root . '/lib/plugins/' . strtolower($name);

    if (is_dir($pluginDir)) {
        die("Error: Plugin '$name' already exists.\n");
    }

    echo "Creating plugin '$name'...\n";
    mkdir($pluginDir, 0777, true);
    mkdir($pluginDir . '/android', 0777, true);

    // 1. plugin.json
    $json = [
        'name' => strtolower($name),
        'description' => "Native functionality for " . ucfirst($name),
        'permissions' => [],
        'bridge' => [
            'kotlin_namespace' => "com.nativephp." . strtolower($name),
            'functions' => [
                ucfirst($name) . ".ExampleAction"
            ]
        ]
    ];
    file_put_contents($pluginDir . '/plugin.json', json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    // 2. plugin.php
    $domain = ucfirst($name);
    $php = <<<PHP
<?php

/**
 * Plugin: {$domain}
 */

/**
 * Example procedural action
 */
function native_{$name}_example() {
    return native_invoke('{$domain}.ExampleAction', []);
}
PHP;
    file_put_contents($pluginDir . '/plugin.php', $php);

    // 3. Kotlin Placeholder
    $kt = <<<KOTLIN
package com.nativephp.{$name}

import android.content.Context
import com.nativephp.mobile.bridge.BridgeFunction

object {$domain}Functions {
    class ExampleAction(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            return mapOf("success" to true)
        }
    }
}
KOTLIN;
    file_put_contents($pluginDir . "/android/{$domain}Functions.kt", $kt);

    echo "Plugin '$name' scaffolded successfully at lib/plugins/$name/\n";
    echo "Run 'php m plugins' to register it.\n";
}
