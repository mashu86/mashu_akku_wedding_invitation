<?php
// Live hosting keeps its own settings in config.live.php (copy config.live.example.php).
// That file stays out of git. Without it, the XAMPP defaults below are used.
if (is_file(__DIR__ . '/config.live.php')) require __DIR__ . '/config.live.php';

defined('DB_HOST') || define('DB_HOST', '127.0.0.1');
defined('DB_NAME') || define('DB_NAME', 'wedding_invitation');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');

// Admin password. Empty: create one from the admin page (works only on this computer).
defined('ADMIN_PASSWORD') || define('ADMIN_PASSWORD', '');
