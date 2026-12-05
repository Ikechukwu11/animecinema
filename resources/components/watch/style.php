<style>
    .stream-server-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.42rem 0.85rem;
        border-radius: 9999px;
        border: 1px solid rgb(var(--theme-outline-rgb, 44 48 64));
        background: rgb(var(--theme-surface-high-rgb, 30 33 44) / 0.5);
        color: rgb(var(--theme-on-surface-rgb, 244 244 245));
        font-size: 0.68rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .stream-server-btn:hover {
        border-color: var(--ac-primary, #cc97ff);
        color: var(--ac-primary, #cc97ff);
    }
    .stream-server-btn.is-active {
        background: var(--ac-primary, #cc97ff);
        border-color: var(--ac-primary, #cc97ff);
        color: #0f172a;
    }
    #watch-workspace.is-theater .watch-grid {
        grid-template-columns: 1fr;
    }
    #watch-workspace.is-theater #watch-player-container {
        height: 82vh;
    }
    .watch-shortcuts-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.6rem 1.1rem;
        padding: 0.65rem 1rem;
        border-radius: 0.85rem;
        border: 1px solid rgb(var(--theme-outline-rgb, 44 48 64) / 0.6);
        background: rgb(var(--theme-surface-rgb, 19 21 28) / 0.7);
        font-size: 0.72rem;
        color: rgb(var(--theme-muted-rgb, 161 161 170));
    }
    .watch-shortcuts-bar .shortcut-hint {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        white-space: nowrap;
    }
    .watch-shortcuts-bar .shortcut-key,
    .watch-shortcuts-bar kbd {
        display: inline-block;
        padding: 0.14rem 0.45rem;
        border-radius: 0.35rem;
        border: 1px solid rgb(var(--theme-outline-rgb, 44 48 64));
        background: rgb(var(--theme-surface-high-rgb, 30 33 44));
        color: rgb(var(--theme-on-surface-rgb, 244 244 245));
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.68rem;
        font-weight: 700;
        line-height: 1.2;
    }
</style>

