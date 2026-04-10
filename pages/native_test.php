<?php
$layout = 'app';
$theme = 'dark';

// Page-specific styling for the initial load
$backgroundColor = '#1a1a1a';
$statusBarColor  = '#000000';

$seo = [
    'title' => 'Native Feature Sandbox',
    'backgroundColor' => $backgroundColor,
    'statusBarColor' => $statusBarColor
];

// At this point, auto-loading, helpers, or database connections could be injected here if needed.

// --- Native Event Listeners for Sandbox Testing ---

on_native_event('biometric:completed', function($payload) {
    $status = $payload['success'] ? '✅ Success' : '❌ Failed';
    $_SESSION['sandbox_last_result'] = "Biometric result: $status";
    spa_event('sandbox:update', ['result' => $_SESSION['sandbox_last_result']]);
});

on_native_event('camera:photo_taken', function($payload) {
    $_SESSION['sandbox_last_result'] = "Photo captured: " . $payload['path'];
    spa_event('sandbox:update', ['result' => $_SESSION['sandbox_last_result']]);
});

on_native_event('gallery:media_selected', function($payload) {
    $_SESSION['sandbox_last_result'] = "Gallery selected " . $payload['count'] . " items";
    spa_event('sandbox:update', ['result' => $_SESSION['sandbox_last_result']]);
});

on_native_event('microphone:recorded', function($payload) {
    $_SESSION['sandbox_last_result'] = "Audio recorded: " . $payload['path'];
    spa_event('sandbox:update', ['result' => $_SESSION['sandbox_last_result']]);
});

on_native_event('qrcode:scanned', function($payload) {
    $_SESSION['sandbox_last_result'] = "QR Scanned: " . $payload['result'];
    spa_event('sandbox:update', ['result' => $_SESSION['sandbox_last_result']]);
});

on_native_event('location:received', function($payload) {
    $_SESSION['sandbox_last_result'] = "Location: " . $payload['latitude'] . ", " . $payload['longitude'];
    spa_event('sandbox:update', ['result' => $_SESSION['sandbox_last_result']]);
});
?>

<div class="min-h-screen pt-12 pb-24 px-6 flex flex-col gap-10">
    <header class="text-center">
        <h1 class="text-4xl font-black mb-2 text-glow bg-gradient-to-r from-primary to-primary-dim bg-clip-text text-transparent">
            Native Sandbox
        </h1>
        <p class="text-on-surface-variant font-medium opacity-60 uppercase tracking-[0.2em] text-[8px]">Procedural Bridge Integration</p>
    </header>

    <!-- The Interactive Sandbox Component -->
    <?= component_render('native_sandbox', [
        'backgroundColor' => $backgroundColor,
        'statusBarColor' => $statusBarColor
    ]); ?>
</div>
