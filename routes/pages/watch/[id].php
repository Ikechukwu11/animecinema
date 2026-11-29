<?php
$layout = 'app';
$id = (int) ($_GET['id'] ?? 0);
$ep = max(1, (int) ($_GET['ep'] ?? 1));
$seo = ['title' => "Watch Episode $ep | AnimeCinema"];

push_script([
    '/assets/js/player-shield.js?ver=' . asset_version('/assets/js/player-shield.js'),
    '/assets/js/player.js?ver=' . asset_version('/assets/js/player.js'),
]);
?>

<?= component_render_lazy('watch', [
    'anime_id' => $id,
    'episode'  => $ep,
    'server'   => $_GET['server'] ?? null,
    'lang'     => $_GET['lang'] ?? 'dub',
    'lazy'     => true,
]); ?>
