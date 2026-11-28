<?php
$layout = 'app';
$id = (int) ($_GET['id'] ?? 0);
$seo = ['title' => 'Anime Details - AnimeCinema'];
?>

<?= component_render('anime_detail_page', ['anime_id' => $id]); ?>
