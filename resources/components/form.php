<?php

function form_state(): array {
    return [
        'name' => '',
        'email' => '',
        'message' => 'Typing below instantly syncs with server state!'
    ];
}

function form_render(array $state) {
    ?>
    <h2>Two-Way Databinding</h2>
    <p>Using <code>data-model</code>, inputs sync with component state instantly.</p>
    
    <div style="background: #eff6ff; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem;">
        <strong>Hello, <?= htmlspecialchars($state['name'] ?: 'Stranger') ?></strong><br>
        <small>Email: <?= htmlspecialchars($state['email']) ?></small><br>
        <p><em><?= htmlspecialchars($state['message']) ?></em></p>
    </div>
    
    <div style="margin-bottom: 1rem;">
        <label>Name</label>
        <input type="text" data-model="name" value="<?= htmlspecialchars($state['name']) ?>" placeholder="Enter Name...">
    </div>
    <div style="margin-bottom: 1rem;">
        <label>Email</label>
        <input type="text" data-model="email" value="<?= htmlspecialchars($state['email']) ?>" placeholder="Enter Email...">
    </div>
    
    <!-- Component loading overlay local entirely -->
    <span data-loading>Syncing databinding...</span>
    <?php
}
