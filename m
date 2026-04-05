#!/usr/bin/env php
<?php

$command = $argv[1] ?? 'help';

function m_env($key, $default = null) {
    if (!file_exists(__DIR__ . '/.env')) return $default;
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($k, $v) = explode('=', $line, 2);
            if (trim($k) === $key) return trim($v, '"\'');
        }
    }
    return $default;
}

function recursive_copy($src, $dst, $excludes = []) {
    $dir = opendir($src);
    if (!is_dir($dst)) @mkdir($dst, 0777, true);
    while (($file = readdir($dir)) !== false) {
        if (($file != '.') && ($file != '..')) {
            $current = $src . '/' . $file;
            $skip = false;
            foreach ($excludes as $ex) {
                if ($file === $ex) { $skip = true; break; }
            }
            if ($skip) continue;

            if (is_dir($current)) {
                recursive_copy($current, $dst . '/' . $file, $excludes);
            } else {
                copy($current, $dst . '/' . $file);
            }
        }
    }
    closedir($dir);
}

function recursive_delete($dir) {
    if (!is_dir($dir)) return;
    $files = array_diff(scandir($dir), array('.', '..'));
    foreach ($files as $file) {
        (is_dir("$dir/$file")) ? recursive_delete("$dir/$file") : unlink("$dir/$file");
    }
    rmdir($dir);
}

function move_dir_content($src, $dst) {
    $files = scandir($src);
    foreach ($files as $file) {
        if ($file == '.' || $file == '..') continue;
        rename($src . '/' . $file, $dst . '/' . $file);
    }
}

function cleanup_empty_dirs($base, $path) {
    $parts = explode('/', $path);
    while (!empty($parts)) {
        $currentPath = $base . '/' . implode('/', $parts);
        if (is_dir($currentPath) && count(scandir($currentPath)) <= 2) {
            rmdir($currentPath);
        }
        array_pop($parts);
    }
}

function replace_package_name($targetDir, $oldPackage, $newPackage) {
    $filesToProcess = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($targetDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iterator as $item) {
        if ($item->isFile()) {
            $filesToProcess[] = $item->getPathname();
        }
    }
    // Free filesystem locks for Windows
    $iterator = null;
    unset($iterator);

    $oldPath = str_replace('.', '/', $oldPackage);
    $newPath = str_replace('.', '/', $newPackage);

    foreach ($filesToProcess as $pathname) {
        $extension = pathinfo($pathname, PATHINFO_EXTENSION);
        if (in_array(strtolower($extension), ['xml', 'gradle', 'java', 'kt', 'kts', 'pro', 'c', 'cpp', 'h'])) {
            $content = file_get_contents($pathname);
            $modified = false;
            if (strpos($content, $oldPackage) !== false) {
                $content = str_replace($oldPackage, $newPackage, $content);
                $modified = true;
            }
            if (strpos($content, $oldPath) !== false) {
                $content = str_replace($oldPath, $newPath, $content);
                $modified = true;
            }
            if ($modified) file_put_contents($pathname, $content);
        }
    }

    $srcDirs = [
        $targetDir . '/app/src/main/java',
        $targetDir . '/app/src/main/kotlin',
        $targetDir . '/app/src/androidTest/java',
        $targetDir . '/app/src/test/java'
    ];

    foreach ($srcDirs as $srcBase) {
        $oldDir = $srcBase . '/' . $oldPath;
        $newDir = $srcBase . '/' . $newPath;
        if (is_dir($oldDir) && rtrim($oldDir, '/') !== rtrim($newDir, '/')) {
            recursive_copy($oldDir, $newDir);
            recursive_delete($oldDir);
            cleanup_empty_dirs($srcBase, $oldPath);
        }
    }
}

function generate_assets($appName) {
    if (!extension_loaded('gd')) {
        echo "Warning: GD extension not loaded. Skipping asset generation.\n";
        return;
    }
    
    $rootPath = realpath(__DIR__);
    $androidPath = $rootPath . '/native/android';
    if (!is_dir($androidPath)) {
        echo "Error: native/android not found. Install first.\n";
        return;
    }

    echo "Generating mobile assets for '$appName'...\n";

    $iconSource = $rootPath . '/icon.png';
    $useSource = file_exists($iconSource);

    $sizes = [
        'mipmap-mdpi' => 48, 'mipmap-hdpi' => 72,
        'mipmap-xhdpi' => 96, 'mipmap-xxhdpi' => 144, 'mipmap-xxxhdpi' => 192,
    ];

    foreach ($sizes as $folder => $size) {
        $targetDir = $androidPath . "/app/src/main/res/$folder";
        if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

        $targetFile = "$targetDir/ic_launcher.webp";
        $targetRound = "$targetDir/ic_launcher_round.webp";
        $targetForeground = "$targetDir/ic_launcher_foreground.webp";

        if (file_exists("$targetDir/ic_launcher.png")) unlink("$targetDir/ic_launcher.png");
        if (file_exists("$targetDir/ic_launcher_round.png")) unlink("$targetDir/ic_launcher_round.png");
        if (file_exists("$targetDir/ic_launcher_foreground.png")) unlink("$targetDir/ic_launcher_foreground.png");

        if ($useSource) {
            resize_image($iconSource, $targetFile, $size, $size);
            resize_image($iconSource, $targetRound, $size, $size);
            resize_image($iconSource, $targetForeground, $size, $size);
        } else {
            create_placeholder_icon($appName, $targetFile, $size, false);
            create_placeholder_icon($appName, $targetRound, $size, true);
            create_placeholder_icon($appName, $targetForeground, $size, false);
        }
    }

    // Splash
    $splashSource = $rootPath . '/splash.png';
    $targetDir = $androidPath . '/app/src/main/res/drawable';
    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
    $targetFile = "$targetDir/splash.webp";
    if (file_exists("$targetDir/splash.png")) unlink("$targetDir/splash.png");

    if (file_exists($splashSource)) {
        resize_image($splashSource, $targetFile, 1080, 1920, true);
    } else {
        create_placeholder_splash($appName, $targetFile);
    }
    
    echo "Assets generated successfully.\n";
}

function resize_image($source, $dest, $w, $h, $keepAspect = false) {
    if (!file_exists($source)) return;
    $info = getimagesize($source);
    if (!$info) return;

    $width = $info[0];
    $height = $info[1];
    $type = $info[2];

    if ($keepAspect) {
        $ratio = $width / $height;
        if ($w / $h > $ratio) { $w = (int)($h * $ratio); } 
        else { $h = (int)($w / $ratio); }
    }

    $new = imagecreatetruecolor($w, $h);
    switch ($type) {
        case IMAGETYPE_PNG: $src = imagecreatefrompng($source); break;
        case IMAGETYPE_JPEG: $src = imagecreatefromjpeg($source); break;
        case IMAGETYPE_WEBP: $src = imagecreatefromwebp($source); break;
        case IMAGETYPE_GIF: $src = imagecreatefromgif($source); break;
        default: imagedestroy($new); return;
    }

    imagealphablending($new, false);
    imagesavealpha($new, true);
    imagecopyresampled($new, $src, 0, 0, 0, 0, $w, $h, $width, $height);
    imagewebp($new, $dest, 100);
    imagedestroy($new);
    imagedestroy($src);
}

function create_placeholder_icon($appName, $path, $size, $round = false) {
    $im = imagecreatetruecolor($size, $size);
    $hash = md5($appName);
    $bg = imagecolorallocate($im, hexdec(substr($hash,0,2)), hexdec(substr($hash,2,2)), hexdec(substr($hash,4,2)));
    $fg = imagecolorallocate($im, 255, 255, 255);

    if ($round) {
        $trans = imagecolorallocatealpha($im, 0, 0, 0, 127);
        imagefill($im, 0, 0, $trans);
        imagesavealpha($im, true);
        imagefilledellipse($im, $size/2, $size/2, $size, $size, $bg);
    } else {
        imagefill($im, 0, 0, $bg);
    }

    $initials = strtoupper(substr($appName, 0, 2));
    $fontSize = 5;
    $x = ($size - (strlen($initials) * imagefontwidth($fontSize))) / 2;
    $y = ($size - imagefontheight($fontSize)) / 2;
    imagestring($im, $fontSize, (int)$x, (int)$y, $initials, $fg);
    imagewebp($im, $path, 100);
    imagedestroy($im);
}

function create_placeholder_splash($appName, $path) {
    $width = 1080; $height = 1920;
    $im = imagecreatetruecolor($width, $height);
    $hash = md5($appName);
    $bg = imagecolorallocate($im, hexdec(substr($hash,0,2)), hexdec(substr($hash,2,2)), hexdec(substr($hash,4,2)));
    $fg = imagecolorallocate($im, 255, 255, 255);
    imagefill($im, 0, 0, $bg);

    $fontSize = 5;
    $tempW = (strlen($appName) * imagefontwidth($fontSize)) + 4;
    $tempH = imagefontheight($fontSize) + 4;
    $tempIm = imagecreatetruecolor($tempW, $tempH);
    $tempBg = imagecolorallocate($tempIm, hexdec(substr($hash,0,2)), hexdec(substr($hash,2,2)), hexdec(substr($hash,4,2)));
    $tempFg = imagecolorallocate($tempIm, 255, 255, 255);
    imagefill($tempIm, 0, 0, $tempBg);
    
    imagestring($tempIm, $fontSize, ($tempW - (strlen($appName) * imagefontwidth($fontSize))) / 2, ($tempH - imagefontheight($fontSize)) / 2, $appName, $tempFg);
    
    $targetW = (int)($width * 0.8);
    $scale = $targetW / $tempW;
    $targetH = (int)($tempH * $scale);
    
    if ($targetH > $height * 0.5) {
        $targetH = (int)($height * 0.5);
        $targetW = (int)($tempW * ($targetH / $tempH));
    }

    imagecopyresampled($im, $tempIm, (int)(($width - $targetW) / 2), (int)(($height - $targetH) / 2), 0, 0, $targetW, $targetH, $tempW, $tempH);
    imagedestroy($tempIm);
    imagewebp($im, $path, 100);
    imagedestroy($im);
}

// -------------------------------------------------------------
// Commands
// -------------------------------------------------------------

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
                    if (!str_contains($url, '-icu.')) { $binUrl = $url; break; }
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

        echo "\nMobile Initialized Successfully!\n";
        break;

    case 'build':
        echo "=== Building Mobile App ===\n";
        $targetAssets = realpath(__DIR__) . '/native/android/app/src/main/assets';
        if (!is_dir($targetAssets)) die("Error: Run 'php m install' first.\n");
        
        echo "Generating bundle_meta.json...\n";
        $bundleMeta = json_encode([
            'version' => m_env('NATIVEPHP_APP_VERSION', date('Ymd-His')),
            'bifrost_app_id' => m_env('BIFROST_APP_ID', null),
            'runtime_mode' => 'persistent'
        ], JSON_PRETTY_PRINT);
        file_put_contents($targetAssets . "/bundle_meta.json", $bundleMeta);

        echo "Bundling SPA Source into laravel_bundle.zip...\n";
        $zipFile = $targetAssets . "/laravel_bundle.zip";
        if (file_exists($zipFile)) unlink($zipFile);
        
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE) !== TRUE) die("Cannot open <$zipFile>\n");
        
        $basePath = realpath(__DIR__);
        $excludes = ['native/', 'lib/mobile/resources/', '.git', '.env', 'k', 'm', '*.zip', '*.sqlite'];
        
        $rii = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($basePath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($rii as $file) {
            $filePath = $file->getPathname();
            $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', str_replace($basePath . DIRECTORY_SEPARATOR, '', $filePath));
            $skip = false;
            foreach ($excludes as $pattern) {
                if (substr($pattern, -1) === '/') {
                    if (strpos($relativePath . '/', $pattern) === 0) { $skip = true; break; }
                } else if (fnmatch($pattern, $relativePath)) { $skip = true; break; }
            }
            if ($skip) continue;
            
            if ($file->isDir()) {
                $zip->addEmptyDir($relativePath);
            } else {
                $zip->addFile($filePath, $relativePath);
            }
        }
        $zip->close();
        echo "SPA completely bundled!\n";

        // Optional launch flag
        $launchArgs = '';
        if (in_array('--launch', $argv)) {
            echo "Waiting to trigger post-build auto launch...\n";
        }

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

    default:
        echo "PhpLite Mobile CLI\n";
        echo "------------------\n";
        echo "  php m install [com.my.app] [\"My App\"]  - Scaffold Android codebase & download JNI\n";
        echo "  php m build [--launch]               - Build Android APK via Gradle (optionally auto-launch)\n";
        echo "  php m launch [com.my.app]            - Installs latest APK to ADB device and jumpstarts it\n";
        echo "  php m assets [\"My App\"]                - Create webp icon permutations off icon.png\n";
        break;
}
