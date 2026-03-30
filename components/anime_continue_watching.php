<?php
load_files(['actions/watch_actions.php']);

function anime_continue_watching_state(array $props = [])
{
    $userId = auth_check('user') ? auth_user('user')['id'] : null;
    if (!$userId) return ['history' => [], 'loading' => false];

    $history = watch_get_history($userId, 3); // Top 3 most recent
    return [
        'history' => $history,
        'loading' => false
    ];
}

function anime_continue_watching_render(array $state)
{
    $history = $state['history'];
    if (empty($history)) return '';
?>
    <section class="px-8 md:px-16 mt-12">
        <div class="flex justify-between items-end mb-8">
            <div>
                <h2 class="font-headline text-2xl font-bold">Continue Watching</h2>
                <p class="text-on-surface-variant text-sm mt-1">Pick up where you left off</p>
            </div>
            <a class="text-primary text-sm font-semibold hover:underline" href="/profile" data-navigate>See All</a>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($history as $item): ?>
                <div class="group relative bg-surface-container rounded-xl overflow-hidden hover:scale-[1.02] transition-all duration-300 shadow-xl border border-outline-variant/10">
                    <a href="/watch/<?= $item['anime_id'] ?>?ep=<?= $item['episode'] ?>" data-navigate class="block">
                        <div class="aspect-video relative overflow-hidden">
                            <img src="<?= htmlspecialchars($item['cover_image']) ?>" 
                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110 opacity-60">
                            
                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                <span class="material-symbols-outlined text-5xl text-white">play_circle</span>
                            </div>
                            
                            <!-- Progress Bar -->
                            <div class="absolute bottom-0 left-0 w-full h-1 bg-surface-container-highest">
                                <div class="bg-primary h-full transition-all duration-500" style="width: <?= (int)$item['progress'] ?>%"></div>
                            </div>
                        </div>

                        <div class="p-4 flex justify-between items-center">
                            <div>
                                <h3 class="font-bold text-main truncate max-w-[200px]"><?= htmlspecialchars($item['title']) ?></h3>
                                <p class="text-xs text-on-surface-variant">
                                    <?= (int)$item['progress'] ?>% completed • EP <?= $item['episode'] ?>
                                </p>
                            </div>
                            <div class="w-8 h-8 rounded-full bg-surface-container-highest flex items-center justify-center text-on-surface-variant hover:text-primary transition-colors">
                                <span class="material-symbols-outlined text-lg">info</span>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php
}
