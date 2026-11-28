<?php

declare(strict_types=1);

/**
 * Resolves a component name to its file and function prefix.
 *
 * Supported name styles (all equivalent):
 *   component('forms.input')
 *   component('forms/input')
 *   component('forms\\input')
 *
 * Lookup order:
 *   1. resources/components/forms/input.php
 *   2. resources/components/forms/input/index.php
 *
 * Function prefix is the name with "/" replaced by "_":
 *   forms/input  ->  forms_input_state(), forms_input_render(), ...
 *
 * Returns null if the name is invalid or no file is found.
 */
function component_resolve(string $name): ?array
{
    $name = str_replace(['.', '\\'], '/', trim($name, '/'));

    // Only allow safe segments: blocks "..", empty segments, odd characters.
    if (!preg_match('#^[A-Za-z0-9_]+(/[A-Za-z0-9_]+)*$#', $name)) {
        return null;
    }

    $base = __DIR__ . '/../resources/components/';

    //dd($base . $name);

    foreach ([$base . $name . '.php', $base . $name . '/index.php'] as $file) {
        if (is_file($file)) {
            return [
                'name' => $name,
                'file' => $file,
                'prefix' => str_replace('/', '_', $name),
            ];
        }
    }

    return null;
}

/**
 * Generates an HMAC checksum binding:
 *  - the component name (a valid state for one component can't replay against another)
 *  - the component state
 *  - the browsing session (leaked HTML can't be replayed from another session)
 *
 * NOTE: intentionally NOT time-boxed — event kiosks keep tabs open for days,
 * and session binding already stops cross-session replay.
 */
function component_generate_checksum(array $state, string $name = ''): string
{
    $key = env('APP_KEY');
    if (empty($key)) {
        die('APP_KEY is missing from .env. Run "php konsole key:generate" to generate one.');
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['component_binding'])) {
        $_SESSION['component_binding'] = bin2hex(random_bytes(16));
    }

    return hash_hmac('sha256', json_encode([
        'name' => $name,
        'state' => $state,
        'sid' => $_SESSION['component_binding'],
    ], JSON_UNESCAPED_SLASHES), $key);
}

/**
 * Renders a component (direct file or folder/index.php) wrapped in the
 * SPA anchor div carrying name, state and checksum.
 */
function component_render(string $name, array $state = [], bool $lazy = false)
{
    $component = component_resolve($name);

    if ($component === null) {
        return "<!-- Component '" . htmlspecialchars($name) . "' not found -->";
    }

    if ($lazy) {
        $state['lazy'] = true;
    }

    require_once $component['file'];

    $name = $component['name'];
    $prefix = $component['prefix'];

    $state_func = "{$prefix}_state";
    $skeleton_func = "{$prefix}_skeleton";
    $render_func = "{$prefix}_render";

    // Initialize or merge state if the component defines a state function.
    // The provided $state is passed in as initial props.
    if (function_exists($state_func)) {
        $state = array_merge($state_func($state), $state);
    }

    $rendered_content = '';

    // Decide which function to call based on lazy mode.
    $func_to_call = ($lazy && function_exists($skeleton_func)) ? $skeleton_func : $render_func;

    if (function_exists($func_to_call)) {
        ob_start();
        $func_to_call($state);
        $rendered_content = ob_get_clean();

        // Allow components to use JSX syntax within their own output.
        if (function_exists('jsx_parse')) {
            $rendered_content = jsx_parse($rendered_content, $state);
        }
    }

    $encoded_state = htmlspecialchars(json_encode($state), ENT_QUOTES, 'UTF-8');
    $checksum = component_generate_checksum($state, $name);

    $lazy_attr = $lazy ? ' data-lazy' : '';
    $sync_attr = !empty($state['url-sync']) ? ' data-url-sync' : '';

    // Wrap to give the SPA anchors for state extraction and replacement.
    return sprintf(
        '<div data-component="%s" data-state="%s" data-checksum="%s"%s%s>%s</div>',
        htmlspecialchars($name),
        $encoded_state,
        $checksum,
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
    $component = component_resolve($name);

    if ($component === null) {
        http_response_code(404);
        echo "Component not found";
        return;
    }

    require_once $component['file'];

    $name = $component['name'];
    $prefix = $component['prefix'];

    $state = $payload['state'] ?? [];
    $providedChecksum = $payload['checksum'] ?? '';

    if (
        !is_array($state) || !is_string($providedChecksum)
        || !hash_equals(component_generate_checksum($state, $name), $providedChecksum)
    ) {
        http_response_code(403);
        echo json_encode(['error' => 'State tampering detected (Invalid Checksum)']);
        exit;
    }

    $action = $payload['action'] ?? null;
    $args = $payload['args'] ?? [];

    if (!is_array($args)) {
        $args = [];
    }

    // Process dual-binding model changes before running actions.
    // Optional allowlist: if the component defines {prefix}_model_keys(),
    // only those state keys can be set from the client.
    if (isset($payload['model']) && is_array($payload['model'])) {
        $model_keys_func = "{$prefix}_model_keys";
        $allowed_keys = function_exists($model_keys_func) ? $model_keys_func() : null;

        foreach ($payload['model'] as $key => $value) {
            if ($allowed_keys !== null && !in_array($key, $allowed_keys, true)) {
                continue;
            }
            $state[$key] = $value;
        }
    }

    // Execute the action mutator if it exists.
    if ($action) {
        // Action names must be plain identifiers.
        if (!is_string($action) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $action)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action name']);
            return;
        }

        // Optional allowlist: if the component defines {prefix}_actions(),
        // only the names it returns may be called.
        $allow_func = "{$prefix}_actions";
        if (function_exists($allow_func) && !in_array($action, $allow_func(), true)) {
            http_response_code(403);
            echo json_encode(['error' => 'Action not allowed']);
            return;
        }

        $action_func = "{$prefix}_action_{$action}";
        if (function_exists($action_func)) {
            try {
                // Dependencies (state and args) are explicitly injected.
                $action_func($state, ...array_values($args));
            } catch (\TypeError $e) {
                error_log('component error: ' . $e);
                http_response_code(422);
                echo json_encode(['error' => 'Invalid action arguments']);
                return;
            }
        }
    }

    if (!empty($_SERVER['HTTP_X_SPA']) && $_SERVER['HTTP_X_SPA'] === 'true') {
        header('Content-Type: application/json');
        echo json_encode([
            'html' => component_render($name, $state),
            'events' => spa_events_get(),
        ]);
        return;
    }

    header('Content-Type: text/html');
    echo component_render($name, $state);
}