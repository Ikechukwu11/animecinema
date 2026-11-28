<?php
$layout = 'app';
$id = (int) ($_GET['id'] ?? 0);
$seo = ['title' => 'Anime Details - AnimeCinema'];
?>

<?= component_render('anime/detail', ['anime_id' => $id]); ?>
