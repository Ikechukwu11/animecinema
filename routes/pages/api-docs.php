<?php
$layout = 'app';
$seo = ['title' => 'API Documentation - AnimeCinema'];
$apiBase = (defined('APP_BASE_URL') ? APP_BASE_URL : '') . '/api';
?>
<div class="max-w-5xl mx-auto px-6 lg:px-16 py-16 animate-fadeInUp">

    <header class="mb-10">
        <p class="text-primary font-bold uppercase tracking-widest text-xs mb-3">Developers</p>
        <h1 class="font-headline text-5xl font-black tracking-tightest mb-3">
            Anime<span class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-primary-dim">Cinema API</span>
        </h1>
        <p class="text-on-surface-variant font-medium max-w-2xl">
            A JSON API for the AnimeCinema catalogue, watchlist, and playback history.
            Version 1 &middot; base path <code class="px-1.5 py-0.5 rounded bg-surface-container text-primary"><?= htmlspecialchars($apiBase) ?></code>
        </p>
    </header>

    <section class="grid gap-6 md:grid-cols-2 mb-12">
        <div class="rounded-2xl bg-surface-container p-6 border border-outline-variant/30">
            <h2 class="font-headline text-xl font-bold mb-3 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">key</span> Authentication
            </h2>
            <p class="text-sm text-on-surface-variant mb-3">
                Send a Bearer token returned by <code class="text-primary">POST /api/auth/login</code>:
            </p>
            <pre class="text-xs bg-black/30 rounded-lg p-3 overflow-x-auto text-on-surface"><code>Authorization: Bearer &lt;token&gt;</code></pre>
            <p class="text-xs text-on-surface-variant mt-3">
                Browser sessions also work for same-origin requests. Tokens expire after 30 days.
            </p>
        </div>

        <div class="rounded-2xl bg-surface-container p-6 border border-outline-variant/30">
            <h2 class="font-headline text-xl font-bold mb-3 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">terminal</span> Quick start
            </h2>
            <pre class="text-xs bg-black/30 rounded-lg p-3 overflow-x-auto text-on-surface"><code>curl -X POST <?= htmlspecialchars($apiBase) ?>/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"user@example.com","password":"secret"}'</code></pre>
            <p class="text-xs text-on-surface-variant mt-3">
                Machine-readable catalog: <a class="text-primary underline" href="<?= htmlspecialchars($apiBase) ?>/docs"><?= htmlspecialchars($apiBase) ?>/docs</a>
            </p>
        </div>
    </section>

    <section class="mb-12">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-headline text-2xl font-black">Endpoints</h2>
            <span id="api-docs-count" class="text-xs text-on-surface-variant"></span>
        </div>
        <div id="api-docs-list" class="space-y-2">
            <p class="text-sm text-on-surface-variant">Loading endpoint catalog&hellip;</p>
        </div>
    </section>

    <section class="rounded-2xl bg-surface-container p-6 border border-outline-variant/30">
        <h2 class="font-headline text-xl font-bold mb-3">Errors</h2>
        <p class="text-sm text-on-surface-variant mb-3">Failures use a consistent shape and HTTP status:</p>
        <pre class="text-xs bg-black/30 rounded-lg p-3 overflow-x-auto text-on-surface"><code>{ "error": true, "message": "Human readable reason", "status": 422 }</code></pre>
    </section>

</div>

<script>
(function () {
    var list = document.getElementById('api-docs-list');
    var count = document.getElementById('api-docs-count');
    if (!list) return;

    fetch(<?= json_encode($apiBase . '/docs') ?>, { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            var endpoints = (data && data.endpoints) || [];
            if (!endpoints.length) {
                list.innerHTML = '<p class="text-sm text-on-surface-variant">No endpoints published.</p>';
                return;
            }
            if (count) count.textContent = endpoints.length + ' endpoints';

            var groups = {};
            endpoints.forEach(function (ep) {
                var group = ep.path.split('/')[2] || 'meta';
                (groups[group] = groups[group] || []).push(ep);
            });

            var html = '';
            Object.keys(groups).forEach(function (group) {
                html += '<h3 class="font-headline text-sm uppercase tracking-widest text-primary mt-6 mb-2">' + esc(group) + '</h3>';
                groups[group].forEach(function (ep) {
                    var authClass = ep.auth === 'public'
                        ? 'bg-green-500/15 text-green-400'
                        : 'bg-primary/15 text-primary';
                    html += '<div class="flex flex-wrap items-center gap-3 rounded-xl bg-surface-container px-4 py-3 border border-outline-variant/20">'
                        + '<span class="text-[11px] font-bold px-2 py-0.5 rounded bg-black/30 text-on-surface">' + esc(ep.method) + '</span>'
                        + '<code class="text-sm text-on-surface flex-1 min-w-[12rem]">' + esc(ep.path) + '</code>'
                        + '<span class="text-[10px] uppercase tracking-wider px-2 py-0.5 rounded ' + authClass + '">' + esc(ep.auth) + '</span>'
                        + '<span class="text-xs text-on-surface-variant w-full md:w-auto md:flex-1">' + esc(ep.summary) + '</span>'
                        + '</div>';
                });
            });
            list.innerHTML = html;
        })
        .catch(function () {
            list.innerHTML = '<p class="text-sm text-red-400">Could not load the endpoint catalog.</p>';
        });

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
})();
</script>
