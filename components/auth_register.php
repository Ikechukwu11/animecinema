<?php

declare(strict_types=1);
load_files([
    'actions/auth_actions.php'
]);

function auth_register_state(array $props = []): array
{
    return [
        'email' => '',
        'password' => '',
        'error' => ''
    ];
}

function auth_register_action_submit(array &$state)
{
    auth_action_submit_register($state);
}

function auth_register_render(array $state)
{
?>
    <form class="space-y-6" onsubmit="event.preventDefault(); triggerAction(this.closest('[data-component]'), 'submit');">
        <div class="mb-10 text-center">
            <h1 class="text-3xl font-extrabold tracking-tight text-on-surface mb-2 font-headline">Begin the Journey</h1>
            <p class="text-on-surface-variant text-sm font-body">Create your account to unlock cinematic worlds.</p>
        </div>

        <?php if ($state['error']): ?>
            <div class="auth-error mb-6">
                <?= htmlspecialchars($state['error']) ?>
            </div>
        <?php endif; ?>

        <!-- Username Field -->
        <div class="space-y-2">
            <label class="block text-xs font-bold uppercase tracking-widest text-primary" for="username">Username</label>
            <div class="relative group">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg group-focus-within:text-primary transition-colors">person</span>
                <input
                    type="text"
                    id="username"
                    data-model="username"
                    value="<?= htmlspecialchars($state['username'] ?? '') ?>"
                    class="w-full bg-surface-container-lowest border border-outline-variant text-on-surface rounded px-12 py-3.5 focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all outline-none placeholder:text-on-surface-variant/40 font-body"
                    placeholder="cinemaphile_99"
                    required>
            </div>
        </div>

        <!-- Email Field -->
        <div class="space-y-2">
            <label class="block text-xs font-bold uppercase tracking-widest text-primary" for="email">Email Address</label>
            <div class="relative group">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg group-focus-within:text-primary transition-colors">mail</span>
                <input
                    type="email"
                    id="email"
                    data-model="email"
                    value="<?= htmlspecialchars($state['email']) ?>"
                    class="w-full bg-surface-container-lowest border border-outline-variant text-on-surface rounded px-12 py-3.5 focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all outline-none placeholder:text-on-surface-variant/40 font-body"
                    placeholder="viewer@aether.com"
                    required>
            </div>
        </div>

        <!-- Password Field -->
        <div class="space-y-2">
            <label class="block text-xs font-bold uppercase tracking-widest text-primary" for="password">Password</label>
            <div class="relative group">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg group-focus-within:text-primary transition-colors">lock</span>
                <input
                    type="password"
                    id="password"
                    data-model="password"
                    value="<?= htmlspecialchars($state['password']) ?>"
                    class="w-full bg-surface-container-lowest border border-outline-variant text-on-surface rounded px-12 py-3.5 focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all outline-none placeholder:text-on-surface-variant/40 font-body"
                    placeholder="••••••••"
                    required>
                <span class="absolute right-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline cursor-pointer hover:text-on-surface" onclick="const i = this.previousElementSibling; i.type = i.type === 'password' ? 'text' : 'password'; this.innerText = i.type === 'password' ? 'visibility' : 'visibility_off';">visibility</span>
            </div>
        </div>

        <!-- Primary Action -->
        <button type="submit" class="w-full bg-primary hover:bg-primary-dim active:scale-[0.98] text-white font-bold py-4 rounded-full shadow-lg shadow-primary/30 transition-all duration-300 uppercase tracking-widest text-sm flex items-center justify-center gap-2">
            <span>Create Account</span>
            <span class="material-symbols-outlined text-lg">arrow_forward</span>
        </button>

        <div data-loading class="loading-text">Registering...</div>

        <!-- Secondary Action -->
        <div class="mt-8 text-center">
            <p class="text-on-surface-variant text-sm font-body">
                Already part of the audience?
                <a class="text-primary font-bold hover:text-primary-dim transition-colors ml-1 inline-flex items-center group" href="/login" data-prefetch>
                    Log In
                    <span class="material-symbols-outlined text-sm ml-0.5 group-hover:translate-x-1 transition-transform">chevron_right</span>
                </a>
            </p>
        </div>
    </form>
<?php
}
