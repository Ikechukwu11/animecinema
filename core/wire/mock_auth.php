<?php

/**
 * Mock Authentication Helper for Wire Testing
 * Parses ?mock_role URL parameters to simulate login states.
 */

function wire_mock_auth_sync(): void
{
    if (isset($_GET['mock_role'])) {
        $role = $_GET['mock_role'];
        
        // Simple guards based on current auth.php logic
        if ($role === 'admin') {
            auth_login('admin', [
                'id' => 1,
                'email' => 'admin@test.com',
                'name' => 'Wire Admin'
            ]);
            spa_event('alert', 'Mock Login: Admin Mode Active');
        }
        
        if ($role === 'user') {
            auth_login('user', [
                'id' => 1,
                'email' => 'user@test.com',
                'name' => 'Wire User'
            ]);
            spa_event('alert', 'Mock Login: User Mode Active');
        }

        if ($role === 'logout') {
            auth_logout('admin');
            auth_logout('user');
            spa_event('alert', 'Mock Logout: Roles Cleared');
        }
    }
}

// Still run it for the initial full page load
wire_mock_auth_sync();
