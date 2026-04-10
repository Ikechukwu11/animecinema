<?php

declare(strict_types=1);
$user = auth_check('user') ? auth_user('user') : null;
$theme = $_COOKIE['theme'] ?? 'dark ';
$theme_color = $theme == 'dark' ? '#cc97ff' : '#7c3aed';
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

<body class="bg-bg text-on-surface font-body selection:bg-primary/30">
    <!-- <div id="spa-progress"></div>
    <div id="spa-spinner">
        <div class="spinner-icon"></div>
    </div> -->

    <!-- TopNavBar - Now non-fixed as per request -->
    <?= component_render('navbar', [
        'user' => $user,
        'theme' => $theme,
        'theme_color' => $theme_color,
        'initials' => $initials
    ]) ?>

    <script shadow>
        function toggleTheme() {
            const html = document.documentElement;
            const current = html.getAttribute('data-theme') || 'dark';
            const next = current === 'dark' ? 'light' : 'dark';
            const themeColor = next === 'dark' ? '#cc97ff' : '#7c3aed';
            html.setAttribute('data-theme', next);
            localStorage.setItem('theme', next);
            document.cookie = `theme=${next}; path=/; max-age=31536000; SameSite=Lax`;
            document.querySelector('meta[name="theme-color"]').setAttribute('content', themeColor);
        }

        // Sync theme immediately to prevent flash
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme) document.documentElement.setAttribute('data-theme', savedTheme);
    </script>

    <main id="spa-root" class="main-content mb-20">
        <?= $content ?>
    </main>

    <?php if (is_native_mobile() !== '4'): ?>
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

</body>

</html>