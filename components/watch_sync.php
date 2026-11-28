<?php

declare(strict_types=1);

load_files([
    'actions/watch_actions.php'
]);

/**
 * STATE
 */
function watch_sync_state(array $props = [])
{
    return [
        'anime_id'    => (int)($props['anime_id'] ?? 0),
        'episode'     => (int)($props['episode'] ?? 1),
        'user_id'     => auth_check('user') ? auth_user('user')['id'] : null,
        'anime_title' => $props['anime_title'] ?? '',
        'anime_cover' => $props['anime_cover'] ?? '',
        'throttle_ms' => (int)($props['throttle_ms'] ?? 8000),
    ];
}

/**
 * ACTION
 */
function watch_sync_action_sync_progress(array &$state)
{
    if (!$state['user_id']) return;
    watch_action_sync_progress($state);
}

/**
 * RENDER
 */
function watch_sync_render(array $state)
{
    //if (!$state['user_id']) return;

    $throttle = $state['throttle_ms'];
?>
    <form id="watch-sync-form"
        data-submit="sync_progress"
        style="display:none;">
        <input type="hidden" data-model="scroll" value="false">
        <input type="hidden" data-model="anime_id" value="<?= $state['anime_id'] ?>">
        <input type="hidden" data-model="episode" value="<?= $state['episode'] ?>">
        <input type="hidden" data-model="timestamp" value="0">
        <input type="hidden" data-model="progress" value="0">
        <input type="hidden" data-model="anime_title" value="<?= htmlspecialchars($state['anime_title']) ?>">
        <input type="hidden" data-model="anime_cover" value="<?= htmlspecialchars($state['anime_cover']) ?>">
    </form>

    <script>
        (function() {
            if (window._watchSyncInitialized) return;
            window._watchSyncInitialized = true;

            const form = document.getElementById("watch-sync-form");
            if (!form) return;

            const timestampInput = form.querySelector('[data-model="timestamp"]');
            const progressInput = form.querySelector('[data-model="progress"]');

            let lastSent = 0;
            let lastTimestamp = 0;

            const MIN_INTERVAL = 60 * 1000; // 1 minute
            const MIN_DELTA = 60; // 60 seconds progress

            function shouldSync(timestamp, eventType) {
                let now = Date.now();

                // Always sync on important events
                if (eventType === "pause" || eventType === "ended") {
                    lastSent = 0;
                    return true;
                }

                // Time-based throttle
                if (now - lastSent < MIN_INTERVAL) return false;

                // Progress-based throttle
                if (Math.abs(timestamp - lastTimestamp) < MIN_DELTA) return false;

                lastTimestamp = timestamp;
                lastSent = now;

                return true;
            }

            function sync(event) {
                try {
                    let payload = typeof event.data === 'string' ?
                        JSON.parse(event.data) :
                        event.data;

                    if (!payload || (payload.type !== 'PLAYER_EVENT' && payload?.channel !== 'megacloud')) return;

                    console.log("EVENT PAYLOAD RECEIVED", payload);

                    let data = payload.data || payload || {};

                    let timestamp = Math.floor(data.currentTime || data.time || 0);
                    let duration = Math.floor(data.duration || 0);
                    let eventType = data.event || "";

                    console.log(eventType, '->', timestamp, '/', duration);

                    if (eventType === 'ended' || eventType === 'complete') {
                        const nextEpisodeBtn = document.getElementById("nextEpisodeBtn");
                        if (nextEpisodeBtn) {
                            nextEpisodeBtn.click();
                        }
                    }

                    if (timestamp <= 0 || duration <= 0) return;

                    if (!shouldSync(timestamp, eventType)) return;

                    let progress = Math.floor((timestamp / duration) * 100);

                    // Snap to 100% if near end
                    if (progress > 95) progress = 100;

                    timestampInput.value = timestamp;
                    progressInput.value = progress;

                    form.requestSubmit();

                } catch (e) {
                    console.error("watch_sync error", e);
                }
            }

            window.addEventListener("message", sync);
        })();
    </script>
<?php
}
