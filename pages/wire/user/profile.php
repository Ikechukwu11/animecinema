<?php

/**
 * Wire User Profile
 */
$layout = 'wire_user';
auth_require('user');
$user = auth_user('user');
$seo = ['title' => 'Profile - ' . $user['username']];
?>

<div class="profile-container">
    <?= component_render('user_profile', ['user' => $user]) ?>
</div>

<script>
    console.log("👤 USER SCRIPT: Profile logic loaded.");

    // Demonstrate event subscription
    window.addEventListener('wire:action-received', (e) => {
        if (e.detail.component === 'profile_view') {
            console.log("👤 USER SCRIPT: Handled action in profile page context!");
        }
    });

    // Custom script injection check
    window.PROFILE_LOADED = true;
</script>

<style>
    .user-card {
        background: #111114;
        padding: 40px;
        border-radius: 20px;
        text-align: center;
        border: 1px solid #1a1a1e;
    }

    .avatar {
        width: 80px;
        height: 80px;
        background: var(--accent-color);
        border-radius: 50%;
        margin: 0 auto 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        font-weight: 800;
    }

    .btn {
        background: #222;
        color: #fff;
        border: 1px solid #333;
        padding: 12px 24px;
        border-radius: 12px;
        cursor: pointer;
        transition: 0.3s;
    }

    .btn:hover {
        background: #333;
    }
</style>