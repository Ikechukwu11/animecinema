<?php
/**
 * User Profile Component
 */

function user_profile_state(array $props): array
{
    return [
        'user' => $props['user'] ?? []
    ];
}

function user_profile_action_ping_server(array &$state)
{
    spa_event('alert', 'Server received ping from ' . ($state['user']['name'] ?? 'User'));
    spa_event('log', 'Ping logged at ' . date('H:i:s'));
}

function user_profile_render(array $state)
{
    $user = $state['user'];
    ?>
    <div class="user-card">
        <div class="avatar"><?= strtoupper($user['name'][0] ?? 'U') ?></div>
        <h2>Welcome, <?= htmlspecialchars($user['name'] ?? 'Guest') ?></h2>
        <p>Member since: <?= date('F Y') ?></p>
        
        <div style="margin-top: 30px;">
            <button data-click="ping_server" class="btn">Test Server Event</button>
        </div>
    </div>
    <?php
}
