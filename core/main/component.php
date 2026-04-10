<?php

declare(strict_types=1);

/**
 * Procedural implementation of interactive components.
 * Follows SRP by handling only the component data lifecycle and html wrapping.
 */
function component_render(string $name, array $state = [], bool $lazy = false)
{
    if ($lazy) {
        $state['lazy'] = true;
    }

    $file = __DIR__ . '/../../components/' . $name . '.php';
    if (!file_exists($file)) {
        return "<!-- Component '{$name}' not found -->";
    }

    require_once $file;

    $state_func = "{$name}_state";
    $skeleton_func = "{$name}_skeleton";
    $render_func = "{$name}_render";

    // Initialize or merge state if the component defines a state function
    // We pass the provided $state as Initial Props ($props)
    if (function_exists($state_func)) {
        $state = array_merge($state_func($state), $state);
    }

    $rendered_content = '';

    // Decide which function to call based on lazy state
    $func_to_call = ($lazy && function_exists($skeleton_func)) ? $skeleton_func : $render_func;

    if (function_exists($func_to_call)) {
        ob_start();
        $func_to_call($state);
        $rendered_content = ob_get_clean();
    }

    $encoded_state = htmlspecialchars(json_encode($state ?? []), ENT_QUOTES, 'UTF-8');

    $lazy_attr = $lazy ? ' data-lazy' : '';
    $sync_attr = !empty($state['url-sync']) ? ' data-url-sync' : '';

    // Wrap to provide SPA the necessary anchors for state extraction and replacement
    return sprintf(
        '<div data-component="%s" data-state="%s"%s%s>%s</div>',
        htmlspecialchars($name),
        $encoded_state,
        $lazy_attr,
        $sync_attr,
        $rendered_content
    );
}

/**
 * Convenience wrapper for lazy-loading components.
 */
function component_render_lazy(string $name, array $state = [])
{
    return component_render($name, $state, true);
}

/**
 * Resolves a component action payload and streams the fresh HTML back.
 */
function component_handle_action(string $name, array $payload)
{
    $file = __DIR__ . '/../../components/' . $name . '.php';
    if (!file_exists($file)) {
        http_response_code(404);
        echo "Component not found";
        return;
    }

    require_once $file;

    $state = $payload['state'] ?? [];
    $action = $payload['action'] ?? null;
    $args = $payload['args'] ?? [];

    // First, process dual-binding model changes before running actions
    if (isset($payload['model']) && is_array($payload['model'])) {
        foreach ($payload['model'] as $key => $value) {
            $state[$key] = $value;
        }
    }

    // Execute action mutator if it exists
    if ($action) {
        $action_func = "{$name}_action_{$action}";
        if (function_exists($action_func)) {
            // Apply SOLID: Dependencies (state and args) are explicitly injected
            $action_func($state, ...$args);
        }
    }

    if (!empty($_SERVER['HTTP_X_SPA']) && $_SERVER['HTTP_X_SPA'] === 'true') {
        header('Content-Type: application/json');
        echo json_encode([
            'html' => component_render($name, $state),
            'events' => spa_events_get()
        ]);
        return;
    }

    header('Content-Type: text/html');
    echo component_render($name, $state);
}
