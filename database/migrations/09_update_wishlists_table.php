<?php
require_once __DIR__ . '/../../core/database.php';

try {
    $db = db('default');
    
    // Add category column to wishlists table
    $db->exec("ALTER TABLE wishlists ADD COLUMN category TEXT DEFAULT 'plan_to_watch'");
    
    echo "Successfully updated wishlists table schema.\n";
} catch (Exception $e) {
    echo "Notice: " . $e->getMessage() . "\n";
}
