<?php
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/db.php';

$ok = '';$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $current = (string)($_POST['current'] ?? '');
  $new     = (string)($_POST['new'] ?? '');
  $confirm = (string)($_POST['confirm'] ?? '');
  if ($new !== $confirm) { $err = 'New passwords do not match.'; }
  elseif (strlen($new) < 8) { $err = 'Password must be at least 8 characters.'; }
  else {
    try {
      $pdo = db();
      $st = $pdo->prepare('SELECT id, password_hash FROM admin_users WHERE id=?');
      $st->execute([$_SESSION['admin_id']]);
      $row = $st->fetch();
      if (!$row || !password_verify($current, $row['password_hash'])) {
        $err = 'Current password is incorrect.';
      } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE admin_users SET password_hash=? WHERE id=?');
        $upd->execute([$hash, $row['id']]);
        $ok = 'Password updated successfully.';
      }
    } catch (Throwable $e) { $err = 'Error updating password.'; }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Change Password</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
<header class="site-header"><div class="wrap"><h1>Change Password</h1></div></header>
<main class="wrap">
  <section class="card" style="max-width:520px;margin:2rem auto;">
    <?php if ($ok): ?><p class="alert alert--ok"><?= htmlspecialchars($ok) ?></p><?php endif; ?>
    <?php if ($err): ?><p class="alert alert--err"><?= htmlspecialchars($err) ?></p><?php endif; ?>
    <form method="post" class="form" autocomplete="off">
      <label>Current Password<input type="password" name="current" required /></label>
      <label>New Password<input type="password" name="new" required /></label>
      <label>Confirm New Password<input type="password" name="confirm" required /></label>
      <div class="actions"><button type="submit">Update Password</button> <a class="btn ghost" href="dashboard.php">Back</a></div>
    </form>
  </section>
</main>
</body>
</html>
