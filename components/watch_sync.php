<?php

declare(strict_types=1);
load_files([
    'actions/watch_actions.php'
]);

function watch_sync_action_sync_progress(array &$state)
{
    watch_action_sync_progress($state);
}

// Return empty to silently sync
function watch_sync_render(array $state)
{
    return "";
}
