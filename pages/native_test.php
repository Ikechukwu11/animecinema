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

// The navbar component handles the topbar/bottombar configuration.
// No extra calls needed here!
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
