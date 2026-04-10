#!/usr/bin/env php
<?php

/**
 * PhpLite Mobile CLI (Modular Version)
 * Dispatcher for native build, install, and plugin management.
 */

// Load Modules
require_once __DIR__ . '/core/native/m/helpers.php';
require_once __DIR__ . '/core/native/m/assets.php';
require_once __DIR__ . '/core/native/m/plugins.php';

$command = $argv[1] ?? 'help';

switch ($command) {

    case 'install':
        $packageName = $argv[2] ?? m_env('MOBILE_APP_ID', 'com.phplite.mobile');
        $appName = $argv[3] ?? m_env('APP_NAME', 'PhpLite Mobile');

        echo "=== Installing Mobile Project ===\n";
        echo "Package Name: $packageName\n";
        echo "App Name: $appName\n";

        $targetDir = realpath(__DIR__) . '/native/android';

        if (is_dir($targetDir)) {
            echo "Removing existing Android project...\n";
            recursive_delete($targetDir);
        }
        mkdir($targetDir, 0777, true);

        $sourceDir = realpath(__DIR__) . '/lib/mobile/resources/android';
        if (!is_dir($sourceDir)) die("Error: Skeleton not found at lib/mobile/resources/android\n");

        // 1. Download PHP Binaries
        echo "Fetching NativePHP precompiled binaries manifest...\n";
        $manifestJson = @file_get_contents("https://bin.nativephp.com/main/versions.json");
        if ($manifestJson) {
            $manifest = json_decode($manifestJson, true);
            $phpVersion = '8.4';
            $binUrl = '';
            if (isset($manifest['versions'][$phpVersion]['android'])) {
                foreach ($manifest['versions'][$phpVersion]['android'] as $url) {
                    if (!str_contains($url, '-icu.')) {
                        $binUrl = $url;
                        break;
                    }
                }
            }
            if ($binUrl) {
                echo "Downloading PHP binaries...\n";
                $zipFile = realpath(__DIR__) . '/nativephp-bin.zip';
                file_put_contents($zipFile, fopen($binUrl, 'r'));
                $zip = new ZipArchive();
                if ($zip->open($zipFile) === TRUE) {
                    $zip->extractTo($sourceDir . '/app/src/main');
                    $zip->close();
                    unlink($zipFile);
                    echo "Extracted staticLibs securely!\n";
                }
            }
        }

        // 2. Clone Skeleton
        echo "Cloning Java skeleton...\n";
        recursive_copy($sourceDir, $targetDir);

        // 3. Rename Package Names
        echo "Replacing namespace strings (com.nativephp.mobile -> $packageName) ...\n";
        replace_package_name($targetDir, 'com.nativephp.mobile', $packageName);

        // 4. Configure App Name in xml
        echo "Injecting App Name into strings.xml...\n";
        $stringsXml = $targetDir . '/app/src/main/res/values/strings.xml';
        if (file_exists($stringsXml)) {
            $content = preg_replace(
                '/<string name="app_name">.*?<\/string>/',
                '<string name="app_name">' . htmlspecialchars($appName) . '</string>',
                file_get_contents($stringsXml)
            );
            file_put_contents($stringsXml, $content);
        }

        echo "Updating AndroidManifest.xml labels...\n";
        $manifestXml = $targetDir . '/app/src/main/AndroidManifest.xml';
        if (file_exists($manifestXml)) {
            $content = file_get_contents($manifestXml);
            $content = preg_replace(
                '/android:label="[^"]*"/',
                'android:label="' . htmlspecialchars($appName) . '"',
                $content
            );
            file_put_contents($manifestXml, $content);
        }

        // 5. Generate Icons
        generate_assets($appName);

        // 6. Compile Plugins (Initial Sync)
        compile_plugins();

        echo "\nMobile Initialized Successfully!\n";
        break;

    case 'build':
        echo "=== Building Mobile App ===\n";

        // AUTO-COMPILE PLUGINS ON BUILD
        compile_plugins();

        $targetAssets = realpath(__DIR__) . '/native/android/app/src/main/assets';
        if (!is_dir($targetAssets)) die("Error: Run 'php m install' first.\n");

        echo "Generating bundle_meta.json...\n";
        $bundleMeta = json_encode([
            'version' => m_env('NATIVEPHP_APP_VERSION', date('Ymd-His')),
            'bifrost_app_id' => m_env('BIFROST_APP_ID', null),
            'runtime_mode' => m_env('RUNTIME_MODE', 'classic')
        ], JSON_PRETTY_PRINT);
        file_put_contents($targetAssets . "/bundle_meta.json", $bundleMeta);

        echo "Bundling SPA Source into laravel_bundle.zip...\n";
        $zipFile = $targetAssets . "/laravel_bundle.zip";
        if (file_exists($zipFile)) unlink($zipFile);

        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE) !== TRUE) die("Cannot open <$zipFile>\n");

        $basePath = realpath(__DIR__);
        $excludes = [
            'native/', 'lib/mobile/resources/', '.git', '*.zip', '*.sqlite',
            'android-bin/', 'includes/', 'lib/js/', 'lib/mobile/', 'lib/spa/', 
            'lib/phpmailer/', 'lib/tailwind/', 'logs/errors.txt', '.gitignore'
        ];

        $rii = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($basePath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($rii as $file) {
            $filePath = $file->getPathname();
            $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', str_replace($basePath . DIRECTORY_SEPARATOR, '', $filePath));
            
            // 1. Check strict exclusion list
            $skip = false;
            foreach ($excludes as $pattern) {
                if (substr($pattern, -1) === '/') {
                    if (strpos($relativePath . '/', $pattern) === 0) {
                        $skip = true;
                        break;
                    }
                } else if (fnmatch($pattern, $relativePath)) {
                    $skip = true;
                    break;
                }
            }
            if ($skip) continue;

            // 2. ROOT STRICTNESS: Only allow specific files in the root
            if (strpos($relativePath, '/') === false) {
                $allowedRoot = ['k', 'm', '.env', '.htaccess', 'index.php'];
                // Check if it's a bootstrap file or in allowed list
                $isBootstrap = strpos($relativePath, 'boot') === 0;
                if (!$isBootstrap && !in_array($relativePath, $allowedRoot)) {
                    continue;
                }
            }

            // 3. Skip storage/cache content
            if (strpos($relativePath, 'storage/cache/') === 0) continue;

            if ($file->isDir()) {
                $zip->addEmptyDir($relativePath);
            } else {
                $zip->addFile($filePath, $relativePath);
            }
        }
        $zip->close();
        echo "SPA completely bundled!\n";

        echo "Compiling via Gradle (assembleDebug)... Please wait.\n";
        $gradlew = PHP_OS_FAMILY === 'Windows' ? 'gradlew.bat' : './gradlew';
        $pwd = getcwd();
        chdir(realpath(__DIR__) . '/native/android');
        passthru("$gradlew assembleDebug", $retVar);
        chdir($pwd);

        if ($retVar !== 0) die("Gradle Build Failed!\n");
        echo "Mobile Build Completed!\n";

        if (in_array('--launch', $argv)) {
            passthru("php m launch");
        }
        break;

    case 'launch':
        echo "=== Launching to USB Debug Device / Emulator ===\n";
        $packageName = $argv[2] ?? m_env('MOBILE_APP_ID', 'com.phplite.mobile');

        $apkPath = realpath(__DIR__) . '/native/android/app/build/outputs/apk/debug/app-debug.apk';
        if (!file_exists($apkPath)) die("Error: APK not found at $apkPath. Run 'php m build' first.\n");

        echo "Installing APK to device...\n";
        passthru("adb install -r \"$apkPath\"", $installVar);
        if ($installVar !== 0) die("ADB Installation Failed. Connect a device via USB or boot emulator.\n");

        echo "Launching $packageName ...\n";
        passthru("adb shell am start -n $packageName/$packageName.ui.MainActivity", $launchVar);
        if ($launchVar !== 0) die("Launch intent failed.\n");

        echo "Activity Jumpstarted.\n";
        break;

    case 'assets':
        $appName = $argv[2] ?? m_env('APP_NAME', 'PhpLite Mobile');
        generate_assets($appName);
        break;

    case 'plugins':
        compile_plugins();
        break;

    case 'plugins:list':
        list_plugins();
        break;

    case 'plugins:create':
        $name = $argv[2] ?? null;
        if (!$name) die("Usage: php m plugins:create [name]\n");
        create_plugin($name);
        break;

    default:
        echo "PhpLite Mobile CLI\n";
        echo "------------------\n";
        echo "  php m install [com.my.app] [\"My App\"]  - Scaffold Android codebase\n";
        echo "  php m build [--launch]               - Build Android APK (Auto-syncs plugins)\n";
        echo "  php m launch [com.my.app]            - Installs latest APK to ADB device\n";
        echo "  php m assets [\"My App\"]                - Create webp icons off icon.png\n";
        echo "  php m plugins                        - Sync native plugins manually\n";
        echo "  php m plugins:list                   - List installed plugins and bridge methods\n";
        echo "  php m plugins:create [name]          - Scaffold a new native plugin\n";
        break;
}
