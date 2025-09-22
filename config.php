<?php
// Database settings
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'ai_solutions');
define('DB_USER', 'root');
define('DB_PASS', '');

// Session hardening
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);

// Give your session a distinct name
session_name('AISOL_SESS');

// Always check before starting (prevents warnings if called twice)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Admin password reset code (change in production)
define('ADMIN_RESET_CODE', 'RESET123');