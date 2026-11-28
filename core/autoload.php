<?php
function load_dir(string $path): void
{
    if (!is_dir($path)) return;

    foreach (glob($path . '/*.php') as $file) {
        require_once $file;
    }
}

function load_recursive(string $path): void
{
    if (!is_dir($path)) return;

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if ($file->getExtension() === 'php') {
            require_once $file->getPathname();
        }
    }
}

function load_once(string $path): void
{
    if (!is_file($path)) return;
    require_once $path;
}

function load_files(array $paths): void
{
    foreach ($paths as $path) {
        $file = ROOT . '/' . ltrim($path, '/');

        if (is_file($file)) {
            require_once $file;
        }
    }
}

function load_env(): void
{
    // Load .env
    if (file_exists(__DIR__ . '/../.env')) {
        $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) continue;
            if (!str_contains($line, '=')) continue; // ignore malformed valueless lines
            [$name, $value] = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if ($name === '') continue;
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv(sprintf('%s=%s', $name, $value));
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    if ($value === false || $value === null) {
        return $default;
    }

    if (is_string($value)) {
        // Strip one pair of surrounding quotes ('...' or "...") so quoted
        // secrets/passwords are returned verbatim. Only matching outer pairs
        // are removed; inner quotes are preserved.
        $len = strlen($value);
        if ($len >= 2) {
            $first = $value[0];
            $last = $value[$len - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        if (strtolower($value) === 'true') return true;
        if (strtolower($value) === 'false') return false;
        if (strtolower($value) === 'null') return null;
    }

    return $value;
}
