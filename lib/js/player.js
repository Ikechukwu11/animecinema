/**
 * AnimeCinema Watch Player Controller (ported from Electrobun Desktop)
 * Features:
 * - Instant server & audio switching without page reload
 * - Theater mode, Fullscreen, Reload, Prev/Next episode controls
 * - Keyboard shortcuts (Shift+P, Shift+N, T, R, F)
 * - Cross-provider postMessage progress sync + Auto-Next
 * - 50-episode range pagination & instant episode search
 */
(function () {
    const PREFS_KEY = 'animecinema_player_prefs_v1';
    const EPISODES_PER_RANGE = 100;

    function loadPrefs() {
        try {
            const raw = localStorage.getItem(PREFS_KEY);
            if (raw) return JSON.parse(raw);
        } catch (_e) {}
        return { server: null, lang: null, autoNext: true, autoSkip: true };
    }

    function savePrefs(patch) {
        const next = Object.assign(loadPrefs(), patch);
        try { localStorage.setItem(PREFS_KEY, JSON.stringify(next)); } catch (_e) {}
        return next;
    }

    function initWatchPlayer() {
        const root = document.getElementById('watch-workspace');
        const frame = document.getElementById('anime-player');
        if (!root || !frame || root.dataset.acInitialized === '1') return;
        root.dataset.acInitialized = '1';

        const animeId = Number(root.dataset.animeId || 0);
        const currentEp = Number(root.dataset.episode || 1);
        const totalEps = Number(root.dataset.totalEpisodes || 1);
        const animeTitle = root.dataset.animeTitle || '';
        const animeCover = root.dataset.animeCover || '';
        const isAuth = root.dataset.isAuth === '1';

        let prefs = loadPrefs();
        let activeServer = root.dataset.server || prefs.server || 'aniembed';
        let activeLang = root.dataset.lang || prefs.lang || 'dub';
        let theaterMode = false;
        let lastSyncTs = 0;
        let lastKnownTime = 0;
        let isPaused = false;
        let autoNextTriggered = false;

        function sendPlayerCommand(name, data = {}) {
            try {
                const targetOrigin = new URL(frame.src, window.location.origin).origin;
                frame.contentWindow?.postMessage({
                    source: 'aniembed',
                    version: 1,
                    type: 'command',
                    name,
                    requestId: 'ac_' + Date.now(),
                    data,
                }, targetOrigin);
            } catch (_e) {}
        }

        // 1. Server switcher
        const serverBtns = root.querySelectorAll('[data-stream-server]');
        serverBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const src = btn.getAttribute('data-stream-src');
                const key = btn.getAttribute('data-stream-server');
                if (!src || !key) return;
                activeServer = key;
                savePrefs({ server: key });
                frame.src = src;
                serverBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
                updateUrlParam('server', key);
            });
        });

        // 2. Transport controls
        const theaterBtn = document.getElementById('wp-theater-btn');
        const reloadBtn = document.getElementById('wp-reload-btn');
        const fsBtn = document.getElementById('wp-fs-btn');
        const autoNextBtn = document.getElementById('wp-autonext-btn');

        function syncAutoNextUi() {
            if (autoNextBtn) {
                autoNextBtn.classList.toggle('is-active', prefs.autoNext !== false);
            }
        }
        syncAutoNextUi();

        if (theaterBtn) {
            theaterBtn.addEventListener('click', () => {
                theaterMode = !theaterMode;
                root.classList.toggle('is-theater', theaterMode);
                theaterBtn.classList.toggle('is-active', theaterMode);
            });
        }

        if (reloadBtn) {
            reloadBtn.addEventListener('click', () => {
                const url = new URL(frame.src, window.location.origin);
                url.searchParams.set('_r', String(Date.now()));
                frame.src = url.toString();
            });
        }

        if (fsBtn) {
            fsBtn.addEventListener('click', () => {
                const container = document.getElementById('watch-player-container') || frame;
                if (!document.fullscreenElement) {
                    container.requestFullscreen?.().catch(() => {});
                } else {
                    document.exitFullscreen?.().catch(() => {});
                }
            });
        }

        if (autoNextBtn) {
            autoNextBtn.addEventListener('click', () => {
                prefs = savePrefs({ autoNext: !(prefs.autoNext !== false) });
                syncAutoNextUi();
            });
        }

        function updateUrlParam(key, val) {
            try {
                const url = new URL(window.location.href);
                url.searchParams.set(key, val);
                window.history.replaceState({ url: url.toString() }, '', url.toString());
                root.querySelectorAll('a[href*="/watch/"]').forEach((link) => {
                    try {
                        const u = new URL(link.getAttribute('href'), window.location.origin);
                        u.searchParams.set(key, val);
                        link.setAttribute('href', u.pathname + u.search);
                    } catch (_e) {}
                });
            } catch (_e) {}
        }

        function goToEpisode(ep) {
            if (ep < 1 || ep > totalEps) return;
            const target = `/watch/${animeId}?ep=${ep}&server=${encodeURIComponent(activeServer)}&lang=${encodeURIComponent(activeLang)}`;
            if (typeof window.spaNavigate === 'function') {
                window.spaNavigate(target);
            } else {
                window.location.href = target;
            }
        }

        // 3. Episode range pagination + search
        const rangeBar = document.getElementById('wp-ep-ranges');
        const epSearch = document.getElementById('wp-ep-search');
        const epCards = Array.from(root.querySelectorAll('[data-ep-card]'));
        let activeRange = Math.floor((currentEp - 1) / EPISODES_PER_RANGE);

        function filterEpisodes() {
            const q = (epSearch?.value || '').trim().toLowerCase();
            const start = activeRange * EPISODES_PER_RANGE + 1;
            const end = start + EPISODES_PER_RANGE - 1;

            epCards.forEach((card) => {
                const num = Number(card.dataset.epNumber || 0);
                const title = (card.dataset.epTitle || '').toLowerCase();
                let visible = true;
                if (q) {
                    visible = String(num).includes(q) || title.includes(q);
                } else {
                    visible = num >= start && num <= end;
                }
                card.classList.toggle('hidden', !visible);
            });
        }

        if (rangeBar && totalEps > EPISODES_PER_RANGE) {
            const numRanges = Math.ceil(totalEps / EPISODES_PER_RANGE);
            rangeBar.innerHTML = '';
            for (let i = 0; i < numRanges; i++) {
                const s = i * EPISODES_PER_RANGE + 1;
                const e = Math.min(totalEps, (i + 1) * EPISODES_PER_RANGE);
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = `${s}–${e}`;
                btn.className = 'stream-server-btn' + (i === activeRange ? ' is-active' : '');
                btn.addEventListener('click', () => {
                    activeRange = i;
                    rangeBar.querySelectorAll('button').forEach((b, idx) => b.classList.toggle('is-active', idx === i));
                    filterEpisodes();
                });
                rangeBar.appendChild(btn);
            }
            filterEpisodes();
        }

        if (epSearch) {
            epSearch.addEventListener('input', filterEpisodes);
        }

        // 4. Cross-provider postMessage progress sync + Auto-Next
        function syncProgress(timestamp, duration) {
            if (!isAuth || !animeId || timestamp <= 0) return;
            const now = Date.now();
            if (now - lastSyncTs < 15000) return;
            lastSyncTs = now;

            const pct = duration > 0 ? Math.min(100, Math.round((timestamp / duration) * 100)) : 0;
            fetch('/api/history/sync', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    anime_id: animeId,
                    episode: currentEp,
                    timestamp: Math.floor(timestamp),
                    progress: pct,
                    title: animeTitle,
                    cover_image: animeCover,
                }),
            }).catch(() => {});

            if (prefs.autoNext !== false && pct >= 95 && currentEp < totalEps && !autoNextTriggered) {
                autoNextTriggered = true;
                setTimeout(() => goToEpisode(currentEp + 1), 2500);
            }
        }

        function onMessage(event) {
            if (!document.getElementById('watch-workspace')) return;
            let data = event.data;
            if (typeof data === 'string') {
                try { data = JSON.parse(data); } catch (_e) { return; }
            }
            if (!data || typeof data !== 'object') return;

            // Handle AniEmbed native prev/next controls
            if (data.source === 'aniembed') {
                if (data.name === 'next' && currentEp < totalEps) {
                    goToEpisode(currentEp + 1);
                    return;
                }
                if (data.name === 'previous' && currentEp > 1) {
                    goToEpisode(currentEp - 1);
                    return;
                }
            }

            // Track play/pause & currentTime for Space/K and J/L shortcuts
            if (data.name === 'pause' || data.event === 'pause') isPaused = true;
            if (data.name === 'play' || data.event === 'play') isPaused = false;

            // Normalize across AniEmbed, AnimeEmbed, VidNest, TryEmbed, MegaPlay
            const payload = data.data || data;
            const currentTime = Number(payload.currentTime ?? payload.time ?? payload.timestamp ?? 0);
            const duration = Number(payload.duration ?? 0);
            if (currentTime > 0) lastKnownTime = currentTime;
            if (currentTime > 5) {
                syncProgress(currentTime, duration);
            }
            if ((data.event === 'ended' || data.name === 'ended' || payload.event === 'ended') && prefs.autoNext !== false && currentEp < totalEps && !autoNextTriggered) {
                autoNextTriggered = true;
                goToEpisode(currentEp + 1);
            }
        }

        if (!window.__animePlayerMsgBound) {
            window.__animePlayerMsgBound = true;
            window.addEventListener('message', onMessage);
        }

        // 5. Keyboard shortcuts
        if (!window.__animePlayerKeysBound) {
            window.__animePlayerKeysBound = true;
            window.addEventListener('keydown', (e) => {
                if (!document.getElementById('watch-workspace')) return;
                const tag = (e.target?.tagName || '').toLowerCase();
                if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable) return;

                if (e.shiftKey && e.key.toLowerCase() === 'p') {
                    e.preventDefault();
                    document.getElementById('wp-prev-btn')?.click();
                } else if (e.shiftKey && e.key.toLowerCase() === 'n') {
                    e.preventDefault();
                    document.getElementById('wp-next-btn')?.click();
                } else if (!e.ctrlKey && !e.metaKey && !e.altKey) {
                    const k = e.key.toLowerCase();
                    if (e.key === '[' || k === '[') {
                        e.preventDefault();
                        document.getElementById('wp-prev-btn')?.click();
                    } else if (e.key === ']' || k === ']') {
                        e.preventDefault();
                        document.getElementById('wp-next-btn')?.click();
                    } else if (e.code === 'Space' || k === 'k') {
                        e.preventDefault();
                        isPaused = !isPaused;
                        sendPlayerCommand(isPaused ? 'pause' : 'play');
                    } else if (k === 'j') {
                        e.preventDefault();
                        lastKnownTime = Math.max(0, lastKnownTime - 10);
                        sendPlayerCommand('seek', { time: lastKnownTime });
                    } else if (k === 'l') {
                        e.preventDefault();
                        lastKnownTime = lastKnownTime + 10;
                        sendPlayerCommand('seek', { time: lastKnownTime });
                    } else if (k === 't') {
                        e.preventDefault();
                        document.getElementById('wp-theater-btn')?.click();
                    } else if (k === 'r') {
                        e.preventDefault();
                        document.getElementById('wp-reload-btn')?.click();
                    } else if (k === 'f') {
                        e.preventDefault();
                        document.getElementById('wp-fs-btn')?.click();
                    } else if (e.key === 'Escape' && document.fullscreenElement) {
                        document.exitFullscreen?.().catch(() => {});
                    }
                }
            });
        }
    }

    // Boot on initial load + SPA navigation
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initWatchPlayer);
    } else {
        initWatchPlayer();
    }
    window.addEventListener('spa:navigated', initWatchPlayer);
    const obs = new MutationObserver(() => initWatchPlayer());
    obs.observe(document.documentElement, { childList: true, subtree: true });

    window.AnimePlayerPrefs = { load: loadPrefs, save: savePrefs };
})();

