<?php
declare(strict_types=1);

load_files(['app/actions/auth_actions.php']);

function profile_page_state(array $props = []): array
{
    return [
        'tab' => (string) ($props['tab'] ?? 'profile'),
    ];
}

function profile_page_render(array $state): void
{
    $user = auth_user('user');
    $displayName = $user['username'] ?? explode('@', $user['email'])[0];
    $tab = (string) ($state['tab'] ?? 'profile');
    $navItems = [
        'profile'  => ['icon' => 'person',  'label' => 'Profile Details'],
        'security' => ['icon' => 'lock',    'label' => 'Security'],
        'general'  => ['icon' => 'tune',    'label' => 'General Settings'],
        'danger'   => ['icon' => 'warning', 'label' => 'Danger Zone'],
    ];
    $presets = [
        'violet'          => ['label' => 'Cinema Violet',  'color' => '#cc97ff'],
        'crimson_noir'    => ['label' => 'Crimson Noir',   'color' => '#e5192e'],
        'eva_01'          => ['label' => 'Eva Unit-01',    'color' => '#8b5cf6'],
        'gojo_infinity'   => ['label' => 'Gojo Infinity',  'color' => '#38bdf8'],
        'miku_cyber'      => ['label' => 'Miku Cyber',     'color' => '#14b8a6'],
        'super_saiyan'    => ['label' => 'Super Saiyan',   'color' => '#f59e0b'],
        'sakura_bloom'    => ['label' => 'Sakura Bloom',   'color' => '#ec4899'],
        'emerald_forest'  => ['label' => 'Emerald Forest', 'color' => '#10b981'],
        'shonen_flame'    => ['label' => 'Shonen Flame',   'color' => '#f97316'],
        'synthwave_84'    => ['label' => 'Synthwave 84',   'color' => '#f43f5e'],
        'akira_neo'       => ['label' => 'Neo-Tokyo 88',   'color' => '#ef233c'],
        'edgerunner_gold' => ['label' => 'Edgerunner',     'color' => '#fcee09'],
    ];
    ?>
    <div class="settings-page max-w-[1400px] mx-auto px-6 lg:px-16 py-16 animate-fadeInUp">
        <header class="mb-12">
            <h1 class="font-headline text-5xl font-black tracking-tightest mb-3">
                Account <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-primary-dim">Settings</span>
            </h1>
            <p class="text-on-surface-variant font-medium">Manage your profile, security, and application preferences.</p>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
            <aside class="lg:col-span-3 space-y-1">
                <?php foreach ($navItems as $key => $item): ?>
                    <a href="/profile?tab=<?= $key ?>" data-navigate
                        class="flex items-center gap-4 px-6 py-4 rounded-2xl font-bold transition-all <?= ($tab === $key) ? 'bg-primary/10 text-primary' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface' ?>">
                        <span class="material-symbols-outlined text-[20px]"><?= $item['icon'] ?></span>
                        <span><?= $item['label'] ?></span>
                    </a>
                <?php endforeach; ?>
            </aside>

            <main class="lg:col-span-9 space-y-8">
                <?php if ($tab === 'profile'): ?>
                    <section class="bg-surface-container rounded-[2rem] p-8 md:p-12 shadow-2xl relative overflow-hidden">
                        <div class="flex items-center gap-8 mb-12">
                            <div class="w-28 h-28 rounded-3xl bg-gradient-to-br from-primary/20 to-primary-dim/20 flex items-center justify-center shrink-0">
                                <span class="text-4xl font-black text-primary"><?= strtoupper(substr($displayName, 0, 1)) ?></span>
                            </div>
                            <div>
                                <h2 class="text-2xl font-black mb-1"><?= htmlspecialchars($displayName) ?></h2>
                                <p class="text-on-surface-variant text-sm"><?= htmlspecialchars($user['email']) ?></p>
                                <span class="inline-block mt-2 text-[10px] font-black uppercase tracking-widest bg-primary/10 text-primary px-3 py-1 rounded-lg">
                                    <?= htmlspecialchars($user['role'] ?? 'Member') ?>
                                </span>
                            </div>
                        </div>

                        <form spark:submit="call:auth_action_update_profile" class="space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-on-surface-variant">Display Name</label>
                                    <input type="text" name="username" value="<?= htmlspecialchars($user['username'] ?? $displayName) ?>"
                                        class="w-full bg-surface-container-low rounded-2xl px-5 py-4 text-sm font-bold focus:ring-2 focus:ring-primary/50 transition-all">
                                </div>
                                <div class="space-y-2">
                                    <label class="text-[10px] font-black uppercase tracking-[0.2em] text-on-surface-variant">Email Address</label>
                                    <input type="email" value="<?= htmlspecialchars($user['email']) ?>"
                                        class="w-full bg-surface-container-low rounded-2xl px-5 py-4 text-sm font-bold opacity-50 cursor-not-allowed" readonly>
                                </div>
                            </div>
                            <div data-feedback class="hidden"></div>
                            <div class="flex justify-end gap-4 pt-4">
                                <button type="reset" class="px-8 py-3 text-sm font-black text-on-surface-variant hover:text-on-surface transition-colors">Discard</button>
                                <button type="submit" class="px-10 py-3 bg-primary text-bg rounded-2xl font-black text-sm hover:scale-105 active:scale-95 transition-all shadow-lg shadow-primary/20">
                                    Save Profile
                                </button>
                            </div>
                        </form>
                    </section>

                <?php elseif ($tab === 'security'): ?>
                    <section class="bg-surface-container rounded-[2rem] p-8 md:p-12 shadow-2xl">
                        <h2 class="font-headline text-2xl font-black mb-2">Change Password</h2>
                        <p class="text-on-surface-variant text-sm mb-10">Use a strong, unique password you don't use on other sites.</p>
                        <form spark:submit="call:auth_action_update_password" class="space-y-6 max-w-lg">
                            <div class="space-y-2">
                                <label class="text-[10px] font-black uppercase tracking-[0.2em] text-on-surface-variant">Current Password</label>
                                <input type="password" name="current_password" autocomplete="current-password"
                                    class="w-full bg-surface-container-low rounded-2xl px-5 py-4 text-sm font-bold focus:ring-2 focus:ring-primary/50 transition-all"
                                    placeholder="Enter your current password">
                            </div>
                            <div class="space-y-2">
                                <label class="text-[10px] font-black uppercase tracking-[0.2em] text-on-surface-variant">New Password</label>
                                <input type="password" name="new_password" autocomplete="new-password"
                                    class="w-full bg-surface-container-low rounded-2xl px-5 py-4 text-sm font-bold focus:ring-2 focus:ring-primary/50 transition-all"
                                    placeholder="At least 6 characters">
                            </div>
                            <div class="space-y-2">
                                <label class="text-[10px] font-black uppercase tracking-[0.2em] text-on-surface-variant">Confirm New Password</label>
                                <input type="password" name="confirm_password" autocomplete="new-password"
                                    class="w-full bg-surface-container-low border border-outline-variant/20 rounded-2xl px-5 py-4 text-sm font-bold focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all"
                                    placeholder="Repeat new password">
                            </div>
                            <div data-feedback class="hidden"></div>
                            <button type="submit" class="w-full md:w-auto px-10 py-3 bg-primary text-bg rounded-2xl font-black text-sm hover:scale-105 active:scale-95 transition-all shadow-lg shadow-primary/20">
                                Update Password
                            </button>
                        </form>
                    </section>

                <?php elseif ($tab === 'general'): ?>
                    <section class="bg-surface-container rounded-[2rem] p-8 md:p-12 shadow-2xl">
                        <h2 class="font-headline text-2xl font-black mb-2">App Preferences</h2>
                        <p class="text-on-surface-variant text-sm mb-10">Control your viewing experience and display settings.</p>

                        <form spark:submit="call:auth_action_update_settings" class="space-y-8">
                            <div class="flex items-center justify-between py-6 border-b border-outline-variant/10">
                                <div>
                                    <h3 class="font-bold text-base mb-1">Display Theme</h3>
                                    <p class="text-on-surface-variant text-sm">Choose your preferred color scheme across the platform.</p>
                                </div>
                                <div class="flex gap-3">
                                    <label class="relative cursor-pointer" onclick="window.AnimeTheme && window.AnimeTheme.setScheme('dark')">
                                        <input type="radio" name="theme" value="dark" <?= ($user['theme'] ?? 'dark') === 'dark' ? 'checked' : '' ?> class="sr-only peer">
                                        <div class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-surface-container-highest peer-checked:bg-primary/10 transition-all font-bold text-sm peer-checked:text-primary">
                                            <span class="material-symbols-outlined text-sm">dark_mode</span> Dark
                                        </div>
                                    </label>
                                    <label class="relative cursor-pointer" onclick="window.AnimeTheme && window.AnimeTheme.setScheme('light')">
                                        <input type="radio" name="theme" value="light" <?= ($user['theme'] ?? 'dark') === 'light' ? 'checked' : '' ?> class="sr-only peer">
                                        <div class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-surface-container-highest peer-checked:bg-primary/10 transition-all font-bold text-sm peer-checked:text-primary">
                                            <span class="material-symbols-outlined text-sm">light_mode</span> Light
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <div class="py-6 border-b border-outline-variant/10 space-y-4">
                                <div>
                                    <h3 class="font-bold text-base mb-1">Theme Palette</h3>
                                    <p class="text-on-surface-variant text-sm">Pick an anime-inspired color preset. Applied instantly across the app.</p>
                                </div>
                                <div class="flex flex-wrap gap-3" id="profile-theme-presets">
                                    <?php foreach ($presets as $pKey => $pInfo): ?>
                                        <button type="button"
                                            data-theme-preset="<?= $pKey ?>"
                                            onclick="window.AnimeTheme && window.AnimeTheme.setPreset('<?= $pKey ?>')"
                                            class="flex items-center gap-2.5 px-4 py-2.5 rounded-xl bg-surface-container-highest border border-outline-variant/20 hover:border-primary transition-all text-xs font-bold">
                                            <span class="w-3.5 h-3.5 rounded-full shrink-0" style="background: <?= $pInfo['color'] ?>;"></span>
                                            <span><?= $pInfo['label'] ?></span>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="flex items-center justify-between py-6">
                                <div>
                                    <h3 class="font-bold text-base mb-1">Auto-play Next Episode</h3>
                                    <p class="text-on-surface-variant text-sm">Automatically advance to the next episode when one ends.</p>
                                </div>
                                <input type="checkbox" name="auto_play" value="1" <?= !empty($user['auto_play']) ? 'checked' : '' ?> class="rounded text-primary focus:ring-primary">
                            </div>

                            <div data-feedback class="hidden"></div>
                            <button type="submit" class="px-10 py-3 bg-primary text-bg rounded-2xl font-black text-sm hover:scale-105 active:scale-95 transition-all shadow-lg shadow-primary/20">
                                Save Preferences
                            </button>
                        </form>
                    </section>

                <?php else: ?>
                    <section class="bg-surface-container rounded-[2rem] p-8 md:p-12 shadow-2xl border border-error/20">
                        <h2 class="font-headline text-2xl font-black text-error mb-2">Danger Zone</h2>
                        <p class="text-on-surface-variant text-sm mb-8">Sign out of your account on this device.</p>
                        <a href="/logout" class="inline-flex items-center gap-2 px-8 py-3 rounded-2xl bg-error/15 text-error font-black text-xs uppercase tracking-widest hover:bg-error hover:text-white transition-all">
                            <span class="material-symbols-outlined text-sm">logout</span>
                            Sign Out
                        </a>
                    </section>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <?php
}

