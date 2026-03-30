<?php

function counter_state(): array {
    return ['count' => 0];
}

function counter_action_increment(array &$state, int $amount = 1) {
    $state['count'] += $amount;
}

function counter_action_decrement(array &$state) {
    $state['count']--;
}

function counter_render(array $state) {
    ?>
    <h2>Counter Component</h2>
    <p>A simple interactive component verifying state persistence.</p>
    <div style="font-size: 2rem; font-weight: bold; margin: 1rem 0;">
        Count: <?= $state['count'] ?>
    </div>
    
    <!-- Action bindings -->
    <button data-action="decrement">-1</button>
    <button data-action="increment" data-args="[1]">+1</button>
    <button data-action="increment" data-args="[5]">+5</button>
    
    <!-- Loading indicator -->
    <div data-loading style="color: blue;">Processing...</div>
    <?php
}
