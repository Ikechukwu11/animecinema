<?php
declare(strict_types=1);

/**
 * Create api_tokens table for opaque token auth (mobile API).
 */
try {
    db_exec("CREATE TABLE IF NOT EXISTS api_tokens (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        name TEXT DEFAULT 'mobile',
        token TEXT NOT NULL UNIQUE,
        guard TEXT DEFAULT 'user',
        expires_at DATETIME,
        last_used_at DATETIME,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    echo "Created api_tokens table.\n";
} catch (Exception $e) {
    echo "Notice: " . $e->getMessage() . "\n";
}
