<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('admin');

$pdo = get_pdo();
$page_title = 'Manage Orders';

$filter_status = (string)($_GET['status'] ?? 'all');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf     = (string)($_POST['csrf_token'] ?? '');
    $action   = (string)($_POST['action'] ?? '');
    $order_id = (int)($_POST['order_id'] ?? 0);

    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403); exit('Invalid request.');
    }

    if ($order_id > 0 && $action === 'set_status') {
        $new_status = (string)($_POST['new_status'] ?? '');
        $allowed    = ['pending','confirmed','shipped','delivered','cancelled'];
        if (in_array($new_status, $allowed, true)) {
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? LIMIT 1')->execute([$new_status, $order_id]);
            set_flash('success', 'Order #' . $order_id . ' status updated to ' . $new_status . '.');
        }
    }
    redirect(BASE_URL . '/admin/manageorders.php?status=' . urlencode($filter_status));
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrf_token = $_SESSION['csrf_token'];

$whereSql = '';
$params   = [];
$allowed  = ['pending','confirmed','shipped','delivered','cancelled'];
if ($filter_status !== 'all' && in_array($filter_status, $allowed, true)) {
    $whereSql   = 'WHERE o.status = ?';
    $params[]   = $filter_status;
}

$stmt = $pdo->prepare(
    "SELECT o.id, o.retailer_id, r.name AS retailer_name,
            o.supplier_id, s.name AS supplier_name,
            o.total_amount, o.status, o.payment_status, o.created_at
     FROM orders o
     JOIN users r ON r.id = o.retailer_id
     JOIN users s ON s.id = o.supplier_id
     {$whereSql}
     ORDER BY o.created_at DESC
     LIMIT 200"
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statusColors = [
    'pending'   => '#f59e0b',
    'confirmed' => '#3b82f6',
    'shipped'   => '#a855f7',
    'delivered' => '#10b981',
    'cancelled' => '#ef4444',
];

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Manage Orders</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Filter by status and view order summary</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/admin/dashboard.php">Back to Admin</a>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type']==='success'?'alert-success':'alert-error' ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <!-- Filter -->
  <div class="card" style="margin-top:16px">
    <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
      <div style="flex:1;min-width:180px">
        <label>Status</label>
        <select name="status">
          <?php foreach (['all','pending','confirmed','shipped','delivered','cancelled'] as $s): ?>
            <option value="<?= html($s) ?>" <?= ($filter_status===$s)?'selected':'' ?>><?= html(ucfirst($s)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Apply</button>
    </form>
  </div>

  <!-- Mobile cards (shown on small screens) -->
  <div style="display:none" id="mobileOrders">
    <?php if (empty($orders)): ?>
      <div class="card" style="margin-top:12px;text-align:center;padding:30px;color:var(--muted);font-weight:900">No orders found.</div>
    <?php else: ?>
      <?php foreach ($orders as $o): ?>
        <?php
          $oid     = (int)($o['id'] ?? 0);
          $status  = (string)($o['status'] ?? '');
          $payment = (string)($o['payment_status'] ?? '');
          $sc      = $statusColors[$status] ?? '#888';
        ?>
        <div class="card" style="margin-top:10px">
          <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start;flex-wrap:wrap">
            <div style="font-weight:900;font-size:1rem">Order #<?= html((string)$oid) ?></div>
            <span style="padding:3px 10px;border-radius:999px;font-size:12px;font-weight:900;background:<?= html($sc) ?>22;color:<?= html($sc) ?>;border:1px solid <?= html($sc) ?>44"><?= html(ucfirst($status)) ?></span>
          </div>
          <div style="margin-top:8px;display:grid;gap:5px">
            <div style="display:flex;justify-content:space-between;gap:10px">
              <span style="color:var(--muted);font-weight:900;font-size:13px">Retailer</span>
              <span style="font-weight:900;font-size:13px"><?= html((string)($o['retailer_name']??'')) ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;gap:10px">
              <span style="color:var(--muted);font-weight:900;font-size:13px">Supplier</span>
              <span style="font-weight:900;font-size:13px"><?= html((string)($o['supplier_name']??'')) ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;gap:10px">
              <span style="color:var(--muted);font-weight:900;font-size:13px">Total</span>
              <span style="font-weight:900;font-size:13px;color:var(--gold)">KES <?= html(number_format((float)($o['total_amount']??0),2)) ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;gap:10px">
              <span style="color:var(--muted);font-weight:900;font-size:13px">Payment</span>
              <span style="font-weight:900;font-size:13px"><?= html(ucfirst($payment)) ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;gap:10px">
              <span style="color:var(--muted);font-weight:900;font-size:13px">Date</span>
              <span style="font-weight:900;font-size:12px;color:var(--muted)"><?= html(date('d M Y', strtotime((string)($o['created_at']??'now')))) ?></span>
            </div>
          </div>
          <!-- Quick status update -->
          <form method="POST" style="margin-top:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <input type="hidden" name="csrf_token" value="<?= html($csrf_token) ?>">
            <input type="hidden" name="action" value="set_status">
            <input type="hidden" name="order_id" value="<?= html((string)$oid) ?>">
            <select name="new_status" style="flex:1;min-width:130px;padding:9px 12px;font-size:13px">
              <?php foreach ($allowed as $s): ?>
                <option value="<?= html($s) ?>" <?= ($status===$s)?'selected':'' ?>><?= html(ucfirst($s)) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary" style="padding:9px 14px;font-size:13px">Update</button>
          </form>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Desktop table (hidden on small screens) -->
  <div id="desktopOrders" style="margin-top:14px">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Order #</th>
            <th>Retailer</th>
            <th>Supplier</th>
            <th>Total</th>
            <th>Status</th>
            <th>Payment</th>
            <th>Date</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($orders)): ?>
            <tr><td colspan="8" style="text-align:center;color:var(--muted);font-weight:900;padding:24px">No orders found.</td></tr>
          <?php else: ?>
            <?php foreach ($orders as $o): ?>
              <?php
                $oid    = (int)($o['id'] ?? 0);
                $status = (string)($o['status'] ?? '');
                $sc     = $statusColors[$status] ?? '#888';
              ?>
              <tr>
                <td style="font-weight:900">#<?= html((string)$oid) ?></td>
                <td><?= html((string)($o['retailer_name']??'')) ?></td>
                <td><?= html((string)($o['supplier_name']??'')) ?></td>
                <td style="color:var(--gold);font-weight:900">KES <?= html(number_format((float)($o['total_amount']??0),2)) ?></td>
                <td>
                  <span style="padding:3px 10px;border-radius:999px;font-size:12px;font-weight:900;background:<?= html($sc) ?>22;color:<?= html($sc) ?>;border:1px solid <?= html($sc) ?>44">
                    <?= html(ucfirst($status)) ?>
                  </span>
                </td>
                <td style="font-weight:900"><?= html(ucfirst((string)($o['payment_status']??''))) ?></td>
                <td style="font-size:12px;color:var(--muted)"><?= html(date('d M Y', strtotime((string)($o['created_at']??'now')))) ?></td>
                <td>
                  <form method="POST" style="display:flex;gap:6px;align-items:center">
                    <input type="hidden" name="csrf_token" value="<?= html($csrf_token) ?>">
                    <input type="hidden" name="action" value="set_status">
                    <input type="hidden" name="order_id" value="<?= html((string)$oid) ?>">
                    <select name="new_status" style="padding:6px 8px;font-size:12px;border-radius:8px;min-width:110px">
                      <?php foreach ($allowed as $s): ?>
                        <option value="<?= html($s) ?>" <?= ($status===$s)?'selected':'' ?>><?= html(ucfirst($s)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn" style="padding:6px 10px;font-size:12px">✓</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</section>

<script>
// Show mobile cards on small screens, desktop table on large screens
function checkScreen() {
  var isMobile = window.innerWidth < 700;
  document.getElementById('mobileOrders').style.display  = isMobile ? 'block' : 'none';
  document.getElementById('desktopOrders').style.display = isMobile ? 'none'  : 'block';
}
checkScreen();
window.addEventListener('resize', checkScreen);
</script>

<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
