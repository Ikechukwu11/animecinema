<?php
declare(strict_types=1);

/**
 * Resolve Next.js style dynamic paths (e.g. /posts/123 -> pages/posts/[id].php)
 */
function router_resolve_dynamic(string $uri, array &$params, bool $is_api = false): ?string {
    $segments = explode('/', trim($uri, '/'));
    if ($segments[0] === '') array_shift($segments); // Handle '/' root edge case

    if ($is_api && isset($segments[0]) && $segments[0] === 'api') {
        array_shift($segments);
    }

    $base_dir = $is_api ? __DIR__ . '/../routes/api' : __DIR__ . '/../routes/pages';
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
 * Collect and run directory-level _middleware.php files for a route file
 * (top-down order). require_once semantics preserved.
 */
function router_run_middleware(string $page_file, bool $is_api_route): void {
    $base_pages_dir = realpath(__DIR__ . '/../routes/' . ($is_api_route ? 'api' : 'pages'));
    if ($base_pages_dir === false) return;

    $target_dir = dirname(realpath($page_file));
    $middleware_stack = [];

    while ($target_dir && str_starts_with($target_dir, $base_pages_dir)) {
        if (file_exists($target_dir . DIRECTORY_SEPARATOR . '_middleware.php')) {
            array_unshift($middleware_stack, $target_dir . DIRECTORY_SEPARATOR . '_middleware.php');
        }
        if ($target_dir === $base_pages_dir) break;
        $target_dir = dirname($target_dir);
    }

    foreach ($middleware_stack as $mw) {
        require_once $mw;
    }
}

/**
 * Dispatch the current request to the appropriate page or component action.
 */
function router_dispatch(array $server) {
    if (session_status() === PHP_SESSION_NONE) session_start();

    $uri = parse_url($server['REQUEST_URI'] ?? '/', PHP_URL_PATH);

    if (APP_BASE_URL !== '' && str_starts_with($uri, APP_BASE_URL)) {
        $uri = substr($uri, strlen(APP_BASE_URL));
    }

    $uri = rtrim($uri, '/');
    if ($uri === '') {
        $uri = '/index';
    }

    if (!empty($server['HTTP_X_SPA_ACTION']) && $server['HTTP_X_SPA_ACTION'] === 'true' && $server['REQUEST_METHOD'] === 'POST') {
        $payload = json_decode(file_get_contents('php://input'), true) ?? [];
        $component_name = $payload['component'] ?? '';

        // Resolve the page that owns this action so directory middleware
        // (auth!) runs BEFORE the action executes. The POST targets the
        // page's own URL, so REQUEST_URI gives us the route.
        $action_path = rtrim((string) parse_url($server['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
        if ($action_path === '') $action_path = '/index';
        if (APP_BASE_URL !== '' && str_starts_with($action_path, APP_BASE_URL)) {
            $action_path = substr($action_path, strlen(APP_BASE_URL)) ?: '/index';
        }

        $is_api_route = str_starts_with($action_path, '/api/') || $action_path === '/api';
        $action_params = [];
        $action_page = router_resolve_dynamic($action_path, $action_params, $is_api_route);

        if ($action_page) {
            router_run_middleware($action_page, $is_api_route);
        } elseif (!auth_check('user')) {
            // Fallback: no resolvable page -> refuse anonymous actions.
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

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

    // Run directory-level middleware (Top-Down Execution)
    router_run_middleware($page_file, $is_api_route);

    if ($is_api_route) {
        require_once $page_file;
        return;
    }

    $is_spa = !empty($server['HTTP_X_SPA']) && $server['HTTP_X_SPA'] === 'true';
    $result = view_render_page($page_file, $is_spa);

    if ($is_spa && is_array($result)) {
        header('Content-Type: application/json');
        echo json_encode([
            'html' => $result['html'] ?? '',
            'layout' => $result['layout'] ?? 'app',
            'title' => $result['seo']['title'] ?? '',
            'scripts' => $result['scripts'] ?? [],
            'styles' => $result['styles'] ?? [],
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
function router_redirect(string $url, bool $force = false) {
    if (APP_BASE_URL !== '' && !str_starts_with($url, 'http') && !str_starts_with($url, APP_BASE_URL)) {
        $url = APP_BASE_URL . $url;
    }

    if (!empty($_SERVER['HTTP_X_SPA']) && $_SERVER['HTTP_X_SPA'] === 'true') {
        header('Content-Type: application/json');
        echo json_encode([
            'redirectUrl' => $url,
            'refresh' => $force,
            'events' => spa_events_get()
        ]);
        exit;
    }
    header("Location: " . $url);
    exit;
}
