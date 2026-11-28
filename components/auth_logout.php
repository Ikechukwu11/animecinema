<?php

declare(strict_types=1);

function auth_logout_state(): array
{
    return [];
}

function auth_logout_action_submit()
{
    auth_logout('user');
    spa_event('redirect', ['url' => '/', 'replace' => true]);
}

function auth_logout_render(array $state)
{
    $type = $state['type'] ?? 'navbar';
?>
    <form data-submit.confirm="submit"
        data-confirm-title="Sign Out"
        data-confirm="Are you sure you want to end your current session?"
        data-confirm-yes="Yes, Sign Out"
        style="margin: 0;">
        <button type="submit"
            class="font-semibold cursor-pointer transition-colors
            text-red-500 border border-red-500/20
            bg-red-500/10 hover:bg-red-500/20 px-6 py-2 <?= !$type === 'navbar' ? 'rounded-lg' : 'w-full' ?>">
            Sign Out
        </button>
    </form>
<?php
}
