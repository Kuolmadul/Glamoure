<?php
require_once __DIR__ . '/include/helpers.php';
require_once __DIR__ . '/include/authcheck.php';

$pdo = get_pdo();
$uid = current_user_id();

$error = '';
$success = '';

$stmt = $pdo->prepare('SELECT id, name, email, phone, role, status FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$uid]);
$user = $stmt->fetch();
if (!$user) {
    redirect(BASE_URL . '/index.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'profile') {
        $name = trim((string)($_POST['name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));

        if ($name === '') $error = 'Name is required.';
        else if ($phone === '' || !preg_match('/^\+?254\d{9,10}$/', $phone)) $error = 'Invalid phone format.';
        else {
            $up = $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
            $up->execute([$name, $phone, $uid]);
            $success = 'Profile updated.';
            // refresh
            $stmt->execute([$uid]);
            $user = $stmt->fetch();
        }
    } elseif ($action === 'password') {
        $old = (string)($_POST['old_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $hashStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $hashStmt->execute([$uid]);
        $hash = (string)($hashStmt->fetch()['password_hash'] ?? '');

        if ($new === '' || $confirm === '') {
            $error = 'New password is required.';
        } elseif ($new !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (!password_verify($old, $hash)) {
            $error = 'Old password is incorrect.';
        } elseif (strlen($new) < 8) {
            $error = 'Password must be at least 8 characters.';
        } else {
            $newHash = password_hash($new, PASSWORD_BCRYPT);
            $up = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $up->execute([$newHash, $uid]);
            $success = 'Password changed successfully.';
        }
    }
}

$page_title = 'My Account';
require_once __DIR__ . '/include/header.php';
?>
<section class="page">
  <div style="padding-top:18px">
    <h1 style="font-size:clamp(1.6rem,3vw,2rem);font-weight:900;margin-bottom:12px">My Account</h1>

    <?php if ($error !== ''): ?><div class="alert alert-error"><?= html($error) ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="alert alert-success"><?= html($success) ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
      <div class="card">
        <h2 style="font-size:1.1rem;font-weight:900;margin-bottom:12px">Edit Profile</h2>
        <form method="POST" style="display:grid;gap:12px">
          <input type="hidden" name="action" value="profile">
          <div>
            <label>Name</label>
            <input type="text" name="name" value="<?= html((string)$user['name']) ?>" required>
          </div>
          <div>
            <label>Email</label>
            <input type="email" value="<?= html((string)$user['email']) ?>" disabled>
          </div>
          <div>
            <label>Phone</label>
            <input type="tel" name="phone" value="<?= html((string)$user['phone']) ?>" required>
          </div>
          <button class="btn btn-primary" type="submit">Save Changes</button>
        </form>
      </div>

      <div class="card">
        <h2 style="font-size:1.1rem;font-weight:900;margin-bottom:12px">Change Password</h2>
        <form method="POST" style="display:grid;gap:12px">
          <input type="hidden" name="action" value="password">
          <div>
            <label>Old password</label>
            <input type="password" name="old_password" required>
          </div>
          <div>
            <label>New password</label>
            <input type="password" name="new_password" required>
          </div>
          <div>
            <label>Confirm new password</label>
            <input type="password" name="confirm_password" required>
          </div>
          <button class="btn btn-primary" type="submit">Update Password</button>
        </form>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body></html>

