<?php
require_once __DIR__ . '/../../core/database.php';

try {
    $db = db('default');
    
    // Add columns to users table
    // SQLite doesn't support multiple columns in one ALTER TABLE, so we do them individually
    $db->exec("ALTER TABLE users ADD COLUMN username TEXT");
    $db->exec("ALTER TABLE users ADD COLUMN theme TEXT DEFAULT 'dark'");
    $db->exec("ALTER TABLE users ADD COLUMN auto_play INTEGER DEFAULT 1");
    
    echo "Successfully updated users table schema.\n";
} catch (Exception $e) {
    // If columns already exist, this will error, but that's fine for simple procedural scripts
    echo "Notice: " . $e->getMessage() . "\n";
}
