<?php


load_files([
    'app/actions/auth_actions.php'
]);

function auth_login_state(): array
{
    return [
        'email' => '',
        'password' => '',
        'guard' => 'user',
        'error' => ''
    ];
}

function auth_login_action_submit(array &$state)
{
    // Delegate entirely to the Action controller
    auth_action_submit_login($state);
}

function auth_login_render(array $state)
{
    ?>
    <form data-submit="submit" data-loading-show=".data-loading-show" class="relative space-y-6">
        <?php form_loading_overlay('Authenticating...'); ?>

        <div class="mb-10 text-center lg:text-left">
            <h2 class="text-3xl font-bold text-on-surface mb-2 tracking-tight">Welcome Back</h2>
            <p class="text-on-surface-variant">Please enter your credentials to continue.</p>
        </div>

        <?= alert($state['error'] ?? '', 'error') ?>
        <?= alert($state['success'] ?? '', 'success') ?>

        <!-- Identity Input -->
        <div class="space-y-2">
            <label class="text-sm font-semibold uppercase tracking-widest text-on-surface-variant/80 ml-1">Email</label>
            <div class="relative group">
                <div
                    class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-on-surface-variant group-focus-within:text-primary transition-colors">
                    <span class="material-symbols-outlined text-xl">alternate_email</span>
                </div>
                <input type="text" data-model="email" value="<?= htmlspecialchars($state['email']) ?>"
                    class="w-full bg-surface-container-lowest border border-outline-variant/20 rounded py-4 pl-12 pr-4 text-primary placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary transition-all duration-300"
                    placeholder="you@email.com" required>
            </div>
        </div>

        <!-- Password Input -->
        <div class="space-y-2">
            <div class="flex justify-between items-center ml-1">
                <label class="text-sm font-semibold uppercase tracking-widest text-on-surface-variant/80">Password</label>
                <a class="text-xs font-bold text-primary hover:text-primary-container transition-colors uppercase tracking-wider"
                    href="#">Forgot?</a>
            </div>
            <div class="relative group">
                <div
                    class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-on-surface-variant group-focus-within:text-primary transition-colors">
                    <span class="material-symbols-outlined text-xl">lock</span>
                </div>
                <input type="password" data-model="password" value="<?= htmlspecialchars($state['password']) ?>"
                    class="w-full bg-surface-container-lowest border border-outline-variant/20 rounded py-4 pl-12 pr-12 text-primary placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary transition-all duration-300"
                    placeholder="••••••••" required>
                <button
                    class="absolute inset-y-0 right-0 pr-4 flex items-center text-on-surface-variant hover:text-on-surface transition-colors cursor-pointer"
                    type="button" aria-label="Toggle password visibility"
                    onclick="const i = this.parentElement.querySelector('input'); const s = this.querySelector('span'); if (i && s) { i.type = i.type === 'password' ? 'text' : 'password'; s.textContent = i.type === 'password' ? 'visibility' : 'visibility_off'; }">
                    <span class="material-symbols-outlined text-xl">visibility</span>
                </button>
            </div>
        </div>

        <!-- Login Button -->
        <button type="submit"
            class="w-full flex items-center justify-center gap-2 bg-gradient-to-r from-primary to-primary-dim py-4 rounded-full text-bg font-bold text-lg shadow-[0_8px_30px_rgba(204,151,255,0.3)] hover:shadow-[0_12px_40px_rgba(204,151,255,0.5)] active:scale-[0.98] transition-all duration-300 uppercase tracking-widest">
            <span>Enter Theater</span>
            <?php form_loading_spinner(); ?>
        </button>

        <!-- Footer Link -->
        <div class="pt-4">
            <p class="text-center text-on-surface-variant font-medium">
                New to the club?
                <a class="text-primary font-bold hover:underline ml-1 underline-offset-4 decoration-primary/30"
                    href="/register" data-prefetch>Create an Account</a>
            </p>
        </div>
    </form>
    <?php
}
