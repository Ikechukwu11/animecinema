<?php
declare(strict_types=1);

/**
 * Auth guard configuration.
 * Defines available guards, their model loaders, and lookup functions.
 */
return [
    'guards' => [
        'user' => [
            'model'    => 'app/helpers/user_helpers.php',
            'by_id'    => 'user_find_by_id',
            'by_email' => 'user_find_by_email',
        ],
        // Future guards can be added here:
        // 'admin' => [
        //     'model'    => 'app/helpers/admin_helpers.php',
        //     'by_id'    => 'admin_find_by_id',
        //     'by_email' => 'admin_find_by_email',
        // ],
    ]
];
