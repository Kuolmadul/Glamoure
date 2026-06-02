<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('supplier');

$pdo         = get_pdo();
$page_title  = 'My Earnings';
$supplier_id = current_user_id();

// Summary stats
$stats = ['total_orders'=>0,'paid_orders'=>0,'gross'=>0.0,'platform_fee'=>0.0,'delivery_fee'=>0.0,'net'=>0.0];
try {
    $s = $pdo->prepare("SELECT COUNT(*) AS total_orders, SUM(CASE WHEN payment_status='paid' THEN 1 ELSE 0 END) AS paid_orders, COALESCE(SUM(CASE WHEN payment_status='paid' THEN total_amount ELSE 0 END),0) AS gross FROM orders WHERE supplier_id = ?");
    $s->execute([$supplier_id]);
    $row = $s->fetch();
    if ($row) {
        $stats['total_orders']  = (int)$row['total_orders'];
        $stats['paid_orders']   = (int)$row['paid_orders'];
        $stats['gross']         = (float)$row['gross'];
        $stats['platform_fee']  = round($stats['gross'] * 0.05, 2);
        $stats['delivery_fee']  = round($stats['gross'] * 0.12, 2);
        $stats['net']           = round($stats['gross'] * 0.83, 2);
    }
} catch (Throwable $e) {}

// Monthly earnings
$monthly = [];
try {
    $m = $pdo->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') AS month, COALESCE(SUM(total_amount),0) AS gross FROM orders WHERE supplier_id=? AND payment_status='paid' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month ASC");
    $m->execute([$supplier_id]);
    foreach ($m->fetchAll() as $r) $monthly[$r['month']] = (float)$r['gross'];
} catch (Throwable $e) {}

// Recent paid orders
$orders = [];
try {
    $o = $pdo->prepare("SELECT o.id, o.created_at, o.total_amount, o.status, r.name AS retailer_name FROM orders o JOIN users r ON r.id=o.retailer_id WHERE o.supplier_id=? AND o.payment_status='paid' ORDER BY o.created_at DESC LIMIT 20");
    $o->execute([$supplier_id]);
    $orders = $o->fetchAll();
} catch (Throwable $e) {}

$chartMonths = json_encode(array_keys($monthly));
$chartData   = json_encode(array_values($monthly));

require_once __DIR__ . '/../include/header.php';
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">My Earnings</h2>
      <div style="color:var(--muted);font-weight:900;margin-top:4px">Your revenue breakdown</div>
    </div>
    <a class="btn" href="/Store2/supplier/dashboard.php">Dashboard</a>
  </div>

  <!-- Stats -->
  <div class="stat-grid" style="margin-top:16px">
    <?php $kpis = [
      ['Gross Revenue','KES '.number_format($stats['gross'],2),'#FF9900'],
      ['Platform Fee (5%)','KES '.number_format($stats['platform_fee'],2),'#ef4444'],
      ['Delivery Fee (12%)','KES '.number_format($stats['delivery_fee'],2),'#3b82f6'],
      ['Your Earnings (83%)','KES '.number_format($stats['net'],2),'#10b981'],
      ['Total Orders',(string)$stats['total_orders'],'#a855f7'],
      ['Paid Orders',(string)$stats['paid_orders'],'#10b981'],
    ];
    foreach ($kpis as [$label,$val,$color]): ?>
    <div class="card" style="padding:14px;text-align:center">
      <div style="font-size:1.15rem;font-weight:900;color:<?= html($color) ?>"><?= html($val) ?></div>
      <div style="font-size:11px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.06em;margin-top:4px"><?= html($label) ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Chart -->
  <?php if (!empty($monthly)): ?>
  <div class="card" style="margin-top:16px">
    <h3 style="font-weight:900;margin-bottom:14px"><i class="fa-solid fa-chart-line"></i> Monthly Revenue (6 Months)</h3>
    <div class="chart-container" style="height:220px">
      <canvas id="earningsChart"></canvas>
    </div>
  </div>
  <?php endif; ?>

  <!-- Revenue split -->
  <div class="card" style="margin-top:14px">
    <h3 style="font-weight:900;margin-bottom:14px"><i class="fa-solid fa-money-bill-transfer"></i> How Your Revenue is Split</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;text-align:center">
      <div style="padding:14px;border-radius:14px;background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3)">
        <div style="font-size:1.1rem;font-weight:900;color:#10b981">KES <?= html(number_format($stats['net'],0)) ?></div>
        <div style="font-size:11px;color:var(--muted);font-weight:900;margin-top:4px">You Earn (83%)</div>
      </div>
      <div style="padding:14px;border-radius:14px;background:rgba(59,130,246,.1);border:1px solid rgba(59,130,246,.3)">
        <div style="font-size:1.1rem;font-weight:900;color:#3b82f6">KES <?= html(number_format($stats['delivery_fee'],0)) ?></div>
        <div style="font-size:11px;color:var(--muted);font-weight:900;margin-top:4px">Delivery (12%)</div>
      </div>
      <div style="padding:14px;border-radius:14px;background:rgba(255,153,0,.1);border:1px solid rgba(255,153,0,.3)">
        <div style="font-size:1.1rem;font-weight:900;color:var(--gold)">KES <?= html(number_format($stats['platform_fee'],0)) ?></div>
        <div style="font-size:11px;color:var(--muted);font-weight:900;margin-top:4px">Platform (5%)</div>
      </div>
    </div>
  </div>

  <!-- Paid orders list -->
  <?php if (!empty($orders)): ?>
  <div class="card" style="margin-top:14px">
    <h3 style="font-weight:900;margin-bottom:12px">Recent Paid Orders</h3>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>#</th><th>Retailer</th><th>Amount</th><th>Your Cut</th><th>Date</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td style="font-weight:900">#<?= html((string)$o['id']) ?></td>
              <td><?= html((string)$o['retailer_name']) ?></td>
              <td style="color:var(--gold);font-weight:900">KES <?= html(number_format((float)$o['total_amount'],0)) ?></td>
              <td style="color:#10b981;font-weight:900">KES <?= html(number_format((float)$o['total_amount']*0.83,0)) ?></td>
              <td style="font-size:12px;color:var(--muted)"><?= html(date('d M Y', strtotime((string)$o['created_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

</section>

<script>
Chart.defaults.color = 'rgba(245,245,247,0.65)';
Chart.defaults.borderColor = 'rgba(245,245,247,0.1)';
var ctx = document.getElementById('earningsChart');
if (ctx) new Chart(ctx, {
  type: 'bar',
  data: {
    labels: <?= $chartMonths ?>,
    datasets: [{
      label: 'Gross Revenue (KES)',
      data: <?= $chartData ?>,
      backgroundColor: 'rgba(16,185,129,0.4)',
      borderColor: '#10b981',
      borderWidth: 2, borderRadius: 8,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { grid:{color:'rgba(245,245,247,0.08)'}, ticks:{callback:function(v){return 'KES '+v.toLocaleString();}} },
      x: { grid:{display:false} }
    }
  }
});
</script>

<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
