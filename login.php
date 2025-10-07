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
  <title>AI-Solutions | Admin Login</title>
  <link rel="stylesheet" href="style.css" />
  <style>
    .login-container {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, var(--bg) 0%, var(--surface) 100%);
      position: relative;
      overflow: hidden;
    }
    
    .login-container::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: radial-gradient(circle at 20% 80%, rgba(59, 130, 246, 0.1) 0%, transparent 50%),
                  radial-gradient(circle at 80% 20%, rgba(139, 92, 246, 0.1) 0%, transparent 50%);
      pointer-events: none;
    }
    
    .login-card {
      background: var(--surface-elevated);
      border: 1px solid var(--border);
      border-radius: var(--radius-xl);
      padding: 3rem;
      box-shadow: var(--shadow-xl);
      width: 100%;
      max-width: 420px;
      position: relative;
      z-index: 1;
      backdrop-filter: blur(10px);
    }
    
    .login-header {
      text-align: center;
      margin-bottom: 2rem;
    }
    
    .login-header h1 {
      font-size: 2rem;
      font-weight: 800;
      margin-bottom: 0.5rem;
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
    
    .login-header p {
      color: var(--text-muted);
      font-size: 0.95rem;
    }
    
    .form-group {
      margin-bottom: 1.5rem;
    }
    
    .form-group label {
      display: block;
      font-weight: 600;
      color: var(--text);
      margin-bottom: 0.5rem;
      font-size: 0.9rem;
    }
    
    .form-group input {
      width: 100%;
      padding: 0.875rem 1rem;
      border: 2px solid var(--border);
      border-radius: var(--radius-lg);
      background: var(--bg);
      color: var(--text);
      font-size: 1rem;
      transition: all 0.3s ease;
    }
    
    .form-group input:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
      transform: translateY(-1px);
    }
    
    .login-btn {
      width: 100%;
      padding: 1rem 2rem;
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      color: white;
      border: none;
      border-radius: var(--radius-lg);
      font-weight: 600;
      font-size: 1rem;
      cursor: pointer;
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }
    
    .login-btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      transition: left 0.5s ease;
    }
    
    .login-btn:hover::before {
      left: 100%;
    }
    
    .login-btn:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-lg);
    }
    
    .login-links {
      text-align: center;
      margin-top: 1.5rem;
    }
    
    .login-links a {
      color: var(--primary);
      text-decoration: none;
      font-size: 0.9rem;
      transition: color 0.3s ease;
    }
    
    .login-links a:hover {
      color: var(--secondary);
    }
    
    .login-links .separator {
      color: var(--text-muted);
      margin: 0 0.5rem;
    }
    
    .debug-info {
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 1rem;
      margin-top: 1rem;
      font-family: 'Courier New', monospace;
      font-size: 0.8rem;
      color: var(--text-muted);
      overflow-x: auto;
    }
    
    .back-link {
      position: absolute;
      top: 2rem;
      left: 2rem;
      color: var(--text-muted);
      text-decoration: none;
      font-size: 0.9rem;
      transition: color 0.3s ease;
    }
    
    .back-link:hover {
      color: var(--primary);
    }
    
    @media (max-width: 768px) {
      .login-card {
        margin: 1rem;
        padding: 2rem;
      }
      
      .back-link {
        top: 1rem;
        left: 1rem;
      }
    }
  </style>
</head>
<body>
<div class="login-container">
  <a href="index.html" class="back-link">← Back to Website</a>
  
  <div class="login-card">
    <div class="login-header">
      <h1>AI-Solutions</h1>
      <p>Admin Portal</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert--err" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: var(--radius); background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); color: #dc2626;">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <?php if (DEBUG_LOGIN && !empty($debug)): ?>
      <div class="debug-info">
        <?php foreach ($debug as $k => $v): ?>
          <div><?= htmlspecialchars($k) ?>: <?= htmlspecialchars(is_array($v) ? json_encode($v) : $v) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" required autofocus placeholder="Enter your username" />
      </div>
      
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required placeholder="Enter your password" />
      </div>
      
      <button type="submit" class="login-btn">Sign In</button>
    </form>

    <div class="login-links">
      <a href="forgot_password.php">Forgot password?</a>
      <span class="separator">•</span>
      <a href="change_password.php">Change password</a>
    </div>
  </div>
</div>
</body>
</html>
