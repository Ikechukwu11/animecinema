/**
 * Wire Navigation Engine
 * Handles advanced navigation, layout switching, and history.
 */
export function initNav(Wire) {
    let isNavigating = false;

    Wire.navigate = async (url, pushState = true) => {
        if (isNavigating) return;
        isNavigating = true;

        // Lifecycle Event: navigating
        window.dispatchEvent(new CustomEvent('wire:navigating', { detail: { url }}));
        Wire.toggleLoading(true);

        try {
            const res = await fetch('/wire/update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    type: 'navigation', 
                    url, 
                    currentLayout: document.body.getAttribute('data-layout') || '' 
                })
            });

            const data = await res.json();
            
            // Redirect support
            if (data.redirectUrl) {
                return Wire.navigate(data.redirectUrl, true);
            }

            // Full Document Sync Logic
            if (data.html) {
                const parser = new DOMParser();
                const newDoc = parser.parseFromString(data.html, 'text/html');

                // 1. Sync Head
                syncHead(newDoc);

                // 2. Sync Body Content
                document.body.innerHTML = newDoc.body.innerHTML;
                
                // Copy body attributes
                Array.from(newDoc.body.attributes).forEach(attr => {
                    document.body.setAttribute(attr.name, attr.value);
                });

                // 3. Re-initialize Wire
                Wire.reinjectScripts(document.body);
                Wire.initLazyComponents(document.body);
            }

            if (pushState) {
                window.history.pushState({ url }, '', url);
            }

            // Lifecycle Event: navigated
            window.dispatchEvent(new CustomEvent('wire:navigated', { detail: { url, data }}));

        } catch (err) {
            console.error('Wire navigation failed:', err);
            window.location.href = url; // Fallback
        } finally {
            isNavigating = false;
            Wire.toggleLoading(false);
        }
    };

    function syncHead(newDoc) {
        document.title = newDoc.title;

        // Sync Link tags (Stylesheets)
        const currentLinks = Array.from(document.head.querySelectorAll('link'));
        const newLinks = Array.from(newDoc.head.querySelectorAll('link'));

        newLinks.forEach(newLink => {
            const exists = currentLinks.some(link => link.href === newLink.href && link.rel === newLink.rel);
            if (!exists) {
                document.head.appendChild(newLink.cloneNode(true));
            }
        });

        // Sync Style tags (Inline CSS)
        const currentStyles = Array.from(document.head.querySelectorAll('style'));
        const newStyles = Array.from(newDoc.head.querySelectorAll('style'));

        newStyles.forEach(newStyle => {
            const exists = currentStyles.some(s => s.textContent === newStyle.textContent);
            if (!exists) {
                document.head.appendChild(newStyle.cloneNode(true));
            }
        });

        // Sync Script tags (External & Inline)
        const currentScripts = Array.from(document.head.querySelectorAll('script'));
        const newScripts = Array.from(newDoc.head.querySelectorAll('script'));

        newScripts.forEach(newScript => {
            // CRITICAL: Skip core scripts already present in the initial head
            // to avoid multiple event listeners and initialization logic re-running.
            const isCoreScript = newScript.src && (
                newScript.src.includes('wire.js') || 
                newScript.src.includes('spa.js')
            );
            if (isCoreScript) return;

            // For others, check if they already exist
            const exists = currentScripts.some(s => {
                if (newScript.src) return s.src === newScript.src;
                return s.textContent === newScript.textContent;
            });

            if (!exists) {
                document.head.appendChild(newScript.cloneNode(true));
            }
        });
    }

    Wire.toggleLoading = (isLoading) => {
        const bar = document.getElementById('spa-progress');
        if (bar) {
            bar.style.display = isLoading ? 'block' : 'none';
            bar.style.transform = isLoading ? 'translateX(-50%)' : 'translateX(0%)';
        }
    };
}
