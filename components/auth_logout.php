<?php

declare(strict_types=1);

function auth_logout_state(): array
{
    return [];
}

function auth_logout_action_submit()
{
    auth_logout('user');
    router_redirect('/', true);
}

function auth_logout_render(array $state)
{
?>
    <form data-submit.confirm="submit"
        data-confirm-title="Log Out Session"
        data-confirm="Are you sure you want to end your current session?"
        data-confirm-yes="Yes, Log Out"
        style="margin: 0;">
        <button type="submit" style="background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); padding: 0.75rem 1.5rem; border-radius: 0.5rem; font-weight: 600; cursor: pointer; transition: background 0.2s;" onmouseover="this.style.background='rgba(239, 68, 68, 0.2)'" onmouseout="this.style.background='rgba(239, 68, 68, 0.1)'">
            Log Out Session
        </button>
    </form>
<?php
}
