<?php
// Handles the POST from events.html and records the registration.
// Assumes db() is available from db.php and points at your ai_solutions DB.
require_once __DIR__ . '/db.php';
include __DIR__ . '/header.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: events.html');
  exit;
}

$event_id = trim($_POST['event_id'] ?? '');
$email    = trim($_POST['email'] ?? '');

if ($event_id === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  header('Location: events.html?registered=0');
  exit;
}

try {
  $st = db()->prepare("INSERT INTO event_regs (event_id, email) VALUES (?, ?)");
  $st->execute([$event_id, $email]);

  // If you later wire up email + ICS, you can send from here.

  header('Location: events.html?registered=1');
  exit;

} catch (Throwable $e) {
  // error_log('register_event failed: '.$e->getMessage());
  header('Location: events.html?registered=0');
  exit;
}
