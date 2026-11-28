<?php
$layout = 'app';
$seo = ['title' => 'Settings - AnimeCinema'];
auth_require('user');
?>

<?= component_render('profile_page', [
    'tab' => $_GET['tab'] ?? 'profile',
]); ?>
