<?php



load_files([
    'app/actions/watch_actions.php'
]);

/**
 * STATE
 */
function watch_sync_state(array $props = [])
{
    return [
        'anime_id' => (int) ($props['anime_id'] ?? 0),
        'episode' => (int) ($props['episode'] ?? 1),
        'user_id' => auth_check('user') ? auth_user('user')['id'] : null,
        'anime_title' => $props['anime_title'] ?? '',
        'anime_cover' => $props['anime_cover'] ?? '',
        'throttle_ms' => (int) ($props['throttle_ms'] ?? 8000),
    ];
}

/**
 * ACTION
 */
function watch_sync_action_sync_progress(array &$state)
{
    if (!$state['user_id'])
        return;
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
    <form id="watch-sync-form" data-submit="sync_progress" style="display:none;">
        <input type="hidden" data-model="scroll" value="false">
        <input type="hidden" data-model="anime_id" value="<?= $state['anime_id'] ?>">
        <input type="hidden" data-model="episode" value="<?= $state['episode'] ?>">
        <input type="hidden" data-model="timestamp" value="0">
        <input type="hidden" data-model="progress" value="0">
        <input type="hidden" data-model="anime_title" value="<?= htmlspecialchars($state['anime_title']) ?>">
        <input type="hidden" data-model="anime_cover" value="<?= htmlspecialchars($state['anime_cover']) ?>">
    </form>

    <script>
        (function () {
            // The SPA re-runs this script after every navigation and after each
            // action response, so replace the previous listener instead of
            // stacking duplicates or bailing out on a stale form reference.
            if (window._watchSyncHandler) {
                window.removeEventListener("message", window._watchSyncHandler);
                window._watchSyncHandler = null;
            }

            function getForm() {
                return document.getElementById("watch-sync-form");
            }

            let lastSent = 0;
            let lastTimestamp = 0;

            const MIN_INTERVAL = 60 * 1000; // 1 minute
            const MIN_DELTA = 60; // 60 seconds progress

            // Only trust messages from the supported embed origins.
            const allowedOrigins = [
                "https://animeembed.com",
                "https://megaplay.buzz",
                "https://tryembed.us.cc",
                "https://vidnest.fun",
                "https://www.animeembed.com",
                "https://www.megaplay.buzz",
                "https://www.tryembed.us.cc",
                "https://www.vidnest.fun",
                window.location.origin
            ];

            function originAllowed(origin) {
                if (!origin) return true; // some embedded webviews omit it
                return allowedOrigins.indexOf(origin) !== -1;
            }

            function shouldSync(timestamp, eventType) {
                const now = Date.now();

                if (eventType === "pause" || eventType === "ended" || eventType === "complete") {
                    lastSent = 0;
                    return true;
                }

                if (now - lastSent < MIN_INTERVAL) return false;
                if (Math.abs(timestamp - lastTimestamp) < MIN_DELTA) return false;

                lastTimestamp = timestamp;
                lastSent = now;
                return true;
            }

            /**
             * Read a clock out of a provider payload. Providers use different
             * key names for the same two numbers, so accept all known aliases.
             */
            function readClock(data) {
                if (!data || typeof data !== "object") {
                    return { timestamp: 0, duration: 0 };
                }

                const duration = Number(data.duration || data.total || 0);
                let timestamp = Number(
                    data.currentTime ?? data.time ?? data.position ?? data.seconds ??
                    data.watched ?? 0
                );

                // Some AnimeEmbed events only carry a percentage.
                if ((!timestamp || timestamp < 0) && typeof data.progress === "number" && duration > 0) {
                    timestamp = (data.progress / 100) * duration;
                }

                return {
                    timestamp: Math.max(0, Math.floor(timestamp || 0)),
                    duration: Math.max(0, Math.floor(duration || 0))
                };
            }

            /**
             * Normalize the four player event dialects into one shape.
             */
            function readPayload(event) {
                let payload = event.data;

                if (typeof payload === "string") {
                    try {
                        payload = JSON.parse(payload);
                    } catch (e) {
                        return null;
                    }
                }

                if (!payload || typeof payload !== "object") return null;

                // AnimeEmbed: { channel: "animeembed", version: 1, event, data }
                if (payload.channel === "animeembed") {
                    const clock = readClock(payload.data);
                    return {
                        eventType: payload.event || "",
                        timestamp: clock.timestamp,
                        duration: clock.duration
                    };
                }

                // MegaPlay: { channel: "megacloud", event: "time", time, duration }
                // or { type: "watching-log", currentTime, duration }
                if (payload.channel === "megacloud" || payload.type === "watching-log") {
                    const clock = readClock(payload.data || payload);
                    return {
                        eventType: payload.event || payload.type || "",
                        timestamp: clock.timestamp,
                        duration: clock.duration
                    };
                }

                // TryEmbed / VidNest: { type: "PLAYER_EVENT", data: { event, currentTime, duration } }
                if (payload.type === "PLAYER_EVENT") {
                    const data = payload.data || {};
                    const clock = readClock(data);
                    return {
                        eventType: data.event || "",
                        timestamp: clock.timestamp,
                        duration: clock.duration
                    };
                }

                // VidNest: { type: "MEDIA_DATA", data: { progress: { watched, duration } } }
                if (payload.type === "MEDIA_DATA" && payload.data && payload.data.progress) {
                    const clock = readClock(payload.data.progress);
                    return {
                        eventType: "timeupdate",
                        timestamp: clock.timestamp,
                        duration: clock.duration
                    };
                }

                return null;
            }

            function sync(event) {
                try {
                    if (!originAllowed(event.origin)) return;

                    // Only listen to the active player frame, never other frames
                    // (ads, injected widgets) that happen to share an origin.
                    const frame = document.getElementById("anime-player");
                    if (frame && event.source && event.source !== frame.contentWindow) return;

                    const info = readPayload(event);
                    if (!info) return;

                    const eventType = info.eventType;
                    const timestamp = info.timestamp;
                    const duration = info.duration;

                    if (eventType === "ended" || eventType === "complete") {
                        const nextEpisodeBtn = document.getElementById("nextEpisodeBtn");
                        if (nextEpisodeBtn) nextEpisodeBtn.click();
                    }

                    if (timestamp <= 0 || duration <= 0) return;

                    // Resolve the form at call time: the SPA may have replaced it
                    // with a fresh render since this listener was installed.
                    const form = getForm();
                    if (!form) return;

                    if (!shouldSync(timestamp, eventType)) return;

                    let progress = Math.floor((timestamp / duration) * 100);
                    if (progress > 95) progress = 100;

                    const timestampInput = form.querySelector('[data-model="timestamp"]');
                    const progressInput = form.querySelector('[data-model="progress"]');
                    if (!timestampInput || !progressInput) return;

                    timestampInput.value = timestamp;
                    progressInput.value = progress;

                    form.requestSubmit();
                } catch (e) {
                    console.error("watch_sync error", e);
                }
            }

            window._watchSyncHandler = sync;
            window.addEventListener("message", sync);
        })();
    </script>

    <?php
}
