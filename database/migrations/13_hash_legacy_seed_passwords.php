<?php
declare(strict_types=1);

/**
 * One-off: hash the legacy plaintext seed passwords.
 *
 * Fresh installs are hashed by 05_seed_default_accounts.php. This migration
 * upgrades databases created before password hashing was introduced.
 * It only touches the two well-known demo rows and is safe to re-run.
 */
try {
    $seeds = [
        ['table' => 'users', 'email' => 'user@example.com', 'plain' => 'secret'],
        ['table' => 'admins', 'email' => 'admin@example.com', 'plain' => 'supersecret'],
    ];

    foreach ($seeds as $seed) {
        $row = model_find($seed['table'], $seed['email'], 'email');
        if (!$row) {
            continue;
        }

        $password = (string) ($row['password'] ?? '');
        $info = password_get_info($password);
        $isHash = !empty($info['algo']);

        if (!$isHash && $password === $seed['plain']) {
            db_query(
                "UPDATE {$seed['table']} SET password = ? WHERE id = ?",
                [password_hash($seed['plain'], PASSWORD_BCRYPT), (int) $row['id']]
            );
            echo "Hashed legacy seed password for {$seed['email']}.\n";
        }
    }
} catch (Exception $e) {
    echo "Notice: " . $e->getMessage() . "\n";
}
