<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('admin');

$pdo = get_pdo();
$page_title = 'Admin Dashboard';

// Stats
$stats = [];
$stats['total_users'] = (int)($pdo->query("SELECT COUNT(*) AS c FROM users")->fetch()['c'] ?? 0);
$stats['active_suppliers'] = (int)($pdo->query("SELECT COUNT(*) AS c FROM users WHERE role='supplier' AND is_active=1")->fetch()['c'] ?? 0);
$stats['active_retailers'] = (int)($pdo->query("SELECT COUNT(*) AS c FROM users WHERE role='retailer' AND is_active=1")->fetch()['c'] ?? 0);
$stats['total_products'] = (int)($pdo->query("SELECT COUNT(*) AS c FROM products")->fetch()['c'] ?? 0);
$stats['total_orders'] = (int)($pdo->query("SELECT COUNT(*) AS c FROM orders")->fetch()['c'] ?? 0);
$stats['total_revenue'] = (float)($pdo->query("SELECT COALESCE(SUM(total_amount),0) AS s FROM orders WHERE payment_status='paid'")->fetch()['s'] ?? 0);

// Recent orders
$stmt = $pdo->prepare("SELECT o.id, o.retailer_id, r.name AS retailer_name, o.supplier_id, s.name AS supplier_name,
    o.total_amount, o.status, o.payment_status, o.created_at
    FROM orders o
    JOIN users r ON r.id = o.retailer_id
    JOIN users s ON s.id = o.supplier_id
    ORDER BY o.created_at DESC
    LIMIT 10");
$stmt->execute();
$recent_orders = $stmt->fetchAll();

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900;margin-bottom:16px">Dashboard</h2>

  <div class="dashboard-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px">
    <?php foreach ([
      ['label' => 'Total Users', 'value' => (string)$stats['total_users']],
      ['label' => 'Active Suppliers', 'value' => (string)$stats['active_suppliers']],
      ['label' => 'Active Retailers', 'value' => (string)$stats['active_retailers']],
      ['label' => 'Total Products', 'value' => (string)$stats['total_products']],
      ['label' => 'Total Orders', 'value' => (string)$stats['total_orders']],
      ['label' => 'Total Revenue (Paid)', 'value' => 'KES ' . number_format((float)$stats['total_revenue'], 2)]
    ] as $card): ?>
      <div class="card" style="text-align:center;padding:18px">
        <div style="font-weight:900;font-size:1.5rem"><?= html($card['value']) ?></div>
        <div style="margin-top:6px;color:var(--muted);font-weight:900;font-size:12px;letter-spacing:.08em;text-transform:uppercase"><?= html($card['label']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <div style="margin-top:18px" class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
      <h3 style="font-weight:900">Recent Orders</h3>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="btn" href="<?= html(BASE_URL) ?>/admin/manageusers.php">Manage Users</a>
        <a class="btn" href="<?= html(BASE_URL) ?>/admin/manageorders.php">Manage Orders</a>
      </div>
    </div>

    <table class="table" style="margin-top:14px">
      <thead>
        <tr>
          <th>Order</th>
          <th>Retailer</th>
          <th>Supplier</th>
          <th>Total</th>
          <th>Status</th>
          <th>Payment</th>
          <th>Created</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recent_orders as $o): ?>
          <tr>
            <td>#<?= html((string)($o['id'] ?? 0)) ?></td>
            <td><?= html((string)($o['retailer_name'] ?? '')) ?></td>
            <td><?= html((string)($o['supplier_name'] ?? '')) ?></td>
            <td><?= html('KES ' . number_format((float)($o['total_amount'] ?? 0), 2)) ?></td>
            <td><?= html((string)($o['status'] ?? '')) ?></td>
            <td><?= html((string)($o['payment_status'] ?? '')) ?></td>
            <td><?= html((string)($o['created_at'] ?? '')) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($recent_orders)): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--muted);font-weight:900">No orders</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div style="margin-top:18px" class="card">
    <h3 style="font-weight:900;margin-bottom:12px">Quick Links</h3>
  <div class="dash-nav">
      <a class="btn btn-primary" href="/Store2/admin/overview.php"><i class="fa-solid fa-chart-bar"></i> Overview</a>
      <a class="btn" href="/Store2/admin/manageusers.php"><i class="fa-solid fa-users"></i> Users</a>
      <a class="btn" href="/Store2/admin/managesuppliers.php"><i class="fa-solid fa-industry"></i> Suppliers</a>
      <a class="btn" href="/Store2/admin/manageorders.php"><i class="fa-solid fa-box"></i> Orders</a>
      <a class="btn" href="/Store2/admin/manageproducts.php"><i class="fa-solid fa-tag"></i> Products</a>
      <a class="btn" href="/Store2/admin/earnings.php"><i class="fa-solid fa-money-bill"></i> Earnings</a>
      <a class="btn" href="/Store2/admin/reports.php"><i class="fa-solid fa-triangle-exclamation"></i> Reports</a>
      <a class="btn" href="/Store2/admin/analytics.php"><i class="fa-solid fa-chart-line"></i> Analytics</a>
      <a class="btn" href="/Store2/admin/addproduct.php"><i class="fa-solid fa-plus"></i> Add Product</a>
      <a class="btn" href="/Store2/admin/setupdatabase.php"><i class="fa-solid fa-database"></i> DB Setup</a>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>

