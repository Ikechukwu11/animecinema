<?php
require_once __DIR__ . '/../../core/main/database.php';

try {
    // Add category to wishlists if not exists
    try {
        db('default')->exec("ALTER TABLE wishlists ADD COLUMN category TEXT DEFAULT 'plan_to_watch'");
        echo "Successfully added category to wishlists.\n";
    } catch (Exception $e) {
        echo "Column 'category' might already exist in wishlists.\n";
    }

    // Add profile fields to users if not exists
    $userCols = [
        "username"  => "TEXT",
        "theme"     => "TEXT DEFAULT 'dark'",
        "auto_play" => "INTEGER DEFAULT 1"
    ];

    foreach ($userCols as $col => $type) {
        try {
            db('default')->exec("ALTER TABLE users ADD COLUMN $col $type");
            echo "Successfully added $col to users.\n";
        } catch (Exception $e) {
            echo "Column '$col' might already exist in users.\n";
        }
    }
} catch (Exception $e) {
    echo "Error updating schema: " . $e->getMessage() . "\n";
}
