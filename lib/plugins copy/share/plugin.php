<?php

/**
 * Plugin: Share
 * Provides native OS share sheet for URLs and files.
 */

/**
 * Share a URL via the native share sheet.
 */
function native_share_url(string $title, string $text, string $url) {
    return native_invoke('Share.Url', [
        'title' => $title,
        'text' => $text,
        'url' => $url
    ]);
}

/**
 * Share a file via the native share sheet.
 */
function native_share_file(string $title, string $message, string $filePath) {
    return native_invoke('Share.File', [
        'title' => $title,
        'message' => $message,
        'filePath' => $filePath
    ]);
}
