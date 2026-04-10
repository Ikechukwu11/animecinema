<?php

/**
 * Component: Native Sandbox
 * A modular and interactive area for testing bridge features.
 * Demonstrates the 'Action' pattern for procedural bridge calls.
 */

function native_sandbox_state(array $props = [])
{
    return [
        'bg_color' => $props['backgroundColor'] ?? '#1a1a1a',
        'status_bar_color' => $props['statusBarColor'] ?? '#000000',
        'last_action' => 'Ready'
    ];
}

/**
 * Action: Update Status Bar
 * Demonstrates passing color and style data from the button click.
 */
function native_sandbox_action_update_statusbar(array &$state, string $color, string $style)
{
    $state['status_bar_color'] = $color;
    $state['last_action'] = "Set status bar to {$color} ({$style})";

    // Trigger the procedural bridge helper from the UI plugin
    native_ui_set_statusbar($color, $style, true);
    native_dialog_toast("Status bar updated: {$color}", 'short');
}

/**
 * Action: Trigger Haptic Interaction
 */
function native_sandbox_action_trigger_haptic(array &$state, string $type)
{
    $state['last_action'] = "Triggered {$type} haptic";
    
    // Trigger the procedural bridge helper from the Device plugin
    native_device_haptic($type);
}

/**
 * Action: Show a Native Toast
 */
function native_sandbox_action_show_toast(array &$state, string $message)
{
    $state['last_action'] = "Toast: {$message}";
    
    // Trigger the procedural bridge helper from the Dialog plugin
    native_dialog_toast($message, 'short');
}

function native_sandbox_render(array $state)
{
    $lastAction = $state['last_action'];
    $statusBarColor = $state['status_bar_color'];
?>
    <div class="flex flex-col gap-10">
        <!-- Status Header -->
        <div class="glass-panel p-6 rounded-2xl flex flex-col gap-4 border border-outline-variant/10">
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold opacity-50 uppercase tracking-widest text-primary">System Log</span>
                <span class="px-3 py-1 bg-primary/20 text-primary text-[10px] font-black rounded-full uppercase tracking-tighter">Live</span>
            </div>
            <p class="text-sm font-headline font-black text-glow tracking-tight truncate">
                <?= htmlspecialchars($lastAction) ?>
            </p>
        </div>

        <!-- System Controls -->
        <div class="flex flex-col gap-4 p-4 rounded-xl border border-outline-variant/10 bg-surface-container-low">
            <h3 class="text-xs font-black uppercase tracking-widest opacity-40">Haptic Feedback</h3>
            <div class="grid grid-cols-3 gap-3">
                <button type="button" 
                    data-click="trigger_haptic" 
                    data-args='["light"]'
                    class="py-3 glass-panel rounded-lg text-[10px] font-black uppercase tracking-widest active:scale-90 transition-all hover:border-primary/50">
                    Light
                </button>
                <button type="button" 
                    data-click="trigger_haptic" 
                    data-args='["medium"]'
                    class="py-3 glass-panel rounded-lg text-[10px] font-black uppercase tracking-widest active:scale-90 transition-all hover:border-primary/50">
                    Medium
                </button>
                <button type="button" 
                    data-click="trigger_haptic" 
                    data-args='["heavy"]'
                    class="py-3 glass-panel rounded-lg text-[10px] font-black uppercase tracking-widest active:scale-90 transition-all hover:border-primary/50">
                    Heavy
                </button>
            </div>
        </div>

        <!-- Aesthetic Sandbox -->
        <div class="flex flex-col gap-4 p-4 rounded-xl border border-outline-variant/10 bg-surface-container-low">
            <h3 class="text-xs font-black uppercase tracking-widest opacity-40">Status Bar Styling</h3>
            
            <p class="text-[10px] opacity-40 mb-2 italic">Click a preset to update the status bar with custom arguments passing to PHP.</p>

            <div class="grid grid-cols-2 gap-3">
                <button type="button" 
                    data-click="update_statusbar" 
                    data-args='["#FF0000", "light"]'
                    class="py-4 bg-red-900/20 border border-red-500/20 rounded-xl flex flex-col items-center gap-1 active:scale-[0.98] transition-all <?= $statusBarColor === '#FF0000' ? 'ring-2 ring-red-500/50' : '' ?>">
                    <span class="text-[10px] font-black uppercase tracking-widest">Glow Red</span>
                    <span class="text-[8px] opacity-60">Icon: Light</span>
                </button>

                <button type="button" 
                    data-click="update_statusbar" 
                    data-args='["#0000FF", "light"]'
                    class="py-4 bg-blue-900/20 border border-blue-500/20 rounded-xl flex flex-col items-center gap-1 active:scale-[0.98] transition-all <?= $statusBarColor === '#0000FF' ? 'ring-2 ring-blue-500/50' : '' ?>">
                    <span class="text-[10px] font-black uppercase tracking-widest">Neon Blue</span>
                    <span class="text-[8px] opacity-60">Icon: Light</span>
                </button>

                <button type="button" 
                    data-click="update_statusbar" 
                    data-args='["#FFFFFF", "dark"]'
                    class="py-4 bg-white/5 border border-white/10 rounded-xl flex flex-col items-center gap-1 active:scale-[0.98] transition-all <?= $statusBarColor === '#FFFFFF' ? 'ring-2 ring-white/50' : '' ?>">
                    <span class="text-[10px] font-black uppercase tracking-widest">Paper White</span>
                    <span class="text-[8px] opacity-60">Icon: Dark</span>
                </button>

                <button type="button" 
                    data-click="update_statusbar" 
                    data-args='["#000000", "light"]'
                    class="py-4 bg-black/40 border border-white/5 rounded-xl flex flex-col items-center gap-1 active:scale-[0.98] transition-all <?= $statusBarColor === '#000000' ? 'ring-2 ring-primary/50' : '' ?>">
                    <span class="text-[10px] font-black uppercase tracking-widest">Onyx Black</span>
                    <span class="text-[8px] opacity-60">Icon: Light</span>
                </button>
            </div>
        </div>

        <!-- Custom Toast -->
        <button type="button" 
            data-click="show_toast" 
            data-args='["Hello from Sandbox Action!"]'
            class="mt-4 w-full py-5 btn-premium rounded-2xl font-black text-xs uppercase tracking-widest shadow-2xl shadow-primary/20">
            Submit Test Action
        </button>
    </div>
<?php }
