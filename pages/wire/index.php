<?php

/**
 * Wire Test Page
 */
$layout = 'wire';
$seo = ['title' => 'Wire Architecture Test'];
?>

<div style="padding: 24px; text-align: center;">
    <h1>Wire Architecture Engine V2</h1>
    <p>This page is powered by the fully modular <strong>Wire Engine</strong>.</p>

    <div style="margin-top: 40px; display: flex; gap: 15px; justify-content: center;">
        <a href="/index" data-wire class="btn">Back to Index</a>
        <a href="/wire/admin/dashboard?mock_role=admin" data-wire class="btn btn-admin">Admin Dashboard</a>
        <a href="/wire/user/profile?mock_role=user" data-wire class="btn btn-user">User Profile</a>
    </div>

    <!-- Live Sync Test -->
    <div style="margin-top: 40px; border: 1px dashed #555; padding: 20px; border-radius: 12px;">
        <h3>Live Model Sync</h3>
        <input type="text" data-model="query" data-model.live placeholder="Type to sync..." class="form-control">
        <div style="margin-top: 10px;">
            Current State: <span id="state-echo"><?= $state['query'] ?? '...' ?></span>
        </div>
    </div>

    <!-- Component Action Test -->
    <div style="margin-top: 40px; border: 1px solid var(--accent-color); padding: 20px; border-radius: 12px;">
        <h3>Interactive Component</h3>
        <?= component_render('wishlist_btn', ['id' => 'wire-test', 'in_wishlist' => false]) ?>
    </div>

    <!-- Form Test -->
    <div style="margin-top: 40px;">
        <form data-submit="save" data-component="wire_form_test" style="border: 1px solid #333; padding: 20px; border-radius: 12px;">
            <h3>Declarative Form</h3>
            <input type="text" data-model="note" placeholder="Enter note..." class="form-control">
            <button type="submit" class="btn" style="margin-top: 10px;">Save via Wire</button>
        </form>
    </div>
</div>

<style>
    .btn {
        display: inline-block;
        padding: 12px 24px;
        background: var(--accent-color, #ff0055);
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 600;
    }
</style>