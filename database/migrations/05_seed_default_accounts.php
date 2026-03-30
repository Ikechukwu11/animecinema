<?php
require_once __DIR__ . '/../../core/database.php';

try {
    // Seed default data if tables are empty
    if (!model_find('users', 'user@example.com', 'email', 'default')) {
        model_create('users', ['email' => 'user@example.com', 'password' => 'secret'], 'default');
    }
    
    if (!model_find('admins', 'admin@example.com', 'email', 'default')) {
        model_create('admins', ['email' => 'admin@example.com', 'password' => 'supersecret'], 'default');
    }
    
    echo "Successfully seeded default testing accounts.\n";
} catch (Exception $e) {
    echo "Error seeding data: " . $e->getMessage() . "\n";
}
