<?php


load_files([
    'app/actions/auth_actions.php'
]);

function auth_register_state(array $props = []): array
{
    return [
        'username' => '',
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
    <form data-submit="submit" data-loading-show=".data-loading-show" class="relative space-y-6">
        <?php form_loading_overlay('Creating account...'); ?>

        <div class="mb-10 text-center">
            <h1 class="text-3xl font-extrabold tracking-tight text-on-surface mb-2 font-headline">Begin the Journey</h1>
            <p class="text-on-surface-variant text-sm font-body">Create your account to unlock cinematic worlds.</p>
        </div>

        <?= alert($state['error'] ?? '', 'error') ?>
        <?= alert($state['success'] ?? '', 'success') ?>

        <!-- Username Field -->
        <div class="space-y-2">
            <label class="block text-xs font-bold uppercase tracking-widest text-primary" for="username">Username</label>
            <div class="relative group">
                <span
                    class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg group-focus-within:text-primary transition-colors">person</span>
                <input type="text" id="username" data-model="username"
                    value="<?= htmlspecialchars($state['username'] ?? '') ?>"
                    class="w-full bg-surface-container-lowest border border-outline-variant text-primary rounded px-12 py-3.5 focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all outline-none placeholder:text-on-surface-variant/40 font-body"
                    placeholder="animecinema" required>
            </div>
        </div>

        <!-- Email Field -->
        <div class="space-y-2">
            <label class="block text-xs font-bold uppercase tracking-widest text-primary" for="email">Email Address</label>
            <div class="relative group">
                <span
                    class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg group-focus-within:text-primary transition-colors">mail</span>
                <input type="email" id="email" data-model="email" value="<?= htmlspecialchars($state['email']) ?>"
                    class="w-full bg-surface-container-lowest border border-outline-variant text-primary  rounded px-12 py-3.5 focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all outline-none placeholder:text-on-surface-variant/40 font-body"
                    placeholder="you@email.com" required>
            </div>
        </div>

        <!-- Password Field -->
        <div class="space-y-2">
            <label class="block text-xs font-bold uppercase tracking-widest text-primary" for="password">Password</label>
            <div class="relative group">
                <span
                    class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg group-focus-within:text-primary transition-colors">lock</span>
                <input type="password" id="password" data-model="password"
                    value="<?= htmlspecialchars($state['password']) ?>"
                    class="w-full bg-surface-container-lowest border border-outline-variant text-primary  rounded px-12 py-3.5 focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all outline-none placeholder:text-on-surface-variant/40 font-body"
                    placeholder="••••••••" required>
                <button
                    type="button"
                    aria-label="Toggle password visibility"
                    class="absolute inset-y-0 right-0 pr-4 flex items-center text-outline hover:text-on-surface transition-colors cursor-pointer"
                    onclick="const i = this.parentElement.querySelector('input'); const s = this.querySelector('span'); if (i && s) { i.type = i.type === 'password' ? 'text' : 'password'; s.textContent = i.type === 'password' ? 'visibility' : 'visibility_off'; }">
                    <span class="material-symbols-outlined text-xl">visibility</span>
                </button>
            </div>
        </div>

        <!-- Primary Action -->
        <button type="submit"
            class="w-full bg-primary hover:bg-primary-dim active:scale-[0.98] text-bg font-bold py-4 rounded-full shadow-lg shadow-primary/30 transition-all duration-300 uppercase tracking-widest text-sm flex items-center justify-center gap-2">
            <span>Create Account</span>
            <?php form_loading_spinner(); ?>
        </button>

        <!-- Secondary Action -->
        <div class="mt-8 text-center">
            <p class="text-on-surface-variant text-sm font-body">
                Already part of the audience?
                <a class="text-primary font-bold hover:text-primary-dim transition-colors ml-1 inline-flex items-center group"
                    href="/login" data-prefetch>
                    Log In
                    <span
                        class="material-symbols-outlined text-sm ml-0.5 group-hover:translate-x-1 transition-transform">chevron_right</span>
                </a>
            </p>
        </div>
    </form>
    <?php
}
