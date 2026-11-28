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
</style>

