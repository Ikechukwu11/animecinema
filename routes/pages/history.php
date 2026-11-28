<?php
$layout = 'app';
$seo = ['title' => 'Watch History - AnimeCinema'];
auth_require('user');
?>

<?= component_render_lazy('history_page', ['lazy' => true]); ?>
