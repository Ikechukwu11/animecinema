<?php

/**
 * Wire Admin Dashboard
 */
$layout = 'wire_admin';
//auth_require('admin');
$seo = ['title' => 'Admin - System Dashboard'];
?>

<div id="admin-view">
    <?= component_render('admin_dashboard') ?>
</div>

<script>
    console.log("🚀 ADMIN SCRIPT: Initializing Heartbeat...");

    // Demonstrate script re-injection survival
    if (window.heartbeatInterval) clearInterval(window.heartbeatInterval);

    window.heartbeatInterval = setInterval(() => {
        const el = document.getElementById('heartbeat-indicator');
        if (el) {
            el.style.opacity = el.style.opacity == '0.3' ? '1' : '0.3';
        }
    }, 1000);

    // Custom event testing
    window.addEventListener('wire:navigated', () => {
        console.log("📍 ADMIN SCRIPT: Navigation detected within admin layout.");
    }, {
        once: true
    });
</script>

<style>
    .card {
        background: #1a1a1e;
        padding: 25px;
        border-radius: 12px;
        border: 1px solid #333;
    }

    .btn {
        background: var(--accent-color);
        color: #fff;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        cursor: pointer;
    }
</style>