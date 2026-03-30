<?php
$layout = 'app';
$seo = ['title' => 'Login - AnimeCinema'];

if (auth_check('user')) {
    router_redirect('/');
}
?>
<style>
    .cinematic-bg {
        background-image: linear-gradient(to right, rgb(var(--bg-rgb)) 30%, rgb(var(--bg-rgb) / 0.4) 100%), url(https://lh3.googleusercontent.com/aida-public/AB6AXuCsYByrYMANt_lDU8f4HUaURAgEfxwffUS2QWdbS6bQRx5E_aMpt59eC0UlNMEkUkaZ0NVose5lMYtJD_fXFcK2WxSfdQpW8WTr5TfUG15k5OLY14CiZqNk_hEyF6UM6joHB8ndrcXlhomi4xotS44t_WnZqPSaNEu0lW_3MWZAaFxDOcsFDxg_CGOR3SDBbXwMqqUNsboLRJhheAAGCkvgIRW2FWkH28lDbYA191EDSKnN-GDiV_mVuJHZ89U06s9kah5NENiu2w);
        background-size: cover;
        background-position: center;
    }
</style>

<div class="fixed inset-0 cinematic-bg -z-10"></div>
<!-- Light Leak Effects -->
<div class="fixed -top-24 -right-24 w-96 h-96 bg-primary/20 blur-[120px] rounded-full -z-10"></div>
<div class="fixed -bottom-24 -left-24 w-96 h-96 bg-secondary/10 blur-[120px] rounded-full -z-10"></div>

<main class="min-h-[calc(100vh-80px)] flex items-center justify-center py-12 px-6">
    <div class="w-full max-w-6xl grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
        <!-- Left Column: Brand & Hero Messaging -->
        <div class="hidden lg:flex flex-col space-y-8">
            <div class="flex items-center space-x-3">
                <a href="/" data-navigate class="text-5xl pulse font-black text-glow bg-gradient-to-r from-primary to-primary-dim bg-clip-text text-transparent">
                    AnimeCinema
                </a>
            </div>
            <div class="space-y-4">
                <h1 class="text-6xl font-extrabold tracking-tight leading-none text-on-surface">
                    Cinema in its <br />
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-secondary">Purest Form.</span>
                </h1>
                <p class="text-on-surface-variant text-lg max-w-md leading-relaxed">
                    Experience curated masterpieces, exclusive premieres, and the magic of the silver screen from the comfort of your sanctuary.
                </p>
            </div>

        </div>

        <!-- Right Column: Login Form Panel -->
        <div class="flex justify-center lg:justify-end animate-fadeInUp">
            <div class="glass-panel w-full max-w-md p-8 md:p-10 rounded-3xl shadow-2xl border border-outline-variant/10">
                <!-- Mobile Logo -->
                <div class="lg:hidden flex justify-center mb-8">
                    <span class="text-3xl font-black text-glow bg-gradient-to-r from-primary to-primary-dim bg-clip-text text-transparent font-black tracking-tighter text-primary font-headline">AnimeCinema</span>
                </div>

                <?= component_render('auth_login', ['guard' => 'user']) ?>
            </div>
        </div>
    </div>
</main>