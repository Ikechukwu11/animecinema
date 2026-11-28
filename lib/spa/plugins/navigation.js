export default {
    install() {
        // Back/forward navigation
        window.addEventListener('popstate', async (e) => {
            if (e.state && e.state.url) {
                await navigate(e.state.url, false);
            }
        });

        // Link navigation
        document.body.addEventListener('click', (e) => {
            const link = e.target.closest('a[data-navigate], a[data-prefetch]');
            if (
                link &&
                link.origin === window.location.origin &&
                !link.hasAttribute('download') &&
                link.target !== '_blank'
            ) {
                e.preventDefault();
                navigate(link.href, true);
            }
        });

        // Prefetch
        const prefetchCache = new Map();

        document.body.addEventListener('mouseover', (e) => {
            const link = e.target.closest('a[data-prefetch]');
            if (link && !prefetchCache.has(link.href)) {
                const fetchPromise = fetchPage(link.href).catch(() => null);
                prefetchCache.set(link.href, fetchPromise);
            }
        });
    }
};