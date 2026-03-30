<?php
declare(strict_types=1);

/**
 * Procedural controller for Posts.
 * Enforces Single Responsibility by keeping database mock logic away from the View template.
 */
function post_action_get(string $id): ?array {
    $db = [
        '123' => [
            'title' => 'Why Procedural PHP Rocks',
            'content' => "OOP is great, but sometimes simple functions in modern PHP are extremely elegant.\nNo classes, pure data structures, absolute simplicity."
        ],
        'hello-world' => [
            'title' => 'Hello World!',
            'content' => 'This is the first dynamic post created in the demo database.'
        ]
    ];
    
    return $db[$id] ?? null;
}
