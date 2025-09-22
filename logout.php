<?php
require_once __DIR__ . '/config.php'; // include your config (which starts the session)

// make sure session is active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// clear all session variables
$_SESSION = [];

// destroy the session
session_destroy();

// redirect back to login
header('Location: login.php');
exit;
?>
