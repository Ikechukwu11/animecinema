<?php

declare(strict_types=1);

/**
 * Resolve Next.js style dynamic paths (e.g. /posts/123 -> pages/posts/[id].php)
 */
function router_resolve_dynamic(string $uri, array &$params, bool $is_api = false): ?string
{
    $segments = explode('/', trim($uri, '/'));
    if ($segments[0] === '') array_shift($segments); // Handle '/' root edge case

    if ($is_api && isset($segments[0]) && $segments[0] === 'api') {
        array_shift($segments);
    }

    $base_dir = $is_api ? __DIR__ . '/../../api' : __DIR__ . '/../../pages';
    $current = realpath($base_dir);

    if (!$current) {
        return null;
    }

    foreach ($segments as $segment) {
        if (!is_dir($current)) {
            // More segments to process but current path is already a file
            return null;
        }

        // 1. Exact match dir
        $next_exact_dir = $current . DIRECTORY_SEPARATOR . $segment;
        if (is_dir($next_exact_dir)) {
            $current = $next_exact_dir;
            continue;
        }

        // 2. Exact match file
        $next_exact_file = $current . DIRECTORY_SEPARATOR . $segment . '.php';
        if (is_file($next_exact_file)) {
            $current = $next_exact_file;
            continue;
        }

        // 3. Dynamic match dir [param]
        $matched_dir = false;
        foreach (scandir($current) as $d) {
            if ($d === '.' || $d === '..') continue;
            if (is_dir($current . DIRECTORY_SEPARATOR . $d) && preg_match('/^\[(.+?)\]$/', $d, $matches)) {
                $params[$matches[1]] = $segment;
                $current = $current . DIRECTORY_SEPARATOR . $d;
                $matched_dir = true;
                break;
            }
        }
        if ($matched_dir) continue;

        // 4. Dynamic match file [param].php
        $matched_file = false;
        foreach (scandir($current) as $f) {
            if (is_file($current . DIRECTORY_SEPARATOR . $f) && preg_match('/^\[(.+?)\]\.php$/', $f, $matches)) {
                $params[$matches[1]] = $segment;
                $current = $current . DIRECTORY_SEPARATOR . $f;
                $matched_file = true;
                break;
            }
        }
        if ($matched_file) continue;

        return null; // No match found for this segment
    }

    if (is_dir($current)) {
        if (is_file($current . DIRECTORY_SEPARATOR . 'index.php')) {
            return $current . DIRECTORY_SEPARATOR . 'index.php';
        }
        return null;
    }

    if (is_file($current)) {
        return $current;
    }

    return null;
}

/**
 * Dispatch the current request to the appropriate page or component action.
 */
function router_dispatch(array $server)
{
    //if (session_status() === PHP_SESSION_NONE) session_start();

    $uri = parse_url($server['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $uri = rtrim($uri, '/');
    if ($uri === '') {
        $uri = '/index';
    }

    if ($uri === '/anime') {
        router_redirect('/anime/browse');
    }

    if ($uri === '/wire/update' && $server['REQUEST_METHOD'] === 'POST') {
        require_once __DIR__ . '/../wire/handler.php';
        return wire_handle_update();
    }

    // Native Bridge Hardware Events
    if ($uri === '/_native/api/events' && $server['REQUEST_METHOD'] === 'POST') {
        $input = file_get_contents('php://input');
        $payload = json_decode($input, true) ?: [];
        $event = $payload['event'] ?? 'unknown';
        $data = $payload['payload'] ?? [];
        
        native_event_dispatch($event, $data);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        return;
    }

    if (!empty($server['HTTP_X_SPA_ACTION']) && $server['HTTP_X_SPA_ACTION'] === 'true' && $server['REQUEST_METHOD'] === 'POST') {
        $payload = json_decode(file_get_contents('php://input'), true) ?? [];
        $component_name = $payload['component'] ?? '';

        // Ensure X-SPA is globally available for component actions to trigger JSON responses
        $_SERVER['HTTP_X_SPA'] = 'true';

        return component_handle_action($component_name, $payload);
    }

    $is_api_route = str_starts_with($uri, '/api/') || $uri === '/api';

    $params = [];
    $page_file = router_resolve_dynamic($uri, $params, $is_api_route);

    if (!$page_file) {
        if ($is_api_route) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'API Route Not Found']);
            return;
        }

        http_response_code(404);
        view_render_error(404, 'Page Not Found');
        return;
    }

    // Inject dynamic routing params into global GET scope
    foreach ($params as $key => $val) {
        $_GET[$key] = $val;
    }

    if ($is_api_route) {
        require_once $page_file;
        return;
    }

    // Deep isolation: If this is a reload request (GET with _t parameter), 
    // explicitly force SPA to false to kill any environment leaks.
    if (!empty($_GET['_t']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $server['HTTP_X_SPA'] = 'false';
        error_log("🛡️ ROUTER: Cache-bust reload detected, forcing HTTP_X_SPA=false");
    }

    $is_spa = !empty($server['HTTP_X_SPA']) && $server['HTTP_X_SPA'] === 'true';
    error_log("🛰️ ROUTER: Mode: " . ($is_spa ? "SPA" : "HTML") . " (HTTP_X_SPA=" . ($server['HTTP_X_SPA'] ?? 'null') . ")");
    $result = view_render_page($page_file, $is_spa);

    if ($is_spa && is_array($result)) {
        // Clear environment variables to prevent leakage on next full reload
        // putenv("HTTP_X_SPA");
        // putenv("X_SPA");

        header('Content-Type: application/json');
        echo json_encode([
            'html' => $result['html'] ?? '',
            'layout' => $result['layout'] ?? 'app',
            'title' => $result['seo']['title'] ?? '',
            'events' => spa_events_get()
        ]);
        return;
    }

    if (!is_array($result)) {
        echo $result;
    }
}

/**
 * Procedural redirect helper compatible with both standard HTTP and SPA fetches.
 */
function router_redirect(string $url, bool $force = false)
{
    $message = [
        'message' => 'Redirecting...',
        'url' => $url,
        'force' => $force,
        'server' => $_SERVER,
        'type' => ''
    ];
    // Isolation: If this is a cache-bust reload request, NEVER return JSON.
    $is_reload = !empty($_GET['_t']);
    
    if (!$is_reload && !empty($_SERVER['HTTP_X_SPA']) && $_SERVER['HTTP_X_SPA'] === 'true') {
        // Clear environment variables to prevent leakage on next full reload
        putenv("HTTP_X_SPA");
        putenv("X_SPA");
        unset($_SERVER['HTTP_X_SPA']);
        unset($_SERVER['X_SPA']);
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['HTTP_X_SPA'] = false;

        $message['type'] = 'spa';
        $message['server'] = $_SERVER;

        error_log('ROUTER: Message: ' . json_encode($message));
        header('Content-Type: application/json');
        echo json_encode([
            'redirectUrl' => $url,
            'refresh' => $force,
            'events' => spa_events_get()
        ]);
        exit;
    }
    $message['type'] = 'standard';
    error_log('ROUTER: Message: ' . json_encode($message));
    header("Location: " . $url);
    exit;
}
