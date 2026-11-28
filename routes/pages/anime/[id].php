<?php
$layout = 'app';
$id = (int) ($_GET['id'] ?? 0);
$seo = ['title' => 'Anime Details - AnimeCinema'];
?>

<?= component_render_lazy('anime/detail', ['anime_id' => $id, 'lazy' => true]); ?>
