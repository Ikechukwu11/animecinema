<?php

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="<?= htmlspecialchars($theme_color) ?>">
    <title><?= htmlspecialchars($seo['title'] ?? 'AnimeCinema') ?></title>
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="/assets/icons/icon-192.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/icons/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/icons/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/icons/favicon-16x16.png">
    <script type="application/manifest+json" id="manifest">
        {
  "name": "AnimeCinema",
  "short_name": "AnimeCinema",
  "start_url": "https://animecinema.free.nf/",
  "display": "standalone",
  "background_color": "#0f172a",
  "theme_color": "#cc97ff",
  "icons": [
    {
      "src": "https://animecinema.free.nf/assets/icons/android-chrome-192x192.png",
      "sizes": "192x192",
      "type": "image/png",
      "purpose": "any maskable"
    },
    {
      "src": "https://animecinema.free.nf/assets/icons/android-chrome-512x512.png",
      "sizes": "512x512",
      "type": "image/png",
      "purpose": "any maskable"
    }
  ]
}
</script>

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

    <!-- TopNavBar - Now non-fixed as per request -->
    <!-- TopNavBar - Now non-fixed as per request -->
    <?= component_render('navbar', [
        'user' => $user,
        'theme' => $theme,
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

    <script src="/assets/js/spa.js"></script>
    <script shadow>
        // Get the manifest JSON
        const manifestEl = document.getElementById('manifest');
        const manifest = JSON.parse(manifestEl.textContent);

        // Optional: log for debugging
        console.log('Inline manifest loaded:', manifest);

        const blob = new Blob([JSON.stringify(manifest)], {
            type: 'application/json'
        });
        const url = URL.createObjectURL(blob);

        const link = document.createElement('link');
        link.rel = 'manifest';
        link.href = url;
        document.head.appendChild(link);
    </script>
</body>

</html>