<?php

/**
 * Plugin: Browser
 * Provides URL opening in system browser, in-app browser (Custom Tabs), and auth sessions.
 */

/**
 * Open a URL in the system's default browser.
 */
function native_browser_open(string $url): bool {
    $res = native_invoke('Browser.Open', ['url' => $url]);
    return $res['success'] ?? false;
}

/**
 * Open a URL in an in-app browser (Chrome Custom Tabs).
 */
function native_browser_in_app(string $url): bool {
    $res = native_invoke('Browser.OpenInApp', ['url' => $url]);
    return $res['success'] ?? false;
}

/**
 * Open a URL in an authentication session (OAuth callback via nativephp:// scheme).
 */
function native_browser_auth(string $url): bool {
    $res = native_invoke('Browser.OpenAuth', ['url' => $url]);
    return $res['success'] ?? false;
}
