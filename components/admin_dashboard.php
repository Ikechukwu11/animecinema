<?php
/**
 * Admin Dashboard Component
 */

function admin_dashboard_state(array $props): array
{
    return [
        'stats_refreshed' => $props['stats_refreshed'] ?? 0
    ];
}

function admin_dashboard_action_refresh_stats(array &$state)
{
    $state['stats_refreshed']++;
    spa_event('log', 'Admin stats refreshed ' . $state['stats_refreshed'] . ' times.');
}

function admin_dashboard_render(array $state)
{
    ?>
    <div class="dashboard-grid">
        <div class="card">
            <h3>System Integrity</h3>
            <p>All subsystems operational.</p>
            <div id="heartbeat-indicator" style="color: #00ff88;">• Heartbeat Active</div>
        </div>
        
        <div class="card" style="margin-top: 20px;">
            <h3>Wire Engine V2 Engine</h3>
            <p>Current architecture: <strong>Mirror & Modify</strong></p>
            <p>Refreshed: <?= $state['stats_refreshed'] ?></p>
            <button data-click="refresh_stats" class="btn">Refresh Stats</button>
        </div>
    </div>
    <?php
}
