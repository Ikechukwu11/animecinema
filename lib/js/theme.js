/**
 * AnimeCinema Theme Preset Engine (Full Electrobun Desktop Parity)
 * Converts hex palette tokens to RGB triplets for Tailwind opacity modifiers
 * so every bg-bg, bg-surface-container, text-primary, border-outline updates live.
 */
(function () {
    const STORAGE_KEY = 'animecinema_theme_v2';

    const PRESETS = {
        violet: {
            label: 'Cinema Violet',
            dark:  { primary: '#cc97ff', secondary: '#9333ea', accent: '#a855f7', bg: '#0b0c10', surface: '#13151c', surfaceHigh: '#1e212c', onSurface: '#f4f4f5', muted: '#a1a1aa', outline: '#2c3040' },
            light: { primary: '#7c3aed', secondary: '#6d28d9', accent: '#9333ea', bg: '#f8fafc', surface: '#ffffff', surfaceHigh: '#f1f5f9', onSurface: '#0f172a', muted: '#475569', outline: '#cbd5e1' },
        },
        crimson_noir: {
            label: 'Crimson Noir',
            dark:  { primary: '#e5192e', secondary: '#991b1b', accent: '#f59e0b', bg: '#0b0c0e', surface: '#121316', surfaceHigh: '#1c1e23', onSurface: '#f4f4f5', muted: '#a1a1aa', outline: '#272a30' },
            light: { primary: '#d91a2a', secondary: '#27272a', accent: '#d97706', bg: '#fafafa', surface: '#f4f4f5', surfaceHigh: '#e4e4e7', onSurface: '#18181b', muted: '#52525b', outline: '#d4d4d8' },
        },
        eva_01: {
            label: 'Eva Unit-01',
            dark:  { primary: '#8b5cf6', secondary: '#65a30d', accent: '#84cc16', bg: '#0d0b12', surface: '#15131c', surfaceHigh: '#201d2b', onSurface: '#f3f1f8', muted: '#a8a1b8', outline: '#2e293d' },
            light: { primary: '#6d28d9', secondary: '#4d7c0f', accent: '#65a30d', bg: '#faf9fc', surface: '#f5f3f7', surfaceHigh: '#e9e5f0', onSurface: '#1c1924', muted: '#575266', outline: '#d6cfe2' },
        },
        gojo_infinity: {
            label: 'Gojo Infinity',
            dark:  { primary: '#38bdf8', secondary: '#6366f1', accent: '#a855f7', bg: '#0a0e17', surface: '#111622', surfaceHigh: '#1a2233', onSurface: '#f1f5f9', muted: '#94a3b8', outline: '#263147' },
            light: { primary: '#0284c7', secondary: '#4f46e5', accent: '#7c3aed', bg: '#f8fafc', surface: '#f1f5f9', surfaceHigh: '#e2e8f0', onSurface: '#0f172a', muted: '#475569', outline: '#cbd5e1' },
        },
        miku_cyber: {
            label: 'Miku Cyber',
            dark:  { primary: '#14b8a6', secondary: '#ec4899', accent: '#f43f5e', bg: '#0a0f11', surface: '#11181a', surfaceHigh: '#1a2427', onSurface: '#f0f7f7', muted: '#96aba9', outline: '#263538' },
            light: { primary: '#0d9488', secondary: '#db2777', accent: '#e11d48', bg: '#f8fafa', surface: '#f1f6f6', surfaceHigh: '#e1eceb', onSurface: '#122121', muted: '#486361', outline: '#c8dad9' },
        },
        super_saiyan: {
            label: 'Super Saiyan',
            dark:  { primary: '#f59e0b', secondary: '#2563eb', accent: '#38bdf8', bg: '#0e0d0a', surface: '#171511', surfaceHigh: '#232019', onSurface: '#f7f5f0', muted: '#aba393', outline: '#332e24' },
            light: { primary: '#d97706', secondary: '#1d4ed8', accent: '#0284c7', bg: '#fbf9f5', surface: '#f6f4ef', surfaceHigh: '#eae5dc', onSurface: '#1f1b14', muted: '#615a4c', outline: '#d8d0c2' },
        },
        sakura_bloom: {
            label: 'Sakura Bloom',
            dark:  { primary: '#ec4899', secondary: '#9333ea', accent: '#f472b6', bg: '#100c0f', surface: '#181317', surfaceHigh: '#251d23', onSurface: '#f7f0f4', muted: '#b09ea9', outline: '#362b33' },
            light: { primary: '#db2777', secondary: '#7e22ce', accent: '#e11d48', bg: '#fcf9fb', surface: '#f7f2f5', surfaceHigh: '#ede3e8', onSurface: '#24171e', muted: '#66525c', outline: '#dbcbd4' },
        },
        emerald_forest: {
            label: 'Emerald Forest',
            dark:  { primary: '#10b981', secondary: '#059669', accent: '#34d399', bg: '#0a0f0d', surface: '#111815', surfaceHigh: '#19241f', onSurface: '#eff7f3', muted: '#95ab9f', outline: '#25362e' },
            light: { primary: '#059669', secondary: '#0f766e', accent: '#d97706', bg: '#f8fbf9', surface: '#f1f6f3', surfaceHigh: '#e1ece6', onSurface: '#12211a', muted: '#496356', outline: '#c8dbd1' },
        },
        shonen_flame: {
            label: 'Shonen Flame',
            dark:  { primary: '#f97316', secondary: '#dc2626', accent: '#fbbf24', bg: '#100c0a', surface: '#181311', surfaceHigh: '#251d19', onSurface: '#f7f2ef', muted: '#b09f95', outline: '#362b25' },
            light: { primary: '#ea580c', secondary: '#b91c1c', accent: '#d97706', bg: '#fcf9f7', surface: '#f7f3f0', surfaceHigh: '#ece4df', onSurface: '#241914', muted: '#66554b', outline: '#dbd0c8' },
        },
        synthwave_84: {
            label: 'Synthwave 84',
            dark:  { primary: '#f43f5e', secondary: '#7c3aed', accent: '#22d3ee', bg: '#0d0b13', surface: '#15121d', surfaceHigh: '#211c2d', onSurface: '#f5f2f8', muted: '#a79fb8', outline: '#302840' },
            light: { primary: '#e11d48', secondary: '#6d28d9', accent: '#0891b2', bg: '#faf8fc', surface: '#f4f2f8', surfaceHigh: '#e7e3f0', onSurface: '#1c1726', muted: '#5a526b', outline: '#d5cee3' },
        },
        akira_neo: {
            label: 'Neo-Tokyo 88',
            dark:  { primary: '#ef233c', secondary: '#0096c7', accent: '#ffb703', bg: '#0a0c10', surface: '#12151b', surfaceHigh: '#1b2029', onSurface: '#edf2f4', muted: '#949ba6', outline: '#282f3c' },
            light: { primary: '#dc2626', secondary: '#0284c7', accent: '#eab308', bg: '#f9fafb', surface: '#f3f4f6', surfaceHigh: '#e5e7eb', onSurface: '#111827', muted: '#4b5563', outline: '#d1d5db' },
        },
        edgerunner_gold: {
            label: 'Edgerunner',
            dark:  { primary: '#fcee09', secondary: '#00f0ff', accent: '#00f0ff', bg: '#0b0c0e', surface: '#131519', surfaceHigh: '#1d2026', onSurface: '#f3f4f6', muted: '#9ca3af', outline: '#2b303a' },
            light: { primary: '#ca8a04', secondary: '#0891b2', accent: '#06b6d4', bg: '#fafaf8', surface: '#f4f4f2', surfaceHigh: '#e6e6e1', onSurface: '#181816', muted: '#575751', outline: '#d4d4ce' },
        },
    };

    function hexToRgb(hex) {
        const clean = String(hex || '').replace('#', '');
        const full = clean.length === 3
            ? clean.split('').map((c) => c + c).join('')
            : clean;
        const n = parseInt(full, 16);
        if (Number.isNaN(n)) return '204 151 255';
        return `${(n >> 16) & 255} ${(n >> 8) & 255} ${n & 255}`;
    }

    function loadState() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY) || localStorage.getItem('animecinema_theme_v1');
            if (raw) {
                const parsed = JSON.parse(raw);
                return {
                    preset: PRESETS[parsed.preset] ? parsed.preset : 'violet',
                    scheme: parsed.scheme === 'light' ? 'light' : 'dark',
                };
            }
        } catch (_e) {}
        return { preset: 'violet', scheme: localStorage.getItem('theme') === 'light' ? 'light' : 'dark' };
    }

    function syncPresetButtons(activePreset) {
        document.querySelectorAll('[data-theme-preset]').forEach((btn) => {
            const isActive = btn.getAttribute('data-theme-preset') === activePreset;
            btn.classList.toggle('ring-2', isActive);
            btn.classList.toggle('ring-primary', isActive);
            btn.classList.toggle('border-primary', isActive);
        });
    }

    function applyTheme(state) {
        const presetObj = PRESETS[state.preset] || PRESETS.violet;
        const t = presetObj[state.scheme] || presetObj.dark;
        const html = document.documentElement;

        html.setAttribute('data-theme', state.scheme);
        html.setAttribute('data-preset', state.preset);
        html.classList.toggle('dark', state.scheme === 'dark');

        html.style.setProperty('--theme-primary-rgb', hexToRgb(t.primary));
        html.style.setProperty('--theme-secondary-rgb', hexToRgb(t.secondary));
        html.style.setProperty('--theme-accent-rgb', hexToRgb(t.accent));
        html.style.setProperty('--theme-bg-rgb', hexToRgb(t.bg));
        html.style.setProperty('--theme-surface-rgb', hexToRgb(t.surface));
        html.style.setProperty('--theme-surface-high-rgb', hexToRgb(t.surfaceHigh));
        html.style.setProperty('--theme-on-surface-rgb', hexToRgb(t.onSurface));
        html.style.setProperty('--theme-muted-rgb', hexToRgb(t.muted));
        html.style.setProperty('--theme-outline-rgb', hexToRgb(t.outline));
        html.style.setProperty('--ac-primary', t.primary);

        const meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', t.primary);

        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
            localStorage.setItem('theme', state.scheme);
            document.cookie = `theme=${state.scheme}; path=/; max-age=31536000; SameSite=Lax`;
            document.cookie = `theme_preset=${state.preset}; path=/; max-age=31536000; SameSite=Lax`;
        } catch (_e) {}

        syncPresetButtons(state.preset);
        window.dispatchEvent(new CustomEvent('animecinema:theme-change', { detail: state }));
    }

    applyTheme(loadState());

    window.addEventListener('spa:navigated', () => syncPresetButtons(loadState().preset));
    document.addEventListener('DOMContentLoaded', () => syncPresetButtons(loadState().preset));

    window.AnimeTheme = {
        PRESETS,
        getState() { return loadState(); },
        setPreset(preset) {
            if (!PRESETS[preset]) return;
            const st = loadState();
            st.preset = preset;
            applyTheme(st);
        },
        setScheme(scheme) {
            const st = loadState();
            st.scheme = scheme === 'light' ? 'light' : 'dark';
            applyTheme(st);
        },
        toggleScheme() {
            const st = loadState();
            st.scheme = st.scheme === 'dark' ? 'light' : 'dark';
            applyTheme(st);
            return st.scheme;
        },
    };

    window.toggleTheme = function () {
        return window.AnimeTheme.toggleScheme();
    };
})();
