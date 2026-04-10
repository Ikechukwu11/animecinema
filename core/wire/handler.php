<?php

declare(strict_types=1);

/**
 * Handle "Wire" (Livewire-inspired) updates.
 * Centralized endpoint for component actions and page navigation partials.
 */
function wire_handle_update()
{
    $payload = json_decode(file_get_contents('php://input'), true) ?? [];
    $type = $payload['type'] ?? 'action'; // 'action' or 'navigation'
    
    // Always return JSON for this endpoint
    header('Content-Type: application/json');

    if ($type === 'navigation') {
        return wire_handle_navigation($payload);
    }

    return wire_handle_action($payload);
}

/**
 * Handle page navigation via Wire.
 */
function wire_handle_navigation(array $payload)
{
    $rawUrl = $payload['url'] ?? '/index';
    
    // Normalize URL: Extract path and query
    $urlParts = parse_url($rawUrl);
    $url = $urlParts['path'] ?? '/index';
    
    // Sync query parameters into global $_GET
    if (isset($urlParts['query'])) {
        parse_str($urlParts['query'], $queryParams);
        foreach ($queryParams as $key => $val) {
            $_GET[$key] = $val;
        }
        
        // Refresh mock auth states based on new GET params
        if (function_exists('wire_mock_auth_sync')) {
            wire_mock_auth_sync();
        }
    }

    $params = [];
    $is_api = str_starts_with($url, '/api/') || $url === '/api';
    
    $page_file = router_resolve_dynamic($url, $params, $is_api);

    if (!$page_file) {
        echo json_encode(['error' => 'Page not found', 'status' => 404]);
        return;
    }

    // Inject dynamic routing params into global GET scope
    foreach ($params as $key => $val) {
        $_GET[$key] = $val;
    }

    // Render the standard page (full layout)
    ob_start();
    view_render_page($page_file, false); 
    $full_html = ob_get_clean();

    // Still extract basic metadata for convenience, but the client will mostly use the html string
    $result = view_render_page($page_file, true); 

    echo json_encode([
        'html' => $full_html,
        'title' => $result['seo']['title'] ?? '',
        'events' => spa_events_get(),
        'config' => $result['config'] ?? null,
        'page_name' => $result['page_name'] ?? '',
        'layout' => $result['layout'] ?? 'wire'
    ]);
}

/**
 * Handle component actions via Wire.
 */
function wire_handle_action(array $payload)
{
    $name = $payload['component'] ?? '';
    
    if (empty($name)) {
        echo json_encode(['error' => 'Component name required']);
        return;
    }

    // We use the existing component_handle_action logic but ensure we capture the output if it doesn't return JSON
    // Actually, component_handle_action already handles X-SPA header.
    // We can force X-SPA globally here.
    $_SERVER['HTTP_X_SPA'] = 'true';
    
    // We can't easily capture the output of component_handle_action if it echoes.
    // So we'll reimplement the core logic here to be sure.
    
    $file = __DIR__ . '/../../components/' . $name . '.php';
    if (!file_exists($file)) {
        echo json_encode(['error' => 'Component not found']);
        return;
    }

    require_once $file;

    $state = $payload['state'] ?? [];
    $action = $payload['action'] ?? null;
    $args = $payload['args'] ?? [];

    // Dual-binding model sync
    if (isset($payload['model']) && is_array($payload['model'])) {
        foreach ($payload['model'] as $key => $value) {
            $state[$key] = $value;
        }
    }

    // Execute action
    if ($action) {
        $action_func = "{$name}_action_{$action}";
        if (function_exists($action_func)) {
            $action_func($state, ...$args);
        }
    }

    // Render fresh component
    echo json_encode([
        'html' => component_render($name, $state),
        'events' => spa_events_get()
    ]);
}
