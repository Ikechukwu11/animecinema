<?php

declare(strict_types=1);

/**
 * Get configuration value based on dot notation.
 * Example: config('spa.show_progress', false)
 * If no key or only file name is provided, returns the whole array.
 */
function config(string $key, $default = null)
{
    static $cache = [];

    $parts = explode('.', $key);
    $file = array_shift($parts);

    if (!isset($cache[$file])) {
        $path = __DIR__ . '/../app/config/' . $file . '.php';
        if (file_exists($path)) {
            $cache[$file] = require $path;
        } else {
            $cache[$file] = [];
        }
    }

    $value = $cache[$file];

    if (empty($parts)) {
        return $value;
    }

    foreach ($parts as $segment) {
        if (is_array($value) && array_key_exists($segment, $value)) {
            $value = $value[$segment];
        } else {
            return $default;
        }
    }

    return $value;
}
