<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('admin');

$pdo        = get_pdo();
$page_title = 'Analytics';

// Monthly revenue - last 12 months
$monthlyRevenue = []; $monthlyOrders = [];
try {
    $mr = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS m, COALESCE(SUM(total_amount),0) AS rev, COUNT(*) AS cnt FROM orders WHERE payment_status='paid' AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY m ORDER BY m ASC");
    foreach ($mr->fetchAll() as $r) {
        $monthlyRevenue[$r['m']] = (float)$r['rev'];
        $monthlyOrders[$r['m']]  = (int)$r['cnt'];
    }
} catch (Throwable $e) {}

// Top products
$topProducts = [];
try {
    $tp = $pdo->query("SELECT p.name, SUM(oi.quantity) AS total_qty, SUM(oi.quantity * oi.unit_price) AS revenue FROM order_items oi JOIN products p ON p.id=oi.product_id JOIN orders o ON o.id=oi.order_id WHERE o.payment_status='paid' GROUP BY oi.product_id, p.name ORDER BY revenue DESC LIMIT 8");
    $topProducts = $tp ? $tp->fetchAll() : [];
} catch (Throwable $e) {}

// Category distribution
$catDist = [];
try {
    $cd = $pdo->query("SELECT c.name, COUNT(p.id) AS cnt FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.status='active' GROUP BY c.id, c.name ORDER BY cnt DESC");
    $catDist = $cd ? $cd->fetchAll() : [];
} catch (Throwable $e) {}

// Conversion: orders by payment status
$paymentStats = [];
try {
    $ps = $pdo->query("SELECT payment_status, COUNT(*) AS cnt FROM orders GROUP BY payment_status");
    foreach ($ps->fetchAll() as $r) $paymentStats[$r['payment_status']] = (int)$r['cnt'];
} catch (Throwable $e) {}

$revJson   = json_encode(array_values($monthlyRevenue));
$ordJson   = json_encode(array_values($monthlyOrders));
$monJson   = json_encode(array_keys($monthlyRevenue));
$catNames  = json_encode(array_column($catDist, 'name'));
$catCounts = json_encode(array_column($catDist, 'cnt'));
$payLabels = json_encode(array_keys($paymentStats));
$payData   = json_encode(array_values($paymentStats));

require_once __DIR__ . '/../include/header.php';
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Analytics</h2>
      <div style="color:var(--muted);font-weight:900;margin-top:4px;font-size:13px">Last 12 months platform data</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn" href="/Store2/admin/overview.php">Overview</a>
      <a class="btn" href="/Store2/admin/dashboard.php">Dashboard</a>
    </div>
  </div>

  <!-- Revenue + Orders Combined -->
  <div class="card" style="margin-top:16px">
    <h3 style="font-weight:900;margin-bottom:14px"><i class="fa-solid fa-chart-line"></i> Monthly Revenue & Orders (12 Months)</h3>
    <div class="chart-container" style="height:260px">
      <canvas id="revenueChart"></canvas>
    </div>
  </div>

  <!-- Row 2 -->
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;margin-top:14px">
    <div class="card">
      <h3 style="font-weight:900;margin-bottom:14px"><i class="fa-solid fa-tag"></i> Products by Category</h3>
      <div class="chart-container" style="height:220px">
        <canvas id="catChart"></canvas>
      </div>
    </div>
    <div class="card">
      <h3 style="font-weight:900;margin-bottom:14px"><i class="fa-solid fa-credit-card"></i> Payment Status</h3>
      <div class="chart-container" style="height:220px">
        <canvas id="payChart"></canvas>
      </div>
    </div>
  </div>

  <!-- Top Products -->
  <?php if (!empty($topProducts)): ?>
  <div class="card" style="margin-top:14px">
    <h3 style="font-weight:900;margin-bottom:14px"><i class="fa-solid fa-trophy"></i> Top Products by Revenue</h3>
    <?php $maxRev = (float)($topProducts[0]['revenue'] ?? 1); ?>
    <div style="display:grid;gap:10px">
      <?php foreach ($topProducts as $p): ?>
        <?php $pct = $maxRev > 0 ? round((float)$p['revenue']/$maxRev*100) : 0; ?>
        <div style="display:flex;align-items:center;gap:12px">
          <div style="flex:1;min-width:0">
            <div style="font-weight:900;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= html((string)$p['name']) ?></div>
            <div style="margin-top:5px;height:7px;background:var(--line);border-radius:999px;overflow:hidden">
              <div style="height:100%;width:<?= $pct ?>%;background:var(--gold);border-radius:999px"></div>
            </div>
          </div>
          <div style="text-align:right;white-space:nowrap;font-size:13px">
            <div style="font-weight:900;color:var(--gold)">KES <?= html(number_format((float)$p['revenue'],0)) ?></div>
            <div style="color:var(--muted);font-weight:900"><?= html((string)$p['total_qty']) ?> units</div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

</section>

<script>
Chart.defaults.color = 'rgba(245,245,247,0.65)';
Chart.defaults.borderColor = 'rgba(245,245,247,0.1)';

// Revenue + Orders
var ctx1 = document.getElementById('revenueChart');
if (ctx1) new Chart(ctx1, {
  type: 'bar',
  data: {
    labels: <?= $monJson ?>,
    datasets: [
      { label: 'Revenue (KES)', data: <?= $revJson ?>, backgroundColor: 'rgba(255,153,0,0.4)', borderColor: '#FF9900', borderWidth:2, borderRadius:6, yAxisID:'y' },
      { label: 'Orders', data: <?= $ordJson ?>, type:'line', borderColor:'#10b981', backgroundColor:'rgba(16,185,129,0.1)', borderWidth:2, fill:true, tension:.4, pointRadius:3, yAxisID:'y1' }
    ]
  },
  options: {
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{ position:'top', labels:{ padding:14, font:{size:12} } } },
    scales: {
      y:  { grid:{color:'rgba(245,245,247,0.08)'}, ticks:{callback:function(v){return 'KES '+v.toLocaleString();}} },
      y1: { position:'right', grid:{display:false}, ticks:{precision:0} },
      x:  { grid:{display:false} }
    }
  }
});

// Category donut
var ctx2 = document.getElementById('catChart');
if (ctx2) new Chart(ctx2, {
  type: 'doughnut',
  data: {
    labels: <?= $catNames ?>,
    datasets:[{ data:<?= $catCounts ?>, backgroundColor:['#FF9900','#3b82f6','#10b981','#a855f7','#f59e0b','#ef4444','#06b6d4','#84cc16'], borderColor:'#0b0b0d', borderWidth:2 }]
  },
  options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom', labels:{padding:10,font:{size:11}} } }, cutout:'60%' }
});

// Payment status bar
var ctx3 = document.getElementById('payChart');
if (ctx3) new Chart(ctx3, {
  type: 'bar',
  data: {
    labels: <?= $payLabels ?>,
    datasets:[{ label:'Orders', data:<?= $payData ?>, backgroundColor:['rgba(16,185,129,0.5)','rgba(255,153,0,0.5)','rgba(239,68,68,0.5)'], borderColor:['#10b981','#FF9900','#ef4444'], borderWidth:2, borderRadius:8 }]
  },
  options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{display:false} }, scales:{ y:{ticks:{precision:0}, grid:{color:'rgba(245,245,247,0.08)'}}, x:{grid:{display:false}} } }
});
</script>

<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
