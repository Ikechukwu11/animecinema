<?php
declare(strict_types=1);

/**
 * Create jwt_blacklist table for JWT revocation.
 */
try {
    db_exec("CREATE TABLE IF NOT EXISTS jwt_blacklist (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        token_hash TEXT NOT NULL UNIQUE,
        expires_at DATETIME
    )");
    echo "Created jwt_blacklist table.\n";
} catch (Exception $e) {
    echo "Notice: " . $e->getMessage() . "\n";
}
