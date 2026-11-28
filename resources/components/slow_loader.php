<?php

function slow_loader_state(): array {
    return ['loaded' => false];
}

function slow_loader_action_init(array &$state) {
    // Simulate a slow loading query
    sleep(1); 
    $state['loaded'] = true;
}

function slow_loader_render(array $state) {
    if (!$state['loaded']) {
        return; // Return nothing, meaning it will remain empty till init completes.
    }
    
    ?>
    <div style="padding: 1rem; border: 1px solid #10b981; border-radius: 0.5rem; background: #ecfdf5; color: #065f46;">
        <strong>Lazy Component Loaded!</strong>
        <p>This content was deferred and loaded 1 second after page render.</p>
    </div>
    <?php
}
