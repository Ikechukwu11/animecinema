<?php
ob_start(); // MUST be first, no whitespace above
date_default_timezone_set('UTC');
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/errors.txt');

require __DIR__ . '/../bootstrap.php';

// Dispatch router with injected dependencies based on SOLID
router_dispatch($_SERVER);

ob_end_flush();
