<?php

declare(strict_types=1);
$user = auth_check('user') ? auth_user('user') : null;
$theme = $_COOKIE['theme'] ?? 'dark';
$theme = trim($theme);
$brand_config = [
    'dark' => ['color' => '#cc97ff', 'status_bar_style' => 'light'],
    'light' => ['color' => '#7c3aed', 'status_bar_style' => 'dark']
];
$theme_color = $brand_config[$theme]['color'] ?? $brand_config['dark']['color'];

if (is_native_mobile()) {
    native_ui_theme_config($brand_config['dark'], $brand_config['light']);
}

$jsengine = env('USE_WIRE_ENGINE') === 'true' ? 'wire' : 'spa';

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
<html lang="en" data-theme="<?= htmlspecialchars($theme) ?>" <?php if (is_native_mobile()): ?>style="margin-top: 40px;" <?php endif; ?>>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="<?= htmlspecialchars($theme_color) ?>">
    <title><?= htmlspecialchars($seo['title'] ?? 'AnimeCinema') ?></title>
    <link rel="manifest" href="/manifest.json">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="/assets/icons/icon-192.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/icons/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/icons/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/icons/favicon-16x16.png">
    <link rel="manifest" href="/assets/icons/site.webmanifest">

    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap">
    <style>
        body {
            transition: background-color 0.4s ease, color 0.4s ease;
        }
    </style>
</head>

<body class="bg-bg text-on-surface font-body selection:bg-primary/30 nativephp-safe-area">
    <!-- <div class="nativephp-safe-area-bg fixed top-0 left-0 w-full pl-[var(--inset-left)] pr-[var(--inset-right)]" style="background-color: <?= $theme_color ?>; height: 40px; z-index: 9999;">
    </div> -->
    <!-- <div id="spa-progress"></div>
    <div id="spa-spinner">
        <div class="spinner-icon"></div>
    </div> -->

    <!-- TopNavBar - Now non-fixed as per request -->
    <?= component_render('navbar', [
        'user' => $user,
        'theme' => $theme,
        'theme_color' => $theme_color,
        'brand_config' => $brand_config,
        'initials' => $initials
    ]) ?>


    <main id="spa-root" class="main-content mb-20">
        <?= $content ?>
    </main>

    <?php if (!is_native_mobile()): ?>
        <footer class="lg:hidden fixed bottom-0 left-0 w-full z-50 flex justify-around items-center h-20 pb-safe bg-surface-container-low/90 backdrop-blur-2xl rounded-t-[2rem] border-t border-outline-variant/20 shadow-[0_-10px_40px_rgba(0,0,0,0.5)]">
            <a href="/" data-navigate class="flex flex-col items-center justify-center text-primary scale-110 transition-all font-['Inter'] text-[10px] uppercase tracking-widest gap-1">
                <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">home</span>
                Home
            </a>
            <a href="/anime/browse" data-navigate class="flex flex-col items-center justify-center text-on-surface-variant hover:text-primary transition-all font-['Inter'] text-[10px] uppercase tracking-widest gap-1">
                <span class="material-symbols-outlined">search</span>
                Browse
            </a>
            <?php if ($user): ?>
                <a href="/watchlist" data-navigate class="flex flex-col items-center justify-center text-on-surface-variant hover:text-primary transition-all font-['Inter'] text-[10px] uppercase tracking-widest gap-1">
                    <span class="material-symbols-outlined">bookmark</span>
                    Watchlist
                </a>

                <a href="/history" data-navigate class="flex flex-col items-center justify-center text-on-surface-variant hover:text-primary transition-all font-['Inter'] text-[10px] uppercase tracking-widest gap-1">
                    <span class="material-symbols-outlined">history</span>
                    History
                </a>
                <a href="/profile" data-navigate class="flex flex-col items-center justify-center text-on-surface-variant hover:text-primary transition-all font-['Inter'] text-[10px] uppercase tracking-widest gap-1">
                    <span class="material-symbols-outlined">person</span>
                    Profile
                </a>
            <?php else: ?>
                <a href="/login" data-navigate class="flex flex-col items-center justify-center text-on-surface-variant hover:text-primary transition-all font-['Inter'] text-[10px] uppercase tracking-widest gap-1">
                    <span class="material-symbols-outlined">login</span>
                    Login
                </a>
                <a href="/register" data-navigate class="flex flex-col items-center justify-center text-on-surface-variant hover:text-primary transition-all font-['Inter'] text-[10px] uppercase tracking-widest gap-1">
                    <span class="material-symbols-outlined">person_add</span>
                    Register
                </a>
            <?php endif ?>
        </footer>
    <?php endif; ?>

    <script src="/assets/js/<?= $jsengine ?>.js"></script>
    <script shadow>
        function updateWebTheme(theme, overrideColor = null) {
            theme = theme.trim();
            const config = <?= json_encode($brand_config) ?>;
            const html = document.documentElement;
            // Priority: payload override -> brand config -> fallback
            const themeColor = overrideColor || config[theme]?.color || '#000000';

            html.setAttribute('data-theme', theme);
            localStorage.setItem('theme', theme);
            document.cookie = `theme=${theme}; path=/; max-age=31536000; SameSite=Lax`;

            // Update meta theme color
            const metaTheme = document.querySelector('meta[name="theme-color"]');
            if (metaTheme) metaTheme.setAttribute('content', themeColor);

            // Update top bar safe-area background
            const safeArea = document.querySelector('.nativephp-safe-area-bg');
            if (safeArea) safeArea.style.backgroundColor = themeColor;

            console.log('🌐 Web Theme updated to:', theme, 'with color:', themeColor);

            // Sync full brand config to Native Bridge for persistent optimistic updates
            if (typeof window.AndroidBridge !== 'undefined' && typeof window.AndroidBridge.setBrandConfig === 'function') {
                window.AndroidBridge.setBrandConfig(JSON.stringify(config));
            }
        }

        function toggleTheme() {
            // Priority 1: Native Toggle (Direct Hardware Sync)
            if (typeof window.AndroidBridge !== 'undefined' && typeof window.AndroidBridge.toggleTheme === 'function') {
                window.AndroidBridge.toggleTheme();
                return;
            }

            // Fallback: Web-only toggle logic
            const current = document.documentElement.getAttribute('data-theme') || 'dark';
            const next = current === 'dark' ? 'light' : 'dark';
            updateWebTheme(next);
        }

        // Listen for Theme Changes from Native UI (Source of Truth)
        function registerThemeEvents() {
            console.log('🔄 Registering theme synchronization listeners...');

            // Direct Native Bridge listener
            if (window.Native) {
                window.Native.on('theme:changed', (payload) => {
                    console.log('🌓 Native Bridge: Theme changed:', payload);
                    updateWebTheme(payload.theme, payload.bg);
                });
                // REMOVED redundant theme:toggle listener that caused loops
            }

            // Global SPA Bus listener (using DOM events to avoid timing issues)
            window.addEventListener('spa:theme:changed', (e) => {
                console.log('🌓 SPA Bus: Theme changed:', e.detail);
                updateWebTheme(e.detail.theme, e.detail.bg);
            });
        }

        registerThemeEvents();

        // SPA Lifecycle Listeners (for centralized feedback)
        window.addEventListener('spa:navigating', (e) => {
            console.log('🚀 SPA Navigating to:', e.detail.url);
        });

        window.addEventListener('spa:navigated', (e) => {
            console.log('✅ SPA Navigated to:', e.detail.url);
            // Re-init layout components if needed
        });

        window.addEventListener('spa:loaded', (e) => {
            console.log('🏁 SPA Initial Load:', e.detail.url);
        });

        // Sync theme immediately to prevent flash
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme) document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
</body>

</html>