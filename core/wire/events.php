<?php

declare(strict_types=1);

/**
 * Procedural Global SPA Event Queue
 */
global $spa_events;
if (!isset($spa_events)) {
    $spa_events = [];
}

/**
 * Emit an event to the frontend SPA engine.
 */
function spa_event(string $name, $payload = null): void
{
    global $spa_events;
    $spa_events[] = [
        'event' => $name,
        'payload' => $payload
    ];
}

/**
 * Get and clear all pending SPA events.
 */
function spa_events_get(): array
{
    global $spa_events;
    
    // Ensure it's an array even if not initialized due to scoping
    if (!is_array($spa_events)) {
        return [];
    }

    $events = $spa_events;
    $spa_events = [];
    return $events;
}
