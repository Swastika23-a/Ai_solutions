<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

$step = 'request'; $ok=''; $err='';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim((string)($_POST['username'] ?? ''));
  $code     = trim((string)($_POST['code'] ?? ''));
  $new      = (string)($_POST['new'] ?? '');
  $confirm  = (string)($_POST['confirm'] ?? '');

  if ($username === '' || $code === '') {
    $err = 'Username and reset code are required.';
  } elseif ($code !== ADMIN_RESET_CODE) {
    $err = 'Invalid reset code.';
  } elseif ($new !== $confirm) {
    $err = 'New passwords do not match.';
  } elseif (strlen($new) < 8) {
    $err = 'Password must be at least 8 characters.';
  } else {
    try {
      $pdo = db();
      $st = $pdo->prepare('SELECT id FROM admin_users WHERE username=? LIMIT 1');
      $st->execute([$username]);
      $row = $st->fetch();
      if (!$row) { $err = 'User not found.'; }
      else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE admin_users SET password_hash=? WHERE id=?');
        $upd->execute([$hash, $row['id']]);
        $ok = 'Password reset. You can now log in.';
        $step = 'done';
      }
    } catch (Throwable $e) { $err = 'Reset failed.'; }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Forgot Password</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
<header class="site-header"><div class="wrap"><h1>Forgot Password</h1></div></header>
<main class="wrap">
  <section class="card" style="max-width:520px;margin:2rem auto;">
    <?php if ($ok): ?><p class="alert alert--ok"><?= htmlspecialchars($ok) ?></p><?php endif; ?>
    <?php if ($err): ?><p class="alert alert--err"><?= htmlspecialchars($err) ?></p><?php endif; ?>

    <?php if ($step !== 'done'): ?>
    <form method="post" class="form" autocomplete="off">
      <label>Admin Username<input name="username" required /></label>
      <label>Reset Code<input name="code" required placeholder="Enter admin reset code" /></label>
      <label>New Password<input type="password" name="new" required /></label>
      <label>Confirm New Password<input type="password" name="confirm" required /></label>
      <div class="actions"><button type="submit">Reset Password</button> <a class="btn ghost" href="login.php">Back to Login</a></div>
    </form>
    <?php else: ?>
      <div class="actions"><a class="btn primary" href="login.php">Go to Login</a></div>
    <?php endif; ?>
  </section>
</main>
</body>
</html>
