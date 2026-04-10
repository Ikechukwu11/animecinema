<?php

/**
 * m CLI - Helper Utilities
 */

function m_env($key, $default = null)
{
    $root = realpath(__DIR__ . '/../../../');
    if (!file_exists($root . '/.env')) return $default;
    $lines = file($root . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($k, $v) = explode('=', $line, 2);
            if (trim($k) === $key) return trim($v, '"\'');
        }
    }
    return $default;
}

function recursive_copy($src, $dst, $excludes = [])
{
    if (!is_dir($src)) return;
    $dir = opendir($src);
    if (!is_dir($dst)) @mkdir($dst, 0777, true);
    while (($file = readdir($dir)) !== false) {
        if (($file != '.') && ($file != '..')) {
            $current = $src . '/' . $file;
            $skip = false;
            foreach ($excludes as $ex) {
                if ($file === $ex) {
                    $skip = true;
                    break;
                }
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

function recursive_delete($dir)
{
    if (!is_dir($dir)) return;
    $files = array_diff(scandir($dir), array('.', '..'));
    foreach ($files as $file) {
        if (is_dir("$dir/$file")) {
            recursive_delete("$dir/$file");
        } else {
            if (!@unlink("$dir/$file")) {
                echo "[!] Warning: Could not delete '$dir/$file'. Resource might be locked by another process (e.g. Android Studio).\n";
            }
        }
    }
    @rmdir($dir);
}

function move_dir_content($src, $dst)
{
    if (!is_dir($src)) return;
    $files = scandir($src);
    foreach ($files as $file) {
        if ($file == '.' || $file == '..') continue;
        rename($src . '/' . $file, $dst . '/' . $file);
    }
}

function cleanup_empty_dirs($base, $path)
{
    $parts = explode('/', $path);
    while (!empty($parts)) {
        $currentPath = $base . '/' . implode('/', $parts);
        if (is_dir($currentPath) && count(scandir($currentPath)) <= 2) {
            rmdir($currentPath);
        }
        array_pop($parts);
    }
}

function replace_package_name($targetDir, $oldPackage, $newPackage)
{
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
