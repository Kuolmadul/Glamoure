<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

if (!is_logged_in() || current_role() !== 'admin') {
    redirect(BASE_URL . '/auth/login.php');
    exit;
}

$pdo = get_pdo();
$page_title = 'Manage Suppliers';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf        = (string)($_POST['csrf_token'] ?? '');
    $action      = (string)($_POST['action'] ?? '');
    $supplier_id = (int)($_POST['supplier_id'] ?? 0);

    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403);
        exit('Invalid request.');
    }

    if ($supplier_id > 0) {
        if ($action === 'suspend') {
            $pdo->prepare("UPDATE users SET is_active=0 WHERE id=? AND role='supplier' LIMIT 1")
                ->execute([$supplier_id]);
            flash('success', 'Supplier suspended.');
        } elseif ($action === 'activate') {
            $pdo->prepare("UPDATE users SET is_active=1 WHERE id=? AND role='supplier' LIMIT 1")
                ->execute([$supplier_id]);
            flash('success', 'Supplier activated.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM users WHERE id=? AND role='supplier' LIMIT 1")
                ->execute([$supplier_id]);
            flash('success', 'Supplier deleted.');
        }
    }

    redirect(BASE_URL . '/admin/managesuppliers.php');
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.email, u.phone, u.is_active,
        COUNT(DISTINCT p.id)  AS product_count,
        COUNT(DISTINCT o.id)  AS order_count,
        COALESCE(AVG(sr.rating), 0) AS avg_rating
    FROM users u
    LEFT JOIN products p          ON p.supplier_id = u.id
    LEFT JOIN orders o            ON o.supplier_id = u.id
    LEFT JOIN supplier_ratings sr ON sr.supplier_id = u.id
    WHERE u.role = 'supplier'
    GROUP BY u.id, u.name, u.email, u.phone, u.is_active
    ORDER BY u.created_at DESC
");
$stmt->execute();
$suppliers = $stmt->fetchAll();

require_once __DIR__ . '/../include/header.php';
?>

<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Manage Suppliers</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">View profile metrics and suspend / activate / delete</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/admin/dashboard.php">Back to Admin</a>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-top:14px">
      <?= html((string)$flash['message']) ?>
    </div>
  <?php endif; ?>

  <div style="margin-top:16px" class="card">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Supplier</th>
            <th>Products</th>
            <th>Orders</th>
            <th>Avg Rating</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($suppliers)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--muted)">No suppliers found.</td></tr>
        <?php endif; ?>
        <?php foreach ($suppliers as $s): ?>
          <?php $active = (int)$s['is_active'] === 1; ?>
          <tr>
            <td>
              <div style="font-weight:900"><?= html((string)$s['name']) ?></div>
              <div style="color:var(--muted);font-size:12px;margin-top:4px"><?= html((string)$s['email']) ?></div>
            </td>
            <td><?= (int)$s['product_count'] ?></td>
            <td><?= (int)$s['order_count'] ?></td>
            <td><?= number_format((float)$s['avg_rating'], 2) ?></td>
            <td>
              <?php if ($active): ?>
                <span class="badge confirmed">Active</span>
              <?php else: ?>
                <span class="badge cancelled">Suspended</span>
              <?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:8px;flex-wrap:wrap">

                <a class="btn" style="padding:10px 14px"
href="<?= html(BASE_URL) ?>/supplier/profile.php?supplier_id=<?= (int)$s['id'] ?>">                  View Profile
                </a>

                <form method="POST" style="margin:0">
                  <input type="hidden" name="csrf_token"  value="<?= html((string)$_SESSION['csrf_token']) ?>">
                  <input type="hidden" name="supplier_id" value="<?= (int)$s['id'] ?>">
                  <input type="hidden" name="action"      value="<?= $active ? 'suspend' : 'activate' ?>">
                  <button type="submit" class="btn" style="padding:10px 14px">
                    <?= $active ? 'Suspend' : 'Activate' ?>
                  </button>
                </form>

                <form method="POST" style="margin:0"
                      onsubmit="return confirm('Delete this supplier permanently?')">
                  <input type="hidden" name="csrf_token"  value="<?= html((string)$_SESSION['csrf_token']) ?>">
                  <input type="hidden" name="supplier_id" value="<?= (int)$s['id'] ?>">
                  <input type="hidden" name="action"      value="delete">
                  <button type="submit" class="btn" style="padding:10px 14px;color:#e55;">Delete</button>
                </form>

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