<?php
$layout = 'app';
$seo = ['title' => 'Register - AnimeCinema'];

if (auth_check('user')) {
    router_redirect('/');
}
?>
<style>
    .cinematic-bg-reg {
        background-image: linear-gradient(to right, rgb(var(--bg-rgb)) 30%, rgb(var(--bg-rgb) / 0.4) 100%), url(https://lh3.googleusercontent.com/aida-public/AB6AXuAiU-lVBZqbtH869gO81N19zTe5goIMwqSqRnkw5G_qJC3Ckd_QtG--IhjB5WpdQeTh-XgoSEeU8Ha0k2Kq45N_0iILCpXyr_KX_2PZmjSUi2-2V-DBmobVqC93o_7mev8zO525bsrEsbcMO6p1yYj1YZCe4DDCluQ2YpS_9ykTqHipRQVWlQX5sxiCjJ7EppVyEU1BXF7YpYgH6rUc-5G1UXozpDKdKu7GY6-OMPz1UANMU3S_NawfqJIXDjKCQveKWaR47xrRnw);
        background-size: cover;
        background-position: center;
    }
</style>

<div class="fixed inset-0 cinematic-bg-reg -z-10"></div>
<!-- Visual Spotlight Effect -->
<div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-primary/10 rounded-full blur-[120px] -z-10 pointer-events-none"></div>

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
                    Join the Elite <br />
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-secondary">Audience.</span>
                </h1>
                <p class="text-on-surface-variant text-lg max-w-md leading-relaxed">
                    Create your account and unlock exclusive access to the world's most curated cinematic library and premium streaming features.
                </p>
            </div>

        </div>

        <!-- Right Column: Registration Form Panel -->
        <div class="flex justify-center lg:justify-end animate-fadeInUp">
            <div class="glass-panel w-full max-w-md p-8 md:p-10 rounded-3xl shadow-2xl border border-outline-variant/10">
                <!-- Mobile Logo -->
                <div class="lg:hidden flex justify-center mb-8">
                    <span class="text-3xl font-black text-glow bg-gradient-to-r from-primary to-primary-dim bg-clip-text text-transparent font-black tracking-tighter text-primary font-headline">AnimeCinema</span>
                </div>

                <?= component_render('auth_register'); ?>
            </div>
        </div>
    </div>
</main>