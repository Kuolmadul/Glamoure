<?php
/**
 * install.php — First-run setup
 * Creates the database schema and first admin account.
 * DELETE THIS FILE after setup is complete.
 */

// Standalone - no header.php include to avoid redirect loops
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/include/dbconnect.php';

$pdo = get_pdo();

$error   = '';
$success = '';
$already_has_admin = false;

// Check if admin already exists
try {
    $chk = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($chk && $chk->fetch()) {
        $chkAdmin = $pdo->query("SELECT id FROM users WHERE role='admin' LIMIT 1");
        if ($chkAdmin && $chkAdmin->fetch()) {
            $already_has_admin = true;
        }
    }
} catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$already_has_admin) {
    $name     = trim((string)($_POST['name'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm'] ?? '');
    $token    = (string)($_POST['install_token'] ?? '');

    if ($token !== 'glamourstore-install') {
        $error = 'Wrong install token.';
    } elseif ($name === '' || $email === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Run schema SQL
        $sqlFile = __DIR__ . '/database_complete.sql';
        if (!is_file($sqlFile)) $sqlFile = __DIR__ . '/databasecomplete.sql';

        if (is_file($sqlFile)) {
            $raw   = file_get_contents($sqlFile);
            $raw   = preg_replace('/^USE\s+\w+\s*;/mi', 'USE glamourstore;', $raw);
            $stmts = array_filter(array_map('trim', explode(';', $raw)));
            foreach ($stmts as $s) {
                if ($s === '') continue;
                try { $pdo->exec($s); } catch (Throwable $e) { /* ignore duplicates */ }
            }
        }

        // Ensure users table exists even if SQL file missing
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin','supplier','retailer') NOT NULL,
            status ENUM('active','suspended') NOT NULL DEFAULT 'active',
            phone VARCHAR(25) DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $hash = password_hash($password, PASSWORD_BCRYPT);
        try {
            $ins = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, 'admin', 'active')");
            $ins->execute([$name, $email, $hash]);
            $success = 'Admin account created successfully!';
        } catch (Throwable $e) {
            $error = 'Failed to create admin: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>GlamourStore Installer</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: system-ui, sans-serif; background: #0a0a0a; color: #f5f5f5; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
    .card { background: #1a1a1a; border: 1px solid #2a2a2a; border-radius: 20px; padding: 36px; width: 100%; max-width: 480px; }
    h1 { font-size: 1.8rem; font-weight: 900; margin-bottom: 6px; }
    .logo { font-size: 1.5rem; font-weight: 900; color: #f5f5f5; margin-bottom: 18px; }
    .logo span { color: #c9a84c; }
    p { color: #888; margin-bottom: 20px; line-height: 1.6; }
    label { display: block; font-weight: 700; font-size: 13px; margin-bottom: 6px; color: #ccc; }
    input { width: 100%; padding: 12px 14px; background: #111; border: 1px solid #333; border-radius: 10px; color: #f5f5f5; font-size: 15px; margin-bottom: 14px; }
    input:focus { outline: none; border-color: #c9a84c; }
    button { width: 100%; padding: 14px; background: #c9a84c; color: #000; font-weight: 900; font-size: 16px; border: none; border-radius: 12px; cursor: pointer; margin-top: 4px; }
    button:hover { background: #b8963c; }
    .alert { padding: 14px 18px; border-radius: 12px; margin-bottom: 18px; font-weight: 700; line-height: 1.5; }
    .alert-error { background: #2a1a1a; border: 1px solid #c33; color: #f88; }
    .alert-success { background: #1a2a1a; border: 1px solid #3c3; color: #8f8; }
    a { color: #c9a84c; }
    .hint { font-size: 12px; color: #666; margin-top: -10px; margin-bottom: 14px; }
  </style>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="card">
  <div class="logo">Glamour<span>Store</span></div>
  <h1>Installer</h1>
  <p>Sets up the database schema and creates your first admin account. Delete this file after setup.</p>

  <?php if ($already_has_admin): ?>
    <div class="alert alert-success">
      An admin account already exists.<br>
      <a href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES) ?>/auth/login.php">Go to Login &rarr;</a>
    </div>

  <?php elseif ($success !== ''): ?>
    <div class="alert alert-success">
      <?= htmlspecialchars($success, ENT_QUOTES) ?><br><br>
      <strong>&#9888; Delete <code>install.php</code> from your server now.</strong><br><br>
      <a href="<?= htmlspecialchars(BASE_URL, ENT_QUOTES) ?>/auth/login.php">Go to Login &rarr;</a>
    </div>

  <?php else: ?>
    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES) ?></div>
    <?php endif; ?>

    <form method="POST">
      <label>Your Name</label>
      <input type="text" name="name" required value="<?= htmlspecialchars((string)($_POST['name'] ?? 'Admin'), ENT_QUOTES) ?>">

      <label>Admin Email</label>
      <input type="email" name="email" required value="<?= htmlspecialchars((string)($_POST['email'] ?? ''), ENT_QUOTES) ?>">

      <label>Password <span style="color:#666;font-weight:400">(min 8 characters)</span></label>
      <input type="password" name="password" required minlength="8">

      <label>Confirm Password</label>
      <input type="password" name="confirm" required>

      <label>Install Token</label>
      <input type="text" name="install_token" required placeholder="glamourstore-install">
      <div class="hint">Type exactly: glamourstore-install</div>

      <button type="submit">Install &amp; Create Admin Account</button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>
