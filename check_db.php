<?php

$pdo = new PDO('sqlite:database/db.sqlite');
echo 'Integrity: ' . $pdo->query('PRAGMA integrity_check')->fetchColumn() . PHP_EOL;
$pdo->exec('PRAGMA wal_checkpoint(TRUNCATE);');
$pdo->exec('VACUUM;');
echo 'WAL checkpointed and vacuumed.' . PHP_EOL;