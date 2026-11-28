/**
 * AnimeCinema Quick Search (Ctrl+K / Cmd+K)
 * Ported from Electrobun Desktop quick-search shortcut.
 */
(function () {
    if (window.__animeQuickSearchBound) return;
    window.__animeQuickSearchBound = true;

    function openQuickSearch() {
        let modal = document.getElementById('ac-quick-search-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'ac-quick-search-modal';
            modal.className = 'fixed inset-0 z-[100] hidden items-start justify-center pt-24 px-4 bg-black/70 backdrop-blur-md';
            modal.innerHTML = `
                <div class="w-full max-w-xl rounded-2xl border border-outline bg-surface-container shadow-2xl overflow-hidden">
                    <form id="ac-quick-search-form" class="flex items-center gap-3 px-4 py-3.5">
                        <span class="material-symbols-outlined text-primary">search</span>
                        <input id="ac-quick-search-input" type="text" autocomplete="off"
                            placeholder="Search anime titles... (Enter to browse, Esc to close)"
                            class="w-full bg-transparent text-main placeholder:text-muted outline-none text-sm font-medium" />
                        <kbd class="hidden sm:inline-block px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-surface-highest text-muted border border-outline">ESC</kbd>
                    </form>
                </div>
            `;
            document.body.appendChild(modal);

            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeQuickSearch();
            });

            const form = modal.querySelector('#ac-quick-search-form');
            const input = modal.querySelector('#ac-quick-search-input');
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const q = (input.value || '').trim();
                closeQuickSearch();
                const target = q ? `/anime/browse?q=${encodeURIComponent(q)}` : '/anime/browse';
                if (typeof window.spaNavigate === 'function') {
                    window.spaNavigate(target);
                } else {
                    window.location.href = target;
                }
            });
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        const input = modal.querySelector('#ac-quick-search-input');
        if (input) {
            input.value = '';
            setTimeout(() => input.focus(), 10);
        }
    }

    function closeQuickSearch() {
        const modal = document.getElementById('ac-quick-search-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    window.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            openQuickSearch();
        } else if (e.key === 'Escape') {
            closeQuickSearch();
        }
    });

    window.AnimeQuickSearch = { open: openQuickSearch, close: closeQuickSearch };

    // Delegated 100-per-tab range & search handler for lazy-loaded Details episode lists
    function applyDetailsEpisodesFilter(container, rangeIdx) {
        const searchInput = container.querySelector('[data-dep-search]');
        const q = (searchInput?.value || '').trim().toLowerCase();
        const activeRange = typeof rangeIdx === 'number'
            ? rangeIdx
            : Number(container.dataset.activeRange || 0);
        container.dataset.activeRange = String(activeRange);

        const start = activeRange * 100 + 1;
        const end = start + 99;
        const hasRanges = !!container.querySelector('[data-dep-ranges]');

        container.querySelectorAll('[data-dep-card]').forEach((card) => {
            const num = Number(card.dataset.depNumber || 0);
            const title = card.dataset.depTitle || '';
            const visible = q
                ? (String(num).includes(q) || title.includes(q))
                : (!hasRanges || (num >= start && num <= end));
            card.classList.toggle('hidden', !visible);
        });

        container.querySelectorAll('[data-dep-range]').forEach((btn) => {
            const isAct = Number(btn.dataset.depRange) === activeRange;
            btn.classList.toggle('bg-primary', isAct);
            btn.classList.toggle('text-bg', isAct);
            btn.classList.toggle('border-primary', isAct);
            btn.classList.toggle('bg-surface-container', !isAct);
            btn.classList.toggle('text-muted', !isAct);
        });
    }

    document.addEventListener('click', (e) => {
        const btn = e.target?.closest?.('[data-dep-range]');
        if (!btn) return;
        const container = btn.closest('[data-details-episodes]');
        if (container) applyDetailsEpisodesFilter(container, Number(btn.dataset.depRange || 0));
    });

    document.addEventListener('input', (e) => {
        const input = e.target?.closest?.('[data-dep-search]');
        if (!input) return;
        const container = input.closest('[data-details-episodes]');
        if (container) applyDetailsEpisodesFilter(container);
    });
})();

