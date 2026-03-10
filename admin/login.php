<?php
/**
 * Admin Login
 * Default credentials: admin / password
 * Password is bcrypt-hashed in config.json
 */
session_start();
require_once __DIR__ . '/../helpers.php';

// Already logged in?
if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $config = getConfig();
    $admin  = $config['admin'] ?? [];

    if (
        $username === ($admin['username'] ?? '') &&
        password_verify($password, $admin['password'] ?? '')
    ) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user']      = $username;
        session_regenerate_id(true);
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — Snakes & Ladders</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/style.css">
<style>
body { background: var(--bg-gradient); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
.login-card {
  background: white; border-radius: 20px; padding: 2.5rem;
  width: 100%; max-width: 400px;
  box-shadow: 0 20px 60px rgba(0,0,0,0.15);
}
.login-logo { text-align: center; margin-bottom: 1.8rem; }
.login-logo h1 { font-family: 'Fredoka One', cursive; font-size: 1.8rem; color: var(--primary); margin: 0; }
.login-logo p { color: #888; font-size: 0.85rem; margin-top: 0.3rem; }
.form-group { margin-bottom: 1rem; }
.form-group label { display: block; font-weight: 700; font-size: 0.85rem; color: #555; margin-bottom: 0.4rem; text-transform: uppercase; letter-spacing: 0.04em; }
.form-group input {
  width: 100%; padding: 0.75rem 1rem; border: 2px solid #e0e0e0; border-radius: 10px;
  font-family: 'Nunito', sans-serif; font-size: 1rem; box-sizing: border-box;
  transition: border-color 0.2s;
}
.form-group input:focus { outline: none; border-color: var(--primary); }
.btn-login {
  width: 100%; padding: 0.9rem; background: linear-gradient(135deg, var(--primary), var(--secondary));
  color: white; border: none; border-radius: 12px; font-family: 'Fredoka One', cursive;
  font-size: 1.2rem; cursor: pointer; margin-top: 0.5rem; letter-spacing: 0.05em;
  transition: transform 0.2s, box-shadow 0.2s;
  box-shadow: 0 4px 15px rgba(108,99,255,0.4);
}
.btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(108,99,255,0.5); }
.error-msg { background: #fee; border: 1px solid #fcc; color: #c00; border-radius: 8px; padding: 0.7rem 1rem; margin-bottom: 1rem; font-size: 0.9rem; text-align: center; }
.back-link { text-align: center; margin-top: 1.2rem; }
.back-link a { color: #999; font-size: 0.85rem; text-decoration: none; }
.back-link a:hover { color: var(--primary); }
.hint { background: #f0f4ff; border-radius: 8px; padding: 0.6rem 0.9rem; font-size: 0.8rem; color: #667; margin-bottom: 1rem; text-align: center; }
</style>
</head>
<body>
<div class="login-card">
  <div class="login-logo">
    <div style="font-size:2.5rem">⚙️</div>
    <h1>Admin Panel</h1>
    <p>Snakes &amp; Ladders Quiz Game</p>
  </div>

  <div class="hint">Default: <strong>admin</strong> / <strong>password</strong></div>

  <?php if ($error): ?>
    <div class="error-msg">⚠️ <?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="form-group">
      <label>Username</label>
      <input type="text" name="username" placeholder="admin" autocomplete="username" required>
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
    </div>
    <button type="submit" class="btn-login">🔑 LOGIN</button>
  </form>

  <div class="back-link"><a href="../game/index.php">← Back to Game</a></div>
</div>
</body>
</html>
