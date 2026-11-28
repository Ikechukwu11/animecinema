<?php
require_once __DIR__ . '/../../core/database.php';

try {
    // Seed default data if tables are empty
    if (!model_find('users', 'user@example.com', 'email', 'default')) {
        model_create('users', [
            'email' => 'user@example.com',
            'username' => 'demo',
            'password' => password_hash('secret', PASSWORD_BCRYPT),
        ], 'default');
    }
    
    if (!model_find('admins', 'admin@example.com', 'email', 'default')) {
        model_create('admins', [
            'email' => 'admin@example.com',
            'password' => password_hash('supersecret', PASSWORD_BCRYPT),
        ], 'default');
    }
    
    echo "Successfully seeded default testing accounts.\n";
} catch (Exception $e) {
    echo "Error seeding data: " . $e->getMessage() . "\n";
}
