<?php
/**
 * Procedural Native Event Registry
 * Allows PHP code to listen for asynchronous events from the Kotlin side.
 */

global $native_event_listeners;
if (!isset($native_event_listeners)) {
    $native_event_listeners = [];
}

/**
 * Register a listener for a native event.
 */
function on_native_event(string $event, callable $callback): void
{
    global $native_event_listeners;
    if (!isset($native_event_listeners[$event])) {
        $native_event_listeners[$event] = [];
    }
    $native_event_listeners[$event][] = $callback;
}

/**
 * Dispatch a native event to all registered listeners.
 * Called by the router when receiving a POST from Kotlin.
 */
function native_event_dispatch(string $event, array $payload): void
{
    global $native_event_listeners;

    error_log("📡 [NativeEvent] Dispatching: $event");

    if (!isset($native_event_listeners[$event])) {
        error_log("⚠️ [NativeEvent] No listeners for event: $event");
        return;
    }

    foreach ($native_event_listeners[$event] as $callback) {
        try {
            $callback($payload);
        } catch (\Throwable $e) {
            error_log("❌ [NativeEvent] Error in listener for $event: " . $e->getMessage());
        }
    }
}
