<?php
$layout = 'app';
$seo = ['title' => 'Browse Anime - AnimeCinema'];
$page_name = 'browse';

$props = [
    'q'      => $_GET['q'] ?? null,
    'genre'  => $_GET['genre'] ?? null,
    'year'   => $_GET['year'] ?? null,
    'format' => $_GET['format'] ?? null,
    'sort'   => $_GET['sort'] ?? null,
    'page'   => (int) ($_GET['page'] ?? 1),
    'lazy'   => true,
];
?>

<?= component_render_lazy('browse', $props); ?>
