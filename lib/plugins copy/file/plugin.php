<?php

/**
 * Plugin: File
 * Provides file operations like move and copy.
 */

/**
 * Move a file from one location to another.
 */
function native_file_move(string $from, string $to): bool {
    $res = native_invoke('File.Move', [
        'from' => $from,
        'to' => $to
    ]);
    return $res['success'] ?? false;
}

/**
 * Copy a file from one location to another.
 */
function native_file_copy(string $from, string $to): bool {
    $res = native_invoke('File.Copy', [
        'from' => $from,
        'to' => $to
    ]);
    return $res['success'] ?? false;
}
