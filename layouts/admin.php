<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($seo['title'] ?? 'Admin Panel - AnimeCinema') ?></title>
    <!-- Darker theme for admin -->
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="/assets/spa.js" defer></script>
</head>

<body>
    <nav>
        <div class="container">
            <span class="brand">Admin Panel</span>
            <a href="/" data-prefetch>Public Site</a>
            <?php if (auth_check('admin')): ?>
                <a href="/admin/dashboard" data-prefetch>Dashboard</a>
                <a href="/admin/logout">Logout</a>
            <?php else: ?>
                <a href="/admin/login" data-prefetch>Login</a>
            <?php endif; ?>
        </div>
    </nav>

    <div id="spa-progress"></div>
    <div id="spa-spinner">
        <div class="spinner-icon"></div>
    </div>

    <main class="container" id="spa-root">
        <?= $content ?? '' ?>
    </main>
</body>

</html>