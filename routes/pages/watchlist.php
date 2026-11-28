<?php
$layout = 'app';
$seo = ['title' => 'My Watchlist - AnimeCinema'];
auth_require('user');
?>

<?= component_render_lazy('watchlist_page', [
    'lazy' => true,
    'tab'  => $_GET['tab'] ?? 'plan_to_watch',
]); ?>
