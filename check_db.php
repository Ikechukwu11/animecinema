<?php
require 'bootstrap.php';
$tables = ['users', 'wishlists', 'watch_history'];
foreach ($tables as $table) {
    echo "--- $table ---\n";
    print_r(db_query("PRAGMA table_info($table)")->fetchAll());
}
