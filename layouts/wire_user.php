<?php
/**
 * Wire User Layout (Top Nav Style)
 */
$theme = $theme ?? 'dark';
$user = auth_user('user');
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($seo['title'] ?? 'User Profile') ?></title>
    <link rel="stylesheet" href="/lib/css/app.css">
    <script src="/lib/js/wire.js" type="module"></script>
    <style>
        body { background: #070708; color: #fff; min-height: 100vh; display: flex; flex-direction: column; }
        .top-nav { height: 70px; background: rgba(17, 17, 20, 0.8); backdrop-filter: blur(10px); display: flex; align-items: center; padding: 0 5%; border-bottom: 1px solid #1a1a1e; }
        .top-nav .brand { font-weight: 800; font-size: 1.4rem; margin-right: 40px; color: var(--accent-color); }
        .nav-links a { color: #888; text-decoration: none; margin-right: 25px; transition: 0.3s; }
        .nav-links a:hover { color: #fff; }
        .container { max-width: 1000px; margin: 0 auto; width: 90%; }
        #wire-root { padding: 40px 0; }
        #spa-progress { position: fixed; top: 0; left: 0; width: 100%; height: 3px; background: var(--accent-color); z-index: 9999; display: none; }
    </style>
</head>
<body class="wire-layout-user" data-layout="wire_user">
    <div id="spa-progress"></div>

    <nav class="top-nav">
        <div class="brand">USER PORTAL</div>
        <div class="nav-links">
            <a href="/wire/user/profile" data-wire>My Profile</a>
            <a href="/wire-test" data-wire>Public Test</a>
            <a href="?mock_role=logout" data-wire>Logout</a>
        </div>
    </nav>

    <div class="container">
        <div id="wire-root">
            <?= $content ?>
        </div>
    </div>

    <!-- Modal System -->
    <div id="spa-modal-overlay"></div>
</body>
</html>
