<?php
// login.php
require_once __DIR__ . '/db.php';   // must return a PDO via db()

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Toggle debug output here. Set to false in production.
 */
const DEBUG_LOGIN = false;

$error = '';
$debug = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = trim($_POST['password'] ?? '');

    try {
        $pdo = db();

        if (DEBUG_LOGIN) {
            $debug['Connected DB']      = $pdo->query("SELECT DATABASE()")->fetchColumn();
            $debug['POST keys present'] = array_keys($_POST);
            $debug['Input username']    = $u;
        }

        $st = $pdo->prepare(
            "SELECT id, username, password_hash
             FROM admin_users
             WHERE username = ?
             LIMIT 1"
        );
        $st->execute([$u]);
        $row = $st->fetch();

        $rowFound = (bool)$row;
        $passOK   = $row ? password_verify($p, $row['password_hash']) : false;

        if (DEBUG_LOGIN) {
            $debug['User row found?']    = $rowFound ? 'YES' : 'NO';
            $debug['Hash length']        = $row ? strlen($row['password_hash']) : 0;
            $debug['password_verify ok'] = $passOK ? 'YES' : 'NO';
        }

        if ($rowFound && $passOK) {
            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                $newHash = password_hash($p, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE admin_users SET password_hash=? WHERE id=?");
                $upd->execute([$newHash, $row['id']]);
            }

            $_SESSION['admin_id']   = (int)$row['id'];
            $_SESSION['admin_user'] = (string)$row['username'];

            header('Location: dashboard.php');
            exit;
        }

        // Error messaging: if username exists but password is wrong -> show 'Invalid password.'
        // Otherwise keep generic.
        if ($rowFound && !$passOK) {
            $error = 'Invalid password.';
        } else {
            $error = 'Invalid username or password.';
        }
    } catch (Throwable $e) {
        $error = 'Login error.';
        if (DEBUG_LOGIN) {
            $debug['Exception'] = $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin Login</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
<header class="site-header">
  <div class="wrap">
    <h1>AI-Solutions Admin</h1>
  </div>
</header>

<main class="wrap">
  <section class="card" style="max-width:520px;margin:3rem auto;">
    <h2>Login</h2>

    <?php if ($error): ?>
      <p class="alert alert--err" style="margin-top:.5rem">
        <?= htmlspecialchars($error) ?>
      </p>
    <?php endif; ?>

    <?php if (DEBUG_LOGIN && !empty($debug)): ?>
      <pre style="background:#0b1220;color:#e5e7eb;padding:12px;border-radius:8px;overflow:auto">
<?php foreach ($debug as $k => $v): ?>
<?= str_pad($k.':', 20) ?> <?= is_array($v) ? json_encode($v) : $v; ?>

<?php endforeach; ?>
      </pre>
    <?php endif; ?>

    <form method="post" class="form" autocomplete="off">
      <label>Username
        <input name="username" required autofocus />
      </label>
      <label>Password
        <input type="password" name="password" required />
      </label>
      <div class="actions">
        <button type="submit">Login</button>
      </div>
      <p class="text-muted" style="margin-top:.6rem;font-size:.9rem">
        <a href="forgot_password.php">Forgot password?</a>
        &nbsp;•&nbsp;
        <a href="change_password.php">Change password</a>
      </p>
    </form>

    <p class="text-muted" style="margin-top:1rem;font-size:.9rem">
      Tip: Disable debug before deploying (<code>DEBUG_LOGIN = false</code>).
    </p>
  </section>
</main>
</body>
</html>
