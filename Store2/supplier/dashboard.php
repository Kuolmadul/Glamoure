<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('supplier');


$pdo = get_pdo();
$page_title = 'Supplier Dashboard';
$supplierId = current_user_id();

// Schema-tolerant counts (prevents fatals if setup hasn't been run yet)
$hasProducts = false;
$stmt = $pdo->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'glamourstore' AND TABLE_NAME = 'products' LIMIT 1");
$stmt->execute();
$hasProducts = (bool)($stmt->fetch()['1'] ?? $stmt->fetchColumn());

$hasOrders = false;
$stmt2 = $pdo->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'glamourstore' AND TABLE_NAME = 'orders' LIMIT 1");
$stmt2->execute();
$hasOrders = (bool)($stmt2->fetch()['1'] ?? $stmt2->fetchColumn());

$myProducts = 0;
$pendingOrders = 0;
$completedOrders = 0;
$totalEarnings = 0.0;
$recentOrders = [];

if ($hasProducts) {
    $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM products WHERE supplier_id = ?');
    $stmt->execute([$supplierId]);
    $myProducts = (int)($stmt->fetch()['c'] ?? 0);
}

if ($hasOrders) {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM orders WHERE supplier_id = ? AND status IN ('pending','confirmed')");
    $stmt->execute([$supplierId]);
    $pendingOrders = (int)($stmt->fetch()['c'] ?? 0);

    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM orders WHERE supplier_id = ? AND status IN ('delivered')");
    $stmt->execute([$supplierId]);
    $completedOrders = (int)($stmt->fetch()['c'] ?? 0);

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) AS s FROM orders WHERE supplier_id = ? AND payment_status='paid'");
    $stmt->execute([$supplierId]);
    $totalEarnings = (float)($stmt->fetch()['s'] ?? 0);

    $stmt = $pdo->prepare(
        "SELECT o.id, o.created_at, o.total_amount, o.status, o.payment_status,
                r.name AS retailer_name
         FROM orders o
         JOIN users r ON r.id = o.retailer_id
         WHERE o.supplier_id = ?
         ORDER BY o.created_at DESC
         LIMIT 10"
    );
    $stmt->execute([$supplierId]);
    $recentOrders = $stmt->fetchAll();
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Supplier Dashboard</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Stats and recent orders for your products</div>
    </div>
  <div class="dash-nav">
      <a class="btn btn-primary" href="/Store2/supplier/products.php"><i class="fa-solid fa-tag"></i> My Products</a>
      <a class="btn" href="/Store2/supplier/addproduct.php"><i class="fa-solid fa-plus"></i> Add Product</a>
      <a class="btn" href="/Store2/supplier/orders.php"><i class="fa-solid fa-box"></i> Orders</a>
      <a class="btn" href="/Store2/supplier/earnings.php"><i class="fa-solid fa-money-bill"></i> Earnings</a>
      <a class="btn" href="/Store2/supplier/profile.php"><i class="fa-solid fa-user"></i> My Profile</a>
      <a class="btn" href="/Store2/rfq/browse.php"><i class="fa-solid fa-clipboard"></i> Browse RFQs</a>
      <a class="btn" href="/Store2/submit_report.php"><i class="fa-solid fa-triangle-exclamation"></i> Report Issue</a>
      <a class="btn" href="/Store2/request_deletion.php" style="border-color:rgba(255,80,80,.5);color:rgba(255,80,80,.9)"><i class="fa-solid fa-trash"></i> Delete Account</a>
    </div>

  </div>

  <div class="card" style="margin-top:16px">
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px">
      <div class="card" style="box-shadow:none;background:transparent">
        <div style="font-size:12px;color:var(--muted);font-weight:900;letter-spacing:.08em;text-transform:uppercase">My Products</div>
        <div style="font-size:2rem;font-weight:900;margin-top:8px"><?= html((string)$myProducts) ?></div>
      </div>
      <div class="card" style="box-shadow:none;background:transparent">
        <div style="font-size:12px;color:var(--muted);font-weight:900;letter-spacing:.08em;text-transform:uppercase">Pending Orders</div>
        <div style="font-size:2rem;font-weight:900;margin-top:8px"><?= html((string)$pendingOrders) ?></div>
      </div>
      <div class="card" style="box-shadow:none;background:transparent">
        <div style="font-size:12px;color:var(--muted);font-weight:900;letter-spacing:.08em;text-transform:uppercase">Completed Orders</div>
        <div style="font-size:2rem;font-weight:900;margin-top:8px"><?= html((string)$completedOrders) ?></div>
      </div>
      <div class="card" style="box-shadow:none;background:transparent">
        <div style="font-size:12px;color:var(--muted);font-weight:900;letter-spacing:.08em;text-transform:uppercase">Total Earnings (Paid)</div>
        <div style="font-size:1.8rem;font-weight:900;margin-top:8px">KES <?= html(number_format($totalEarnings,2)) ?></div>
      </div>
    </div>
  </div>

  <div class="card" style="margin-top:14px">
    <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:10px">Recent Orders</h3>
    <div class="table-wrap"><table class="table">
      <thead>
        <tr>
          <th>Order #</th>
          <th>Retailer</th>
          <th>Total</th>
          <th>Status</th>
          <th>Payment</th>
          <th>Created</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($recentOrders)): ?>
        <tr><td colspan="6" style="text-align:center;color:var(--muted);font-weight:900">No orders yet</td></tr>
      <?php else: ?>
        <?php foreach ($recentOrders as $o): ?>
          <tr>
            <td><?= html((string)($o['id'] ?? '')) ?></td>
            <td><?= html((string)($o['retailer_name'] ?? '')) ?></td>
            <td><?= html('KES ' . number_format((float)($o['total_amount'] ?? 0),2)) ?></td>
            <td><?= html((string)($o['status'] ?? '')) ?></td>
            <td><?= html((string)($o['payment_status'] ?? '')) ?></td>
            <td><?= html((string)($o['created_at'] ?? '')) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table></div>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>

