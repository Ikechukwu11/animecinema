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
        'last_action' => $_SESSION['sandbox_last_action'] ?? 'System Ready',
        'last_result' => $_SESSION['sandbox_last_result'] ?? 'None',
        'secure_key' => 'test_key',
        'secure_val' => 'secret_123'
    ];
}

/**
 * Action: Biometric
 */
function native_sandbox_action_biometric_prompt(array &$state)
{
    $state['last_action'] = "Biometric Prompt Requested";
    native_biometric_prompt("sandbox_auth");
}

/**
 * Action: Browser
 */
function native_sandbox_action_browser_open(array &$state, string $url)
{
    $state['last_action'] = "Opening Browser: $url";
    native_browser_open($url);
}

function native_sandbox_action_browser_in_app(array &$state, string $url)
{
    $state['last_action'] = "Opening In-App: $url";
    native_browser_in_app($url);
}

/**
 * Action: Camera & Gallery
 */
function native_sandbox_action_camera_photo(array &$state)
{
    $state['last_action'] = "Launching Camera (Photo)";
    native_camera_photo("sandbox_photo");
}

function native_sandbox_action_camera_picker(array &$state)
{
    $state['last_action'] = "Launching Gallery Picker";
    native_camera_pick('all', true, 5, "sandbox_picker");
}

/**
 * Action: Microphone
 */
function native_sandbox_action_mic_start(array &$state)
{
    $state['last_action'] = "Mic Recording Started";
    native_mic_record("sandbox_mic");
}

function native_sandbox_action_mic_stop(array &$state)
{
    $state['last_action'] = "Mic Recording Stopped";
    native_mic_stop();
}

function native_sandbox_action_mic_status(array &$state)
{
    $status = native_mic_status();
    $state['last_action'] = "Mic Status Checked";
    $state['last_result'] = "Status: " . $status;
}

/**
 * Action: Location
 */
function native_sandbox_action_location_get(array &$state)
{
    $state['last_action'] = "Geoloc Requested";
    native_location_get(true, "sandbox_gps");
}

function native_sandbox_action_location_perms(array &$state)
{
    $state['last_action'] = "Requesting Location Perms";
    native_location_request_permissions();
}

/**
 * Action: File Operations
 */
function native_sandbox_action_file_test(array &$state)
{
    $state['last_action'] = "Testing File Copy";
    // Using a dummy path for testing (must be valid in Android sandbox)
    $from = "/data/user/0/com.nativephp.mobile/files/source.txt";
    $to = "/data/user/0/com.nativephp.mobile/files/dest.txt";
    
    // Create a dummy file first via standard PHP if possible
    @file_put_contents($from, "Hello NativePHP!");
    
    $success = native_file_copy($from, $to);
    $state['last_result'] = $success ? "Copy Success: $to" : "Copy Failed";
}

/**
 * Action: Sharing
 */
function native_sandbox_action_share_test(array &$state)
{
    $state['last_action'] = "Sharing NativePHP URL";
    native_share_url("NativePHP Mobile", "Testing the new procedural share plugin!", "https://nativephp.com");
}

/**
 * Action: QR Scanner
 */
function native_sandbox_action_qr_scan(array &$state)
{
    $state['last_action'] = "Scanner Active";
    native_qr_scan("Align QR code within frame", false, ['qr'], "sandbox_qr");
}

/**
 * Action: Secure Storage
 */
function native_sandbox_action_secure_test(array &$state)
{
    $key = $state['secure_key'];
    $val = $state['secure_val'];
    native_secure_set($key, $val);
    $state['last_action'] = "Secure Storage Set: $key";
    
    $check = native_secure_get($key);
    $state['last_result'] = "Retrieved $key: " . ($check ?: 'NULL');
}

/**
 * Action: Device Features
 */
function native_sandbox_action_flashlight(array &$state)
{
    $state['last_action'] = "Toggling Flashlight";
    native_device_flashlight();
}

function native_sandbox_action_network_status(array &$state)
{
    $status = native_network_status();
    $state['last_action'] = "Network Status Checked";
    $state['last_result'] = json_encode($status);
}

function native_sandbox_action_app_settings(array &$state)
{
    $state['last_action'] = "Opening App Settings";
    native_system_app_settings();
}

/**
 * Action: Trigger Haptic Interaction
 */
function native_sandbox_action_trigger_haptic(array &$state, string $type)
{
    $state['last_action'] = "Triggered {$type} haptic";
    native_device_haptic($type);
}

/**
 * Action: Update Status Bar
 */
function native_sandbox_action_update_statusbar(array &$state, string $color, string $style)
{
    $state['status_bar_color'] = $color;
    $state['last_action'] = "Set status bar to {$color}";
    native_ui_set_statusbar($color, $style, true);
}

/**
 * Action: Show a Native Toast
 */
function native_sandbox_action_show_toast(array &$state, string $message)
{
    $state['last_action'] = "Toast: {$message}";
    native_dialog_toast($message, 'short');
}

function native_sandbox_render(array $state)
{
    $lastAction = $state['last_action'];
    $lastResult = $state['last_result'] ?? 'None';
?>
    <div class="flex flex-col gap-8 pb-10">
        <!-- Status Header -->
        <div class="glass-panel p-6 rounded-2xl flex flex-col gap-4 border border-outline-variant/10 shadow-2xl">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-black opacity-50 uppercase tracking-widest text-primary">Bridge Console</span>
                <span class="px-3 py-1 bg-primary/20 text-primary text-[8px] font-black rounded-full uppercase tracking-tighter animate-pulse">Online</span>
            </div>
            <div>
                <p class="text-[10px] uppercase opacity-40 font-bold mb-1">Last Action</p>
                <p class="text-sm font-headline font-black text-glow tracking-tight text-primary">
                    <?= htmlspecialchars($lastAction) ?>
                </p>
            </div>
            <div class="pt-2 border-t border-white/5">
                <p class="text-[10px] uppercase opacity-40 font-bold mb-1">Last Result</p>
                <p class="text-xs font-mono opacity-80 break-all leading-tight">
                    <?= htmlspecialchars($lastResult) ?>
                </p>
            </div>
        </div>

        <!-- Section: Authorization & Security -->
        <div class="flex flex-col gap-4">
            <h3 class="text-[10px] font-black uppercase tracking-[0.2em] opacity-30 px-2">Security & Identity</h3>
            <div class="grid grid-cols-2 gap-3">
                <button type="button" data-click="biometric_prompt" 
                    class="p-4 glass-panel rounded-xl flex flex-col items-center gap-2 active:scale-95 transition-all">
                    <span class="text-lg">🔐</span>
                    <span class="text-[10px] font-black uppercase tracking-widest">Biometric</span>
                </button>
                <button type="button" data-click="secure_test" 
                    class="p-4 glass-panel rounded-xl flex flex-col items-center gap-2 active:scale-95 transition-all">
                    <span class="text-lg">💾</span>
                    <span class="text-[10px] font-black uppercase tracking-widest">Secure Store</span>
                </button>
            </div>
        </div>

        <!-- Section: Media & Inputs -->
        <div class="flex flex-col gap-4">
            <h3 class="text-[10px] font-black uppercase tracking-[0.2em] opacity-30 px-2">Media & Capture</h3>
            <div class="grid grid-cols-3 gap-3">
                <button type="button" data-click="camera_photo" 
                    class="p-4 glass-panel rounded-xl flex flex-col items-center gap-2 active:scale-95 transition-all">
                    <span class="text-base">📸</span>
                    <span class="text-[8px] font-black uppercase tracking-tighter">Photo</span>
                </button>
                <button type="button" data-click="camera_picker" 
                    class="p-4 glass-panel rounded-xl flex flex-col items-center gap-2 active:scale-95 transition-all">
                    <span class="text-base">🖼️</span>
                    <span class="text-[8px] font-black uppercase tracking-tighter">Gallery</span>
                </button>
                <button type="button" data-click="qr_scan" 
                    class="p-4 glass-panel rounded-xl flex flex-col items-center gap-2 active:scale-95 transition-all">
                    <span class="text-base">🔍</span>
                    <span class="text-[8px] font-black uppercase tracking-tighter">Scanner</span>
                </button>
            </div>

            <div class="glass-panel p-4 rounded-xl flex flex-col gap-4">
                <div class="flex items-center justify-between border-b border-white/5 pb-2">
                    <span class="text-[10px] font-black uppercase tracking-widest opacity-60">Microphone Control</span>
                    <button type="button" data-click="mic_status" class="text-[8px] font-bold text-primary underline">Refresh Status</button>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" data-click="mic_start" class="py-3 bg-red-500/20 border border-red-500/30 rounded-lg text-[9px] font-black uppercase tracking-widest">REC Start</button>
                    <button type="button" data-click="mic_stop" class="py-3 bg-white/10 border border-white/20 rounded-lg text-[9px] font-black uppercase tracking-widest">REC Stop</button>
                </div>
            </div>
        </div>

        <!-- Section: System Web & Connectivity -->
        <div class="flex flex-col gap-4">
            <h3 class="text-[10px] font-black uppercase tracking-[0.2em] opacity-30 px-2">Connectivity & Web</h3>
            <div class="grid grid-cols-2 gap-3">
                <button type="button" data-click="browser_open" data-args='["https://google.com"]'
                    class="p-4 glass-panel border-l-4 border-l-blue-500 rounded-xl flex flex-col gap-1 active:scale-95 transition-all">
                    <span class="text-[10px] font-black uppercase tracking-widest">System URL</span>
                    <span class="text-[8px] opacity-40">External Browser</span>
                </button>
                <button type="button" data-click="browser_in_app" data-args='["https://nativephp.com"]'
                    class="p-4 glass-panel border-l-4 border-l-primary rounded-xl flex flex-col gap-1 active:scale-95 transition-all">
                    <span class="text-[10px] font-black uppercase tracking-widest">In-App URL</span>
                    <span class="text-[8px] opacity-40">Chrome Custom Tab</span>
                </button>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <button type="button" data-click="share_test" 
                    class="p-3 glass-panel rounded-xl flex items-center justify-center gap-2 active:scale-95 transition-all">
                    <span class="text-xs">📤</span>
                    <span class="text-[10px] font-black uppercase tracking-widest">Native Share</span>
                </button>
                <button type="button" data-click="network_status" 
                    class="p-3 glass-panel rounded-xl flex items-center justify-center gap-2 active:scale-95 transition-all">
                    <span class="text-xs">🌐</span>
                    <span class="text-[10px] font-black uppercase tracking-widest">Net Status</span>
                </button>
            </div>
        </div>

        <!-- Section: Hardware & OS -->
        <div class="flex flex-col gap-4">
            <h3 class="text-[10px] font-black uppercase tracking-[0.2em] opacity-30 px-2">Hardware & Utils</h3>
            <div class="grid grid-cols-2 gap-3">
                <button type="button" data-click="flashlight" 
                    class="p-4 glass-panel rounded-xl flex flex-col items-center gap-2 active:scale-95 transition-all">
                    <span class="text-base">💡</span>
                    <span class="text-[8px] font-black uppercase tracking-tighter">Torch</span>
                </button>
                <button type="button" data-click="location_get" 
                    class="p-4 glass-panel rounded-xl flex flex-col items-center gap-2 active:scale-95 transition-all">
                    <span class="text-base">📍</span>
                    <span class="text-[8px] font-black uppercase tracking-tighter">GPS</span>
                </button>
            </div>
            
            <div class="grid grid-cols-2 gap-3">
                <button type="button" data-click="location_perms" 
                    class="p-3 glass-panel rounded-xl flex items-center justify-center gap-2 active:scale-95 transition-all">
                    <span class="text-[10px] font-black uppercase tracking-widest text-primary">Location Perms</span>
                </button>
                <button type="button" data-click="file_test" 
                    class="p-3 glass-panel rounded-xl flex items-center justify-center gap-2 active:scale-95 transition-all">
                    <span class="text-[10px] font-black uppercase tracking-widest text-primary">File Test</span>
                </button>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <button type="button" data-click="app_settings" 
                    class="p-4 glass-panel rounded-xl flex flex-col items-center gap-2 active:scale-95 transition-all">
                    <span class="text-base">⚙️</span>
                    <span class="text-[8px] font-black uppercase tracking-tighter">Settings</span>
                </button>
            
            <div class="grid grid-cols-3 gap-3">
                <button type="button" data-click="trigger_haptic" data-args='["light"]'
                    class="py-3 glass-panel rounded-lg text-[9px] font-black uppercase tracking-widest active:bg-primary/20 transition-all">
                    Soft
                </button>
                <button type="button" data-click="trigger_haptic" data-args='["heavy"]'
                    class="py-3 glass-panel rounded-lg text-[9px] font-black uppercase tracking-widest active:bg-primary/20 transition-all">
                    Impact
                </button>
                <button type="button" data-click="show_toast" data-args='["Sandbox Ping!"]'
                    class="py-3 glass-panel rounded-lg text-[9px] font-black uppercase tracking-widest active:bg-primary/20 transition-all">
                    Toast
                </button>
            </div>
        </div>

        <!-- Bottom CTA -->
        <button type="button" data-click="update_statusbar" data-args='["#10b981", "light"]'
            class="w-full py-5 bg-gradient-to-r from-primary to-primary-dim rounded-2xl font-black text-[10px] uppercase tracking-[0.3em] shadow-2xl shadow-primary/40 active:scale-[0.98] transition-all">
            Execute System Reset
        </button>
    </div>

    <script>
        (function() {
            // Using more specific selectors based on the sandbox layout
            const consoleHeader = document.querySelector('.text-glow');
            const resultPanel = document.querySelector('.font-mono');

            document.addEventListener('native-event', function(e) {
                console.log('📡 [Sandbox] Received Native Event:', e.detail);
                
                if (consoleHeader) consoleHeader.textContent = e.detail.event;
                
                if (resultPanel) {
                    resultPanel.textContent = JSON.stringify(e.detail.payload, null, 2);
                    resultPanel.classList.add('animate-pulse');
                    setTimeout(() => resultPanel.classList.remove('animate-pulse'), 1000);
                }
            });
        })();
    </script>
<?php }
