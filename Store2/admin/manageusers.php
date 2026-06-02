<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('admin');

$pdo        = get_pdo();
$page_title = 'Manage Users';

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf    = (string)($_POST['csrf_token'] ?? '');
    $action  = (string)($_POST['action'] ?? '');
    $user_id = (int)($_POST['user_id'] ?? 0);

    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403); exit('Invalid request.');
    }

    if ($user_id > 0) {
        if ($action === 'approve' || $action === 'activate') {
            $pdo->prepare("UPDATE users SET is_active = 1 WHERE id = ? LIMIT 1")->execute([$user_id]);
            set_flash('success', 'User activated.');
        } elseif ($action === 'suspend') {
            $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ? LIMIT 1")->execute([$user_id]);
            set_flash('success', 'User suspended.');
        } elseif ($action === 'delete') {
            if ($user_id === (int)current_user_id()) {
                set_flash('error', 'You cannot delete your own account.');
            } else {
                $pdo->prepare('DELETE FROM users WHERE id = ? LIMIT 1')->execute([$user_id]);
                set_flash('success', 'User deleted.');
            }
        }
    }

    redirect(BASE_URL . '/admin/manageusers.php');
}

$users = $pdo->query("SELECT id, name, email, phone, role, is_active, created_at FROM users ORDER BY created_at DESC")->fetchAll();

require_once __DIR__ . '/../include/header.php';
?>
<section style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Manage Users</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Approve / Suspend / Delete accounts</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/admin/dashboard.php">Back to Admin</a>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type']==='success'?'alert-success':'alert-error' ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <div style="margin-top:16px" class="card">
    <div style="overflow-x:auto;-webkit-overflow-scrolling:touch">
      <table class="table" style="width:100%">
        <thead>
          <tr>
            <th>User</th>
            <th>Phone</th>
            <th>Role</th>
            <th>Status</th>
            <th>Joined</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <?php
              $uid      = (int)($u['id'] ?? 0);
              $isActive = (int)($u['is_active'] ?? 1);
            ?>
            <tr>
              <td>
                <div style="font-weight:900"><?= html((string)($u['name'] ?? '')) ?></div>
                <div style="color:var(--muted);font-weight:900;font-size:12px;margin-top:2px"><?= html((string)($u['email'] ?? '')) ?></div>
              </td>
              <td style="font-weight:900"><?= html((string)($u['phone'] ?? '—')) ?></td>
              <td><?= html((string)($u['role'] ?? '')) ?></td>
              <td>
                <?php if ($isActive): ?>
                  <span style="padding:3px 10px;border-radius:999px;font-size:12px;font-weight:900;background:#10b98122;color:#10b981;border:1px solid #10b98144">Active</span>
                <?php else: ?>
                  <span style="padding:3px 10px;border-radius:999px;font-size:12px;font-weight:900;background:#ef444422;color:#ef4444;border:1px solid #ef444444">Suspended</span>
                <?php endif; ?>
              </td>
              <td style="font-size:12px;color:var(--muted);font-weight:900"><?= html((string)($u['created_at'] ?? '')) ?></td>
              <td>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                  <?php if (!$isActive): ?>
                    <form method="POST" style="margin:0">
                      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="action" value="activate">
                      <input type="hidden" name="user_id" value="<?= html((string)$uid) ?>">
                      <button class="btn" style="padding:8px 12px;font-size:13px" type="submit">Activate</button>
                    </form>
                  <?php else: ?>
                    <form method="POST" style="margin:0">
                      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="action" value="suspend">
                      <input type="hidden" name="user_id" value="<?= html((string)$uid) ?>">
                      <button class="btn" style="padding:8px 12px;font-size:13px" type="submit">Suspend</button>
                    </form>
                  <?php endif; ?>

                  <?php if ($uid !== (int)current_user_id()): ?>
                    <form method="POST" style="margin:0" onsubmit="return confirm('Delete this user permanently?')">
                      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="user_id" value="<?= html((string)$uid) ?>">
                      <button class="btn" style="padding:8px 12px;font-size:13px;border-color:rgba(255,80,80,.5);color:rgba(255,80,80,.9)" type="submit">Delete</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
