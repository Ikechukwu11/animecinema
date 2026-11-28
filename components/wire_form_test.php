<?php
/**
 * Wire Form Test Component
 */

function wire_form_test_state(array $props): array
{
    return [
        'note' => $props['note'] ?? ''
    ];
}

function wire_form_test_action_save(array &$state)
{
    // Mock save logic
    // $state['note'] is already updated via the Wire model sync before this runs
    spa_event('alert', 'Saved note: ' . ($state['note'] ?: 'Empty'));
}

function wire_form_test_render(array $state)
{
    ?>
    <div style="text-align: left;">
        <strong>Component State:</strong>
        <p>Recent Note: <?= htmlspecialchars($state['note'] ?: 'None') ?></p>
    </div>
    <?php
}
