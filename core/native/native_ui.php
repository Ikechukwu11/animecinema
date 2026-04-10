<?php
/**
 * Procedural Native Edge UI Manager
 * Handles state collection and dispatching for TopBar, SideNav, and BottomNav.
 */

$GLOBALS['NATIVE_UI_STATE'] = [];

/**
 * Sets the TopBar configuration.
 */
function native_topbar(string $title, ?string $subtitle = null, array $options = []) {
    $data = array_merge([
        'title' => $title,
        'subtitle' => $subtitle,
        'show_navigation_icon' => true,
        'background_color' => $options['backgroundColor'] ?? $options['background_color'] ?? null,
    ], $options);

    native_ui_push('top_bar', $data);
}

/**
 * Adds an action item to the TopBar.
 */
function native_topbar_action(string $icon, string $id, array $options = []) {
    $data = array_merge([
        'icon' => $icon,
        'id' => $id,
    ], $options);

    // This needs to be added as a child of the top_bar
    native_ui_push_child('top_bar', 'top_bar_action', $data);
}

/**
 * Sets the Bottom Navigation items.
 */
function native_bottombar(array $items, array $options = []) {
    $currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    
    native_ui_push('bottom_nav', [
        'background_color' => $options['backgroundColor'] ?? $options['background_color'] ?? null,
        'children' => array_map(function($item, $index) use ($currentUri) {
            $item['id'] = $item['id'] ?? $item['label'] ?? "bottom_item_{$index}";
            $item['active'] = $item['active'] ?? ($item['url'] === $currentUri);
            return ['type' => 'bottom_nav_item', 'data' => $item];
        }, $items, array_keys($items))
    ]);
}

/**
 * Sets the Side Navigation drawer configuration.
 */
function native_sidebar(array $items, array $options = []) {
    $currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

    native_ui_push('side_nav', array_merge([
        'gestures_enabled' => $options['gestures_enabled'] ?? $options['gesturesEnabled'] ?? true,
        'show_close_button' => $options['show_close_button'] ?? $options['showCloseButton'] ?? true,
        'children' => array_map(function($item, $index) use ($currentUri) {
            $type = $item['type'] ?? 'side_nav_item';
            // Only items need IDs and active tracking
            if ($type === 'side_nav_item') {
                $item['id'] = $item['id'] ?? $item['label'] ?? "side_item_{$index}";
                $item['active'] = $item['active'] ?? ($item['url'] === $currentUri);
            }
            return ['type' => $type, 'data' => $item];
        }, $items, array_keys($items))
    ], $options));
}

/**
 * Internal helper to push a root component to the state.
 */
function native_ui_push(string $type, array $data) {
    $GLOBALS['NATIVE_UI_STATE'][$type] = [
        'type' => $type,
        'data' => $data
    ];
}

/**
 * Internal helper to add a child to a root component.
 */
function native_ui_push_child(string $parentType, string $childType, array $data) {
    if (!isset($GLOBALS['NATIVE_UI_STATE'][$parentType])) {
        // Create skeleton parent if it doesn't exist
        native_ui_push($parentType, []);
    }
    
    if (!isset($GLOBALS['NATIVE_UI_STATE'][$parentType]['data']['children'])) {
        $GLOBALS['NATIVE_UI_STATE'][$parentType]['data']['children'] = [];
    }
    
    $GLOBALS['NATIVE_UI_STATE'][$parentType]['data']['children'][] = [
        'type' => $childType,
        'data' => $data
    ];
}

/**
 * Dispatches the current UI state to the Native Bridge.
 */
function native_ui_flush() {
    if (!is_native_mobile() || empty($GLOBALS['NATIVE_UI_STATE'])) {
        return;
    }

    $payload = [
        'components' => array_values($GLOBALS['NATIVE_UI_STATE'])
    ];

    native_invoke('Edge.Set', $payload);
    
    // Reset state after flushing
    $GLOBALS['NATIVE_UI_STATE'] = [];
}
