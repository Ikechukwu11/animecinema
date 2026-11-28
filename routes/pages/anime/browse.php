<?php
$layout = 'app';
$seo = ['title' => 'Browse Anime - AnimeCinema'];
$page_name = 'browse';

$hasSearch = !empty($_GET['q']) || !empty($_GET['genre']) || !empty($_GET['year']) || !empty($_GET['format']) || ((int) ($_GET['page'] ?? 1) > 1);
$props = [
    'q'      => $_GET['q'] ?? null,
    'genre'  => $_GET['genre'] ?? null,
    'year'   => $_GET['year'] ?? null,
    'format' => $_GET['format'] ?? null,
    'sort'   => $_GET['sort'] ?? null,
    'page'   => (int) ($_GET['page'] ?? 1),
    'lazy'   => $hasSearch,
];
?>

<?= $hasSearch
    ? component_render_lazy('browse_page', $props)
    : component_render('browse_page', $props); ?>
