<?php

function navbar_render(array $state)
{
    $user = $state['user'];
    $theme = $state['theme'];
    $theme_color = $state['theme_color'];
    $initials = $state['initials'];

    if (is_native_mobile()) {
        $bgColor = $state['backgroundColor'] ?? $state['background_color'] ?? $theme_color ?? null;
        $sbColor = $state['statusBarColor'] ?? $state['status_bar_color'] ?? $bgColor;

        // 0. Configure Status Bar if color provided
        if ($sbColor) {
            native_ui_set_statusbar($sbColor, $theme === 'dark' ? 'light' : 'dark');
        }

        // 1. Configure Native TopBar

        native_topbar('AnimeCinema', null, ['background_color' => $bgColor]);
        
        // Theme Toggle
        $next_theme = ($theme === 'dark' || trim($theme) === 'dark') ? 'light' : 'dark';
        $next_color = $state['brand_config'][$next_theme]['color'] ?? '#ffffff';
        
        native_topbar_action(
            $next_theme === 'light' ? 'light_mode' : 'dark_mode', 
            'theme_toggle_btn', 
            ['event' => 'theme:toggle', 'payload' => [
                'bg' => $next_color,
                'config' => $state['brand_config']
            ]]
        );

        native_topbar_action('search', 'search_btn', ['url' => '/anime/browse']);

        if ($user) {
            native_topbar_action('person', 'profile_btn', ['url' => '/profile']);
        } else {
            native_topbar_action('login', 'login_btn', ['url' => '/login']);
        }


        // 2. Configure Native Sidebar (Drawer)
        $sidebarItems = [
            ['label' => 'Home', 'icon' => 'home', 'url' => '/'],
            ['label' => 'Browse', 'icon' => 'explore', 'url' => '/anime/browse'],
            ['label' => 'Native Test', 'icon' => 'terminal', 'url' => '/native_test'],
        ];

        if ($user) {
            $sidebarItems[] = ['type' => 'side_nav_header', 'label' => 'Account'];
            $sidebarItems[] = ['label' => 'Watchlist', 'icon' => 'bookmark', 'url' => '/watchlist'];
            $sidebarItems[] = ['label' => 'History', 'icon' => 'history', 'url' => '/history'];
            $sidebarItems[] = ['label' => 'Profile', 'icon' => 'person', 'url' => '/profile'];
        }

        native_sidebar($sidebarItems, [
            'gestures_enabled' => false,
            'show_close_button' => true,
            'background_color' => $bgColor
        ]);

        // 3. Configure Native BottomBar
        $bottomItems = [
            ['label' => 'Home', 'icon' => 'home', 'url' => '/'],
            ['label' => 'Browse', 'icon' => 'search', 'url' => '/anime/browse'],
            ['label' => 'Sandbox', 'icon' => 'terminal', 'url' => '/native_test'],
        ];

        if ($user) {
            $bottomItems[] = ['label' => 'Watchlist', 'icon' => 'bookmark', 'url' => '/watchlist'];
            $bottomItems[] = ['label' => 'Profile', 'icon' => 'person', 'url' => '/profile'];
        } else {
            $bottomItems[] = ['label' => 'Login', 'icon' => 'login', 'url' => '/login'];
        }

        native_bottombar($bottomItems, ['background_color' => $bgColor]);

        return; // Suppress HTML navbar on native
    }
?>
    <nav class="w-full sticky top-0 z-50 glass-panel h-20 flex items-center justify-between px-8 transition-all duration-300">
        <div class="flex items-center gap-12">
            <a href="/" data-navigate class="md:text-2xl text-xl font-black text-glow bg-gradient-to-r from-primary to-primary-dim bg-clip-text text-transparent">
                AnimeCinema
            </a>

            <div class="hidden lg:flex items-center gap-8 font-headline tracking-tight">
                <a href="/" data-navigate class="text-on-surface hover:text-primary transition-colors font-bold">Home</a>
                <a href="/anime/browse" data-navigate class="text-on-surface-variant hover:text-primary transition-colors">Browse</a>
            </div>
        </div>

        <div class="flex items-center gap-6">
            <!-- Search Pill -->

            <div class="hidden md:flex items-center bg-surface-container-lowest border border-outline-variant/15 rounded-full py-0 w-64 focus-within:border-primary transition-all">
                <input
                    id="search-input"
                    onkeydown="if(event.key==='Enter' && this.value){navigate('/anime/browse?q='+encodeURIComponent(this.value))}"
                    type="text"
                    name="q"
                    placeholder="Search..."
                    class="w-full bg-transparent border-none focus:ring-0 text-sm px-4 placeholder:text-on-surface-variant font-medium text-on-surface">
                <button
                    onclick="let v=document.getElementById('search-input').value; if(v){navigate('/anime/browse?q='+encodeURIComponent(v))}"
                    class="hover:scale-105 active:scale-95 transition-all">
                    <span class="shadow-lg shadow-primary/20 p-2 rounded-full material-symbols-outlined text-on-surface-variant text-xs font-black text-glow bg-gradient-to-r from-primary to-primary-dim bg-clip-text text-transparent">search</span>
                </button>
            </div>

            <!-- Theme Switcher -->
            <button onclick="toggleTheme()" class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-surface-variant transition-all text-on-surface-variant">
                <span class="material-symbols-outlined"><?= $theme === 'dark' ? 'light_mode' : 'dark_mode' ?></span>
            </button>

            <!-- Auth Conditionals -->
            <?php if ($user): ?>
                <div class="flex items-center gap-6">
                    <div class="hidden lg:flex items-center gap-4">
                        <a href="/watchlist" data-navigate class="text-sm font-bold text-on-surface-variant hover:text-primary transition-colors">My List</a>
                        <a href="/history" data-navigate class="text-sm font-bold text-on-surface-variant hover:text-primary transition-colors">History</a>
                    </div>

                    <div class="relative inline-block text-left">

                        <!-- Avatar Button -->
                        <button
                            id="userDropdownBtn"
                            class="w-10 h-10 rounded-full bg-primary/10 border-2 border-primary/20 flex items-center justify-center hover:border-primary transition-all group">
                            <span class="text-primary font-black text-xs group-hover:scale-110 transition-transform">
                                <?= $initials ?>
                            </span>
                        </button>

                        <!-- Dropdown Menu -->
                        <div id="userDropdownMenu" class="user-dropdown hidden absolute right-0 mt-2 w-44 bg-surface-container-highest border border-outline-variant/20 rounded-xs shadow-[0_20px_50px_rgba(0,0,0,0.5)] z-[100] overflow-hidden backdrop-blur-3xl animate-fadeInUp">
                            <a href="/profile" data-navigate class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-surface-container-high hover:text-on-surface">
                                <span class="material-symbols-outlined text-sm">person</span>
                                Profile
                            </a>

                            <div class="border-t my-1"></div>
                            <?= component_render('auth_logout', [
                                'type' => 'navbar'
                            ]) ?>
                        </div>

                    </div>

                    <script>
                        function initUserDropdown() {
                            const btn = document.getElementById('userDropdownBtn');
                            const menu = document.getElementById('userDropdownMenu');

                            if (!btn || !menu) return;

                            // Prevent duplicate bindings
                            if (btn.dataset.bound) return;
                            btn.dataset.bound = "true";

                            btn.addEventListener('click', (e) => {
                                e.stopPropagation();
                                menu.classList.toggle('hidden');
                            });

                            document.addEventListener('click', () => {
                                menu.classList.add('hidden');
                            });

                            document.addEventListener('keydown', (e) => {
                                if (e.key === 'Escape') {
                                    menu.classList.add('hidden');
                                }
                            });
                        }
                        window.addEventListener('DOMContentLoaded', initUserDropdown);
                        window.addEventListener('wire:loaded', initUserDropdown);
                        window.addEventListener('wire:navigated', initUserDropdown);
                    </script>
                </div>
            <?php else: ?>
                <div class="flex items-center gap-4">
                    <a href="/login" data-navigate class="text-sm font-bold text-on-surface-variant hover:text-primary">Login</a>
                    <a href="/register" data-navigate class="btn-premium py-2 px-6">Join </a>
                </div>
            <?php endif; ?>
        </div>
    </nav>
<?php }
