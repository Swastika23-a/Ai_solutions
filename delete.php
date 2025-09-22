<?php
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405); exit('Method Not Allowed');
}

$type = $_POST['type'] ?? '';
$id   = (int)($_POST['id'] ?? 0);

if (!$id || !in_array($type, ['submission','event_reg'], true)) {
  http_response_code(400); exit('Bad request');
}

try {
  $pdo = db();
  if ($type === 'submission') {
    $st = $pdo->prepare('DELETE FROM submissions WHERE id=? LIMIT 1');
    $st->execute([$id]);
  } else {
    $st = $pdo->prepare('DELETE FROM event_regs WHERE id=? LIMIT 1');
    $st->execute([$id]);
  }
} catch (Throwable $e) {
  // Optionally log $e->getMessage()
}

header('Location: dashboard.php');
exit;
