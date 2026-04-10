<?php

/**
 * Wire Layout (Livewire-inspired)
 * Uses wire.js and a centralized update point for mobile reliability.
 */

declare(strict_types=1);
$user = auth_check('user') ? auth_user('user') : null;
$theme = $_COOKIE['theme'] ?? 'dark ';
$theme_color = $theme == 'dark' ? '#cc97ff' : '#7c3aed';
// Initials Logic
$initials = '??';
if ($user) {
    if (!empty($user['username'])) {
        $parts = explode(' ', $user['username']);
        $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
    } else {
        $initials = strtoupper(substr($user['email'], 0, 2));
    }
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?= htmlspecialchars($theme) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($seo['title'] ?? 'AnimeCinema') ?></title>

    <!-- Core CSS -->
    <link rel="stylesheet" href="/assets/css/app.css">

    <!-- Wire Client Logic (ESM) -->
    <script src="/assets/js/wire.js" type="module"></script>

    <script>
        // Lifecycle Hooks
        window.addEventListener('wire:navigating', (e) => {
            console.log('Wire: Navigating to', e.detail.url);
        });

        window.addEventListener('wire:navigated', (e) => {
            console.log('Wire: Navigated to', e.detail.url);
        });
    </script>

    <style>
        #wire-root {
            min-height: 100vh;
            padding-bottom: 80px;
            /* Space for bottom nav */
        }

        /* Transition overlays or loading indicators for Wire */
        .wire-loading {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--accent-color, #ff0055);
            z-index: 9999;
            transform: translateX(-100%);
            transition: transform 0.2s ease;
        }
    </style>
</head>

<body>
    <div id="spa-progress" class="wire-loading"></div>

    <div id="wire-root">
        <?= $content ?>
    </div>

    <!-- Inject Navbar (procedural component) -->
    <?= component_render('navbar', [
        'user' => $user,
        'theme' => $theme,
        'theme_color' => $theme_color,
        'initials' => $initials
    ]) ?>

    <!-- Modal System -->
    <div id="spa-modal-overlay"></div>
</body>

</html>