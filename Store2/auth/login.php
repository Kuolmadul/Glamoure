<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/auth.php';
require_once __DIR__ . '/../include/dbconnect.php';

$pdo = get_pdo();

// Redirect already-logged-in users to their dashboard
if (is_logged_in()) {
    $role = current_role();
    if ($role === 'admin')    redirect(BASE_URL . '/admin/dashboard.php');
    if ($role === 'supplier') redirect(BASE_URL . '/supplier/dashboard.php');
    if ($role === 'retailer') redirect(BASE_URL . '/retailer/dashboard.php');
    redirect(BASE_URL . '/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $res = login_user($email, $password, $pdo);

    if ($res === true) {
        $role = current_role();
        if ($role === 'admin')    redirect(BASE_URL . '/admin/dashboard.php');
        if ($role === 'supplier') redirect(BASE_URL . '/supplier/dashboard.php');
        if ($role === 'retailer') redirect(BASE_URL . '/retailer/dashboard.php');
        redirect(BASE_URL . '/index.php');
    } else {
        $error = (string)$res;
    }
}

$page_title = 'Login';
require_once __DIR__ . '/../include/header.php';
?>
<div class="page" style="padding-top:22px">
  <div class="card" style="max-width:460px;margin:0 auto">
    <div style="text-align:center;margin-bottom:18px">
      <div class="logo" style="font-size:1.4rem;justify-content:center">Glamour<span>Store</span></div>
      <div style="color:var(--muted);margin-top:6px;font-weight:900">Wholesale Fashion Marketplace</div>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?= html($error) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div style="display:grid;gap:12px">
        <div>
          <label>Email</label>
          <input type="email" name="email" required
                 value="<?= html((string)($_POST['email'] ?? '')) ?>">
        </div>
        <div>
          <label>Password</label>
          <input type="password" name="password" required>
        </div>
        <button class="btn btn-primary" type="submit" style="padding:13px">
          Sign In
        </button>
        <div style="display:flex;gap:10px;justify-content:space-between;flex-wrap:wrap">
          <a class="btn" href="<?= html(BASE_URL) ?>/auth/register.php"
             style="padding:10px 14px;font-size:14px">Register</a>
          <a class="btn" href="<?= html(BASE_URL) ?>/index.php"
             style="padding:10px 14px;font-size:14px">Back to home</a>
        </div>
      </div>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
