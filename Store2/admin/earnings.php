<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('admin');

$pdo        = get_pdo();
$page_title = 'Platform Earnings';

// Per supplier earnings
$bySupplier = [];
try {
    $s = $pdo->query("SELECT u.id, u.name AS supplier_name, COUNT(o.id) AS total_orders, COALESCE(SUM(o.total_amount),0) AS gross_revenue, COALESCE(SUM(o.total_amount * 0.05),0) AS platform_fee, COALESCE(SUM(o.total_amount * 0.12),0) AS delivery_fee, COALESCE(SUM(o.total_amount * 0.83),0) AS supplier_earnings FROM users u LEFT JOIN orders o ON o.supplier_id = u.id AND o.payment_status='paid' WHERE u.role='supplier' GROUP BY u.id, u.name ORDER BY gross_revenue DESC");
    $bySupplier = $s ? $s->fetchAll() : [];
} catch (Throwable $e) {}

// Per retailer spend
$byRetailer = [];
try {
    $r = $pdo->query("SELECT u.id, u.name AS retailer_name, COUNT(o.id) AS total_orders, COALESCE(SUM(o.total_amount),0) AS total_spent FROM users u LEFT JOIN orders o ON o.retailer_id = u.id AND o.payment_status='paid' WHERE u.role='retailer' GROUP BY u.id, u.name ORDER BY total_spent DESC");
    $byRetailer = $r ? $r->fetchAll() : [];
} catch (Throwable $e) {}

// Totals
$totalRevenue     = array_sum(array_column($bySupplier, 'gross_revenue'));
$totalPlatformFee = array_sum(array_column($bySupplier, 'platform_fee'));
$totalDeliveryFee = array_sum(array_column($bySupplier, 'delivery_fee'));

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Platform Earnings</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Revenue breakdown per supplier and retailer</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/admin/dashboard.php">Dashboard</a>
  </div>

  <!-- Platform Totals -->
  <div style="margin-top:16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px">
    <div class="card" style="text-align:center;padding:18px">
      <div style="font-size:1.5rem;font-weight:900;color:var(--gold)">KES <?= html(number_format($totalRevenue,2)) ?></div>
      <div style="color:var(--muted);font-weight:900;font-size:12px;margin-top:6px;text-transform:uppercase;letter-spacing:.08em">Gross Revenue</div>
    </div>
    <div class="card" style="text-align:center;padding:18px">
      <div style="font-size:1.5rem;font-weight:900;color:#10b981">KES <?= html(number_format($totalPlatformFee,2)) ?></div>
      <div style="color:var(--muted);font-weight:900;font-size:12px;margin-top:6px;text-transform:uppercase;letter-spacing:.08em">Platform Fees (5%)</div>
    </div>
    <div class="card" style="text-align:center;padding:18px">
      <div style="font-size:1.5rem;font-weight:900;color:#3b82f6">KES <?= html(number_format($totalDeliveryFee,2)) ?></div>
      <div style="color:var(--muted);font-weight:900;font-size:12px;margin-top:6px;text-transform:uppercase;letter-spacing:.08em">Delivery Fees (12%)</div>
    </div>
  </div>

  <!-- Per Supplier -->
  <div class="card" style="margin-top:16px">
    <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:12px">Earnings by Supplier</h3>
    <div style="overflow-x:auto;-webkit-overflow-scrolling:touch">
      <table class="table" style="width:100%;min-width:600px">
        <thead>
          <tr>
            <th>Supplier</th>
            <th>Orders</th>
            <th>Gross Revenue</th>
            <th>Platform Fee (5%)</th>
            <th>Delivery Fee (12%)</th>
            <th>Supplier Earns (83%)</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($bySupplier)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--muted);font-weight:900">No data yet</td></tr>
          <?php else: ?>
            <?php foreach ($bySupplier as $s): ?>
              <tr>
                <td style="font-weight:900"><?= html((string)$s['supplier_name']) ?></td>
                <td><?= html((string)$s['total_orders']) ?></td>
                <td style="color:var(--gold);font-weight:900">KES <?= html(number_format((float)$s['gross_revenue'],2)) ?></td>
                <td style="color:#10b981;font-weight:900">KES <?= html(number_format((float)$s['platform_fee'],2)) ?></td>
                <td style="color:#3b82f6;font-weight:900">KES <?= html(number_format((float)$s['delivery_fee'],2)) ?></td>
                <td style="font-weight:900">KES <?= html(number_format((float)$s['supplier_earnings'],2)) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Per Retailer -->
  <div class="card" style="margin-top:14px">
    <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:12px">Spend by Retailer</h3>
    <div style="overflow-x:auto;-webkit-overflow-scrolling:touch">
      <table class="table" style="width:100%;min-width:400px">
        <thead>
          <tr>
            <th>Retailer</th>
            <th>Total Orders</th>
            <th>Total Spent</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($byRetailer)): ?>
            <tr><td colspan="3" style="text-align:center;color:var(--muted);font-weight:900">No data yet</td></tr>
          <?php else: ?>
            <?php foreach ($byRetailer as $r): ?>
              <tr>
                <td style="font-weight:900"><?= html((string)$r['retailer_name']) ?></td>
                <td><?= html((string)$r['total_orders']) ?></td>
                <td style="color:var(--gold);font-weight:900">KES <?= html(number_format((float)$r['total_spent'],2)) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Deletion requests -->
  <?php
    $deletions = [];
    try {
        $d = $pdo->query("SELECT dr.id, dr.reason, dr.status, dr.created_at, u.name, u.email, u.role FROM account_deletion_requests dr JOIN users u ON u.id = dr.user_id WHERE dr.status='pending' ORDER BY dr.created_at DESC LIMIT 50");
        $deletions = $d ? $d->fetchAll() : [];
    } catch (Throwable $e) {}
  ?>
  <?php if (!empty($deletions)): ?>
  <div class="card" style="margin-top:14px">
    <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:12px"><i class="fa-solid fa-triangle-exclamation"></i> Pending Account Deletion Requests (<?= count($deletions) ?>)</h3>
    <div style="display:grid;gap:10px">
      <?php foreach ($deletions as $dr): ?>
        <div style="padding:12px;border:1px solid rgba(255,80,80,.3);border-radius:14px">
          <div style="font-weight:900"><?= html((string)$dr['name']) ?> — <?= html((string)$dr['email']) ?> (<?= html((string)$dr['role']) ?>)</div>
          <?php if ($dr['reason']): ?><div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:4px"><?= html((string)$dr['reason']) ?></div><?php endif; ?>
          <div style="margin-top:4px;font-size:12px;color:var(--muted);font-weight:900"><?= html((string)$dr['created_at']) ?></div>
          <div style="margin-top:8px;font-size:13px;color:var(--muted);font-weight:900">Go to <a href="<?= html(BASE_URL) ?>/admin/manageusers.php" style="color:var(--gold)">Manage Users</a> to process this request.</div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
