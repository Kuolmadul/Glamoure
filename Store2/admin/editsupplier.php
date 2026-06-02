<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('admin');

$pdo = get_pdo();
$page_title = 'Edit Supplier';

$supplier_id = (int)($_GET['id'] ?? 0);
if ($supplier_id <= 0) {
    redirect(BASE_URL . '/admin/managesuppliers.php');
}

$supplier = null;
$stmt = $pdo->prepare('SELECT id, name, email, phone, is_active FROM users WHERE id = ? AND role = ? LIMIT 1');
$stmt->execute([$supplier_id, 'supplier']);
$supplier = $stmt->fetch();
if (!$supplier) {
    redirect(BASE_URL . '/admin/managesuppliers.php');
}

$errors = [];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $status = (string)($_POST['status'] ?? 'active');

    if ($name === '') $errors[] = 'Name is required.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if ($phone === '') $errors[] = 'Phone is required.';
    if (!in_array($status, ['active', 'suspended'], true)) $errors[] = 'Invalid status.';

    if (empty($errors)) {
        // Email uniqueness check
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $check->execute([$email, $supplier_id]);
        if ($check->fetch()) {
            $errors[] = 'Email already used by another account.';
        } else {
            $upd = $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ?, status = ? WHERE id = ? AND role = ? LIMIT 1');
            $upd->execute([$name, $email, $phone, $status, $supplier_id, 'supplier']);
            flash('success', 'Supplier profile updated.');
            redirect(BASE_URL . '/admin/managesuppliers.php');
        }
    }

    flash('error', implode(' ', $errors));
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Edit Supplier</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Update supplier details and status</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/admin/managesuppliers.php">Back</a>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= html($flash['type'] === 'success' ? 'alert-success' : 'alert-error') ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <div class="card" style="margin-top:16px;max-width:720px">
    <form method="POST" style="display:grid;gap:12px">
      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">

      <div class="form-row">
        <div>
          <label>Name</label>
          <input type="text" name="name" required value="<?= html((string)($supplier['name'] ?? '')) ?>">
        </div>
        <div>
          <label>Status</label>
          <select name="status" required>
            <option value="active" <?= (($supplier['is_active'] ?? '') == 1) ? 'selected' : '' ?>>active</option>
            <option value="suspended" <?= (($supplier['is_active'] ?? '') == 0) ? 'selected' : '' ?>>suspended</option>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div>
          <label>Email</label>
          <input type="email" name="email" required value="<?= html((string)($supplier['email'] ?? '')) ?>">
        </div>
        <div>
          <label>Phone</label>
          <input type="text" name="phone" required value="<?= html((string)($supplier['phone'] ?? '')) ?>">
        </div>
      </div>

      <button class="btn btn-primary" type="submit" style="padding:14px 18px;justify-content:center">Save Changes</button>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>

