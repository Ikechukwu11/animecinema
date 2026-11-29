/**
 * AnimeCinema Host-Page Hijack & Popup Guard (Non-Sandboxed)
 * Protects the parent watch page from rogue window.open() calls and
 * unexpected _blank external link hijacks without applying iframe sandbox.
 */
(function () {
    if (window.__animePlayerShieldInstalled) return;
    window.__animePlayerShieldInstalled = true;

    const ALLOWED_HOSTS = [
        window.location.hostname,
        'aniembed.se',
        'megaplay.buzz',
        'animeembed.com',
        'tryembed.com',
        'tryembed.us.cc',
        'vidnest.fun',
        'megacloud.tv',
        'megacloud.blog',
        'rapid-cloud.co',
        'vidstream.pro',
        'player.videasy.net',
        'vidsrc.cc',
    ];

    let blockedCount = 0;

    function isWatchPage() {
        return !!document.getElementById('anime-player');
    }

    function isAllowedUrl(raw) {
        try {
            const parsed = new URL(String(raw), window.location.href);
            if (parsed.origin === window.location.origin) return true;
            const host = parsed.hostname.toLowerCase();
            return ALLOWED_HOSTS.some((h) => host === h || host.endsWith('.' + h));
        } catch (_e) {
            return false;
        }
    }

    function recordBlocked(reason, url) {
        blockedCount++;
        const badge = document.getElementById('wp-shield-count');
        if (badge) {
            badge.textContent = `${blockedCount} blocked`;
        }
        window.dispatchEvent(new CustomEvent('animecinema:shield-blocked', {
            detail: { reason, url, count: blockedCount },
        }));
    }

    // 1. Guard parent window.open on watch pages
    const origOpen = window.open;
    window.open = function (url) {
        if (isWatchPage() && url && !isAllowedUrl(url)) {
            recordBlocked('window.open', String(url));
            return null;
        }
        return origOpen.apply(window, arguments);
    };

    // 2. Block rogue _blank external anchor hijacks on watch pages
    document.addEventListener('click', function (event) {
        if (!isWatchPage()) return;
        const anchor = event.target && event.target.closest ? event.target.closest('a') : null;
        if (!anchor) return;
        const href = anchor.getAttribute('href') || '';
        const target = (anchor.getAttribute('target') || '').toLowerCase();
        if (target === '_blank' && href && !href.startsWith('#') && !isAllowedUrl(href)) {
            event.preventDefault();
            event.stopPropagation();
            recordBlocked('anchor-hijack', href);
        }
    }, true);

    window.AnimePlayerShield = {
        getBlockedCount() { return blockedCount; },
        reset() { blockedCount = 0; },
    };
})();

