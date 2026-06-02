<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('admin');

$pdo        = get_pdo();
$page_title = 'Platform Overview';

// ── Core stats ──
$totalUsers      = (int)($pdo->query("SELECT COUNT(*) AS c FROM users")->fetch()['c'] ?? 0);
$totalSuppliers  = (int)($pdo->query("SELECT COUNT(*) AS c FROM users WHERE role='supplier'")->fetch()['c'] ?? 0);
$totalRetailers  = (int)($pdo->query("SELECT COUNT(*) AS c FROM users WHERE role='retailer'")->fetch()['c'] ?? 0);
$activeSuppliers = (int)($pdo->query("SELECT COUNT(*) AS c FROM users WHERE role='supplier' AND is_active=1")->fetch()['c'] ?? 0);
$pendingSuppliers= $totalSuppliers - $activeSuppliers;
$totalProducts   = (int)($pdo->query("SELECT COUNT(*) AS c FROM products WHERE status='active'")->fetch()['c'] ?? 0);
$totalOrders     = (int)($pdo->query("SELECT COUNT(*) AS c FROM orders")->fetch()['c'] ?? 0);
$paidOrders      = (int)($pdo->query("SELECT COUNT(*) AS c FROM orders WHERE payment_status='paid'")->fetch()['c'] ?? 0);
$totalRevenue    = (float)($pdo->query("SELECT COALESCE(SUM(total_amount),0) AS s FROM orders WHERE payment_status='paid'")->fetch()['s'] ?? 0);
$platformFees    = round($totalRevenue * 0.05, 2);
$deliveryFees    = round($totalRevenue * 0.12, 2);

// ── Orders by status ──
$ordersByStatus = [];
try {
    $os = $pdo->query("SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status");
    foreach ($os->fetchAll() as $r) $ordersByStatus[$r['status']] = (int)$r['cnt'];
} catch (Throwable $e) {}

// ── Revenue last 7 months ──
$revenueByMonth = [];
try {
    $rm = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS month, COALESCE(SUM(total_amount),0) AS revenue FROM orders WHERE payment_status='paid' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 MONTH) GROUP BY month ORDER BY month ASC");
    foreach ($rm->fetchAll() as $r) $revenueByMonth[$r['month']] = (float)$r['revenue'];
} catch (Throwable $e) {}

// ── New users last 6 months ──
$usersByMonth = [];
try {
    $um = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS month, COUNT(*) AS cnt FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month ASC");
    foreach ($um->fetchAll() as $r) $usersByMonth[$r['month']] = (int)$r['cnt'];
} catch (Throwable $e) {}

// ── Top suppliers by revenue ──
$topSuppliers = [];
try {
    $ts = $pdo->query("SELECT u.name, COALESCE(SUM(o.total_amount),0) AS revenue, COUNT(o.id) AS orders FROM users u LEFT JOIN orders o ON o.supplier_id=u.id AND o.payment_status='paid' WHERE u.role='supplier' GROUP BY u.id, u.name ORDER BY revenue DESC LIMIT 5");
    $topSuppliers = $ts->fetchAll();
} catch (Throwable $e) {}

// ── Recent orders ──
$recentOrders = [];
try {
    $ro = $pdo->query("SELECT o.id, o.created_at, o.total_amount, o.status, o.payment_status, r.name AS retailer_name, s.name AS supplier_name FROM orders o JOIN users r ON r.id=o.retailer_id JOIN users s ON s.id=o.supplier_id ORDER BY o.created_at DESC LIMIT 8");
    $recentOrders = $ro->fetchAll();
} catch (Throwable $e) {}

// ── Pending reports ──
$openReports = 0;
try { $openReports = (int)($pdo->query("SELECT COUNT(*) AS c FROM reports WHERE status='open'")->fetch()['c'] ?? 0); } catch (Throwable $e) {}

// ── Deletion requests ──
$pendingDeletions = 0;
try { $pendingDeletions = (int)($pdo->query("SELECT COUNT(*) AS c FROM account_deletion_requests WHERE status='pending'")->fetch()['c'] ?? 0); } catch (Throwable $e) {}

// JSON for charts
$chartRevenue = json_encode(array_values($revenueByMonth));
$chartMonths  = json_encode(array_keys($revenueByMonth));
$chartUsers   = json_encode(array_values($usersByMonth));
$chartUserMonths = json_encode(array_keys($usersByMonth));

$donutLabels = json_encode(array_keys($ordersByStatus));
$donutData   = json_encode(array_values($ordersByStatus));

require_once __DIR__ . '/../include/header.php';
?>
<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Platform Overview</h2>
      <div style="margin-top:4px;color:var(--muted);font-weight:900;font-size:13px">Live analytics — <?= html(date('d M Y, H:i')) ?></div>
    </div>
    <a class="btn" href="/Store2/admin/dashboard.php">Dashboard</a>
  </div>

  <!-- ── KPI STAT CARDS ── -->
  <div class="stat-grid" style="margin-top:16px">
    <?php
    $kpis = [
      ['Total Revenue',      'KES ' . number_format($totalRevenue,0), '#FF9900', '<i class="fa-solid fa-money-bill"></i>',                          ''],
      ['Platform Fees',      'KES ' . number_format($platformFees,0), '#10b981', '<i class="fa-solid fa-chart-bar"></i>',                           ''],
      ['Delivery Fees',      'KES ' . number_format($deliveryFees,0), '#3b82f6', '<i class="fa-solid fa-truck"></i>',                               ''],
      ['Total Orders',       (string)$totalOrders,                    '#a855f7', '<i class="fa-solid fa-box"></i>',                                 '/Store2/admin/manageorders.php'],
      ['Paid Orders',        (string)$paidOrders,                     '#10b981', '<i class="fa-solid fa-circle-check" style="color:#10b981"></i>',  '/Store2/admin/manageorders.php'],
      ['Total Products',     (string)$totalProducts,                  '#f59e0b', '<i class="fa-solid fa-tag"></i>',                                 '/Store2/admin/manageproducts.php'],
      ['Suppliers',          $totalSuppliers . ' (' . $pendingSuppliers . ' pending)', '#FF9900', '<i class="fa-solid fa-industry"></i>',           '/Store2/admin/managesuppliers.php'],
      ['Retailers',          (string)$totalRetailers,                 '#3b82f6', '<i class="fa-solid fa-bag-shopping"></i>',                        '/Store2/admin/manageusers.php'],
      ['Open Reports',       (string)$openReports,                    '#ef4444', '<i class="fa-solid fa-triangle-exclamation"></i>',                '/Store2/admin/reports.php'],
      ['Deletion Requests',  (string)$pendingDeletions,               '#ef4444', '<i class="fa-solid fa-trash"></i>',                               '/Store2/admin/earnings.php'],
    ];
    foreach ($kpis as [$label, $val, $color, $icon, $link]):
    ?>
    <?php if ($link): ?>
    <a href="<?= html($link) ?>" class="card" style="padding:14px;text-align:center;text-decoration:none;display:block;cursor:pointer;transition:transform .15s,box-shadow .15s" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 6px 24px rgba(0,0,0,.4)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
      <div style="font-size:1.5rem;margin-bottom:4px"><?= $icon ?></div>
      <div style="font-size:1.2rem;font-weight:900;color:<?= html($color) ?>"><?= html($val) ?></div>
      <div style="font-size:11px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.06em;margin-top:4px"><?= html($label) ?></div>
      <div style="font-size:10px;color:var(--muted);margin-top:6px;opacity:.6">View →</div>
    </a>
    <?php else: ?>
    <div class="card" style="padding:14px;text-align:center">
      <div style="font-size:1.5rem;margin-bottom:4px"><?= $icon ?></div>
      <div style="font-size:1.2rem;font-weight:900;color:<?= html($color) ?>"><?= html($val) ?></div>
      <div style="font-size:11px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.06em;margin-top:4px"><?= html($label) ?></div>
    </div>
    <?php endif; ?>
    <?php endforeach; ?>
  </div>

  <!-- ── CHARTS ROW 1 ── -->
  <div style="display:grid;grid-template-columns:1fr;gap:14px;margin-top:16px">
    <div class="card">
      <h3 style="font-weight:900;font-size:1rem;margin-bottom:14px"><i class="fa-solid fa-chart-line"></i> Revenue — Last 7 Months</h3>
      <div class="chart-container" style="height:220px">
        <canvas id="revenueChart"></canvas>
      </div>
    </div>
  </div>

  <!-- ── CHARTS ROW 2 ── -->
  <div style="display:grid;grid-template-columns:1fr;gap:14px;margin-top:14px">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;flex-wrap:wrap">
      <div class="card">
        <h3 style="font-weight:900;font-size:1rem;margin-bottom:14px"><i class="fa-solid fa-chart-pie"></i> Orders by Status</h3>
        <div class="chart-container" style="height:200px">
          <canvas id="statusChart"></canvas>
        </div>
      </div>
      <div class="card">
        <h3 style="font-weight:900;font-size:1rem;margin-bottom:14px"><i class="fa-solid fa-users"></i> New Users — Last 6 Months</h3>
        <div class="chart-container" style="height:200px">
          <canvas id="usersChart"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- ── TOP SUPPLIERS ── -->
  <?php if (!empty($topSuppliers)): ?>
  <div class="card" style="margin-top:14px">
    <h3 style="font-weight:900;font-size:1rem;margin-bottom:14px"><i class="fa-solid fa-trophy"></i> Top 5 Suppliers by Revenue</h3>
    <div style="display:grid;gap:10px">
      <?php foreach ($topSuppliers as $i => $s):
        $maxRev = (float)($topSuppliers[0]['revenue'] ?? 1);
        $pct    = $maxRev > 0 ? round((float)$s['revenue'] / $maxRev * 100) : 0;
        $medals = ['<i class="fa-solid fa-medal" style="color:#FFD700"></i>','<i class="fa-solid fa-medal" style="color:#C0C0C0"></i>','<i class="fa-solid fa-medal" style="color:#CD7F32"></i>','4','5'];
      ?>
      <div style="display:flex;align-items:center;gap:12px">
        <div style="font-size:1.3rem;width:28px;text-align:center"><?= $medals[$i] ?? ($i+1) ?></div>
        <div style="flex:1;min-width:0">
          <div style="font-weight:900;font-size:14px"><?= html((string)$s['name']) ?></div>
          <div style="margin-top:5px;height:8px;background:var(--line);border-radius:999px;overflow:hidden">
            <div style="height:100%;width:<?= $pct ?>%;background:var(--gold);border-radius:999px;transition:width .5s"></div>
          </div>
        </div>
        <div style="text-align:right;white-space:nowrap">
          <div style="font-weight:900;color:var(--gold)">KES <?= html(number_format((float)$s['revenue'],0)) ?></div>
          <div style="font-size:12px;color:var(--muted);font-weight:900"><?= html((string)$s['orders']) ?> orders</div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── REVENUE SPLIT VISUAL ── -->
  <div class="card" style="margin-top:14px">
    <h3 style="font-weight:900;font-size:1rem;margin-bottom:14px"><i class="fa-solid fa-money-bill-transfer"></i> Revenue Split</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:10px;text-align:center">
      <?php
        $splits = [
          ['Supplier Earnings (83%)','#10b981', $totalRevenue * 0.83],
          ['Delivery Fee (12%)','#3b82f6', $deliveryFees],
          ['Platform Fee (5%)','#FF9900', $platformFees],
        ];
        foreach ($splits as [$label,$color,$amount]):
      ?>
      <div style="padding:14px;border-radius:14px;background:<?= html($color) ?>18;border:1px solid <?= html($color) ?>44">
        <div style="font-size:1.1rem;font-weight:900;color:<?= html($color) ?>">KES <?= html(number_format($amount,0)) ?></div>
        <div style="font-size:11px;color:var(--muted);font-weight:900;margin-top:4px"><?= html($label) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- ── RECENT ORDERS TABLE ── -->
  <div class="card" style="margin-top:14px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:10px">
      <h3 style="font-weight:900;font-size:1rem"><i class="fa-solid fa-clock"></i> Recent Orders</h3>
      <a class="btn" href="/Store2/admin/manageorders.php" style="padding:8px 14px;font-size:13px">View All</a>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>#</th><th>Retailer</th><th>Supplier</th>
            <th>Amount</th><th>Status</th><th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentOrders)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--muted);font-weight:900;padding:24px">No orders yet</td></tr>
          <?php else: ?>
            <?php foreach ($recentOrders as $o): ?>
              <tr>
                <td style="font-weight:900">#<?= html((string)$o['id']) ?></td>
                <td><?= html((string)$o['retailer_name']) ?></td>
                <td><?= html((string)$o['supplier_name']) ?></td>
                <td style="color:var(--gold);font-weight:900">KES <?= html(number_format((float)$o['total_amount'],0)) ?></td>
                <td><span class="badge <?= html((string)$o['status']) ?>"><?= html(ucfirst((string)$o['status'])) ?></span></td>
                <td style="font-size:12px;color:var(--muted)"><?= html(date('d M Y', strtotime((string)$o['created_at']))) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ── QUICK ACTIONS ── -->
  <?php if ($openReports > 0 || $pendingDeletions > 0 || $pendingSuppliers > 0): ?>
  <div class="card" style="margin-top:14px;border-color:rgba(255,153,0,.4)">
    <h3 style="font-weight:900;font-size:1rem;margin-bottom:12px"><i class="fa-solid fa-bolt"></i> Action Required</h3>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <?php if ($pendingSuppliers > 0): ?>
        <a class="btn btn-primary" href="/Store2/admin/manageusers.php" style="font-size:13px">
          <i class="fa-solid fa-industry"></i> <?= $pendingSuppliers ?> Supplier<?= $pendingSuppliers>1?'s':'' ?> Pending Approval
        </a>
      <?php endif; ?>
      <?php if ($openReports > 0): ?>
        <a class="btn" href="/Store2/admin/reports.php" style="font-size:13px;border-color:rgba(255,80,80,.5);color:rgba(255,120,120,.9)">
          <i class="fa-solid fa-triangle-exclamation"></i> <?= $openReports ?> Open Report<?= $openReports>1?'s':'' ?>
        </a>
      <?php endif; ?>
      <?php if ($pendingDeletions > 0): ?>
        <a class="btn" href="/Store2/admin/earnings.php" style="font-size:13px;border-color:rgba(255,80,80,.5);color:rgba(255,120,120,.9)">
          <i class="fa-solid fa-trash"></i> <?= $pendingDeletions ?> Deletion Request<?= $pendingDeletions>1?'s':'' ?>
        </a>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

</section>

<script>
Chart.defaults.color = 'rgba(245,245,247,0.65)';
Chart.defaults.borderColor = 'rgba(245,245,247,0.1)';
Chart.defaults.font.family = 'system-ui, sans-serif';

// Revenue chart
var revenueCtx = document.getElementById('revenueChart');
if (revenueCtx) {
  new Chart(revenueCtx, {
    type: 'bar',
    data: {
      labels: <?= $chartMonths ?>,
      datasets: [{
        label: 'Revenue (KES)',
        data: <?= $chartRevenue ?>,
        backgroundColor: 'rgba(255,153,0,0.35)',
        borderColor: 'rgba(255,153,0,0.9)',
        borderWidth: 2,
        borderRadius: 8,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: {
          grid: { color: 'rgba(245,245,247,0.08)' },
          ticks: { callback: function(v){ return 'KES ' + v.toLocaleString(); } }
        },
        x: { grid: { display: false } }
      }
    }
  });
}

// Status donut
var statusCtx = document.getElementById('statusChart');
if (statusCtx) {
  var labels = <?= $donutLabels ?>;
  var data   = <?= $donutData ?>;
  var colors = { pending:'#FF9900', confirmed:'#3b82f6', shipped:'#a855f7', delivered:'#10b981', cancelled:'#ef4444' };
  var bgColors = labels.map(function(l){ return colors[l] || '#888'; });
  new Chart(statusCtx, {
    type: 'doughnut',
    data: {
      labels: labels.map(function(l){ return l.charAt(0).toUpperCase()+l.slice(1); }),
      datasets: [{ data: data, backgroundColor: bgColors, borderWidth: 2, borderColor: '#0b0b0d' }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom', labels: { padding: 12, font: { size: 12 } } } },
      cutout: '65%'
    }
  });
}

// Users chart
var usersCtx = document.getElementById('usersChart');
if (usersCtx) {
  new Chart(usersCtx, {
    type: 'line',
    data: {
      labels: <?= $chartUserMonths ?>,
      datasets: [{
        label: 'New Users',
        data: <?= $chartUsers ?>,
        borderColor: '#10b981',
        backgroundColor: 'rgba(16,185,129,0.15)',
        borderWidth: 2, fill: true, tension: 0.4,
        pointBackgroundColor: '#10b981', pointRadius: 4,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { grid: { color: 'rgba(245,245,247,0.08)' }, ticks: { precision: 0 } },
        x: { grid: { display: false } }
      }
    }
  });
}
</script>

<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
