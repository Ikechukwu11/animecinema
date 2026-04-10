<?php
/**
 * Wire Admin Layout (Sidebar Style)
 */
$theme = $theme ?? 'dark';
$user = auth_user('admin');
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($seo['title'] ?? 'Admin Dashboard') ?></title>
    <link rel="stylesheet" href="/lib/css/app.css">
    <script src="/lib/js/wire.js" type="module"></script>
    <style>
        body { display: flex; min-height: 100vh; background: #0a0a0b; color: #eee; overflow-x: hidden; }
        .sidebar { width: 260px; background: #111114; border-right: 1px solid #222; padding: 20px; display: flex; flex-direction: column; }
        .sidebar .brand { font-size: 1.2rem; font-weight: 800; color: var(--accent-color, #ff0055); margin-bottom: 40px; }
        .sidebar-nav a { display: block; padding: 12px; color: #888; text-decoration: none; border-radius: 8px; margin-bottom: 5px; transition: 0.3s; }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: #1a1a1e; color: #fff; }
        .main-content { flex: 1; display: flex; flex-direction: column; }
        header { height: 60px; border-bottom: 1px solid #222; display: flex; align-items: center; padding: 0 40px; justify-content: space-between; }
        #wire-root { padding: 40px; flex: 1; }
        
        #spa-progress { position: fixed; top: 0; left: 0; width: 100%; height: 3px; background: var(--accent-color); z-index: 9999; display: none; }
    </style>
</head>
<body class="wire-layout-admin" data-layout="wire_admin">
    <div id="spa-progress"></div>

    <aside class="sidebar">
        <div class="brand">OBSIDIAN ADMIN</div>
        <nav class="sidebar-nav">
            <a href="/wire/admin/dashboard" data-wire class="active">Dashboard</a>
            <a href="/wire-test" data-wire>Public Test</a>
            <a href="?mock_role=logout" data-wire>Logout</a>
        </nav>
    </aside>

    <main class="main-content">
        <header>
            <div class="page-info">System Overview</div>
            <div class="user-info"><?= htmlspecialchars($user['name'] ?? 'Admin') ?></div>
        </header>

        <div id="wire-root">
            <?= $content ?>
        </div>
    </main>

    <!-- Modal System -->
    <div id="spa-modal-overlay"></div>
</body>
</html>
