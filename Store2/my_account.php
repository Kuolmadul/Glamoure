<?php
require_once 'include/helpers.php';
require_once 'config.php';
require_login();

$user_id = current_user_id();
$conn = get_db_connection();

// User profile
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Spend stats + order history (schema-tolerant: bulk_orders may not exist)
$spend = ['total_orders'=>0,'total_spent'=>0,'delivered'=>0,'pending'=>0];
$recent_orders = [];
$supplier_spend = [];

$hasBulkOrders = false;
$chk = $conn->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bulk_orders' LIMIT 1");
$chk->execute();
$chk->bind_result($dummy);
$hasBulkOrders = (bool)$chk->fetch();
$chk->close();

if ($hasBulkOrders) {
    $spend_q = $conn->prepare("
        SELECT COUNT(*) AS total_orders,
               COALESCE(SUM(total_amount),0) AS total_spent,
               SUM(CASE WHEN status='Delivered' THEN 1 ELSE 0 END) AS delivered,
               SUM(CASE WHEN status='Pending' THEN 1 ELSE 0 END) AS pending
        FROM bulk_orders WHERE user_id = ?
    ");
    $spend_q->bind_param("i", $user_id);
    $spend_q->execute();
    $spend = $spend_q->get_result()->fetch_assoc();
    $spend_q->close();

    // Recent orders
    $ord_q = $conn->prepare("
        SELECT bo.id, bo.total_amount, bo.status, bo.created_at, s.company_name
        FROM bulk_orders bo JOIN suppliers s ON bo.supplier_id = s.id
        WHERE bo.user_id = ? ORDER BY bo.created_at DESC LIMIT 6
    ");
    $ord_q->bind_param("i", $user_id);
    $ord_q->execute();
    $recent_orders = $ord_q->get_result()->fetch_all(MYSQLI_ASSOC);
    $ord_q->close();

    // Spend by supplier
    $by_sup = $conn->prepare("
        SELECT s.company_name, COUNT(bo.id) AS orders, COALESCE(SUM(bo.total_amount),0) AS spent
        FROM bulk_orders bo JOIN suppliers s ON bo.supplier_id = s.id
        WHERE bo.user_id = ? GROUP BY s.id ORDER BY spent DESC LIMIT 5
    ");
    $by_sup->bind_param("i", $user_id);
    $by_sup->execute();
    $supplier_spend = $by_sup->get_result()->fetch_all(MYSQLI_ASSOC);
    $by_sup->close();
}


// Notifications (schema-tolerant: notifications table may not exist)
$notifs = [];
$unread = 0;
$hasNotifications = false;
$chkN = $conn->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications' LIMIT 1");
$chkN->execute();
$chkN->bind_result($dn);
$hasNotifications = (bool)$chkN->fetch();
$chkN->close();

if ($hasNotifications) {
    $notif_q = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 6");
    $notif_q->bind_param("i", $user_id);
    $notif_q->execute();
    $notifs = $notif_q->get_result()->fetch_all(MYSQLI_ASSOC);
    $notif_q->close();

    // Unread count
    $unread = count(array_filter($notifs, fn($n) => empty($n['is_read'])));
}


$conn->close();

$status_colors = [
    'Pending'=>'#ffc107','Confirmed'=>'#17a2b8','Processing'=>'#6f42c1',
    'Shipped'=>'#fd7e14','Delivered'=>'#28a745','Cancelled'=>'#dc3545'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Account – B2B Store</title>
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:Arial,sans-serif;background:#f0f2f5;padding-bottom:90px}
    .header{background:linear-gradient(135deg,#131921,#1e3a5f);color:#fff;padding:20px 24px}
    .header-inner{max-width:1100px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
    .header h1{font-size:1.4em} .header h1 span{color:#FF9900}
    .header-right a{color:rgba(255,255,255,.8);text-decoration:none;font-size:13px;padding:6px 12px;border-radius:6px;background:rgba(255,255,255,.1);margin-left:8px}
    .wrap{max-width:1100px;margin:0 auto;padding:20px}

    /* Profile card */
    .profile-card{background:#fff;border-radius:14px;padding:24px;box-shadow:0 2px 10px rgba(0,0,0,.08);margin-bottom:20px;display:flex;gap:20px;align-items:center;flex-wrap:wrap}
    .avatar{width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#3C3489,#1D9E75);display:flex;align-items:center;justify-content:center;font-size:28px;color:#fff;flex-shrink:0}
    .profile-info h2{font-size:1.2em;color:#131921;margin-bottom:4px}
    .profile-info p{font-size:13px;color:#666;margin-bottom:2px}
    .role-badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:700;background:#cce5ff;color:#004085;margin-top:6px}

    /* Stats */
    .stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px;margin-bottom:20px}
    .stat{background:#fff;border-radius:12px;padding:18px;box-shadow:0 2px 8px rgba(0,0,0,.07);text-align:center}
    .stat .num{font-size:1.8em;font-weight:700;color:#3C3489}
    .stat .lbl{font-size:12px;color:#888;margin-top:4px}
    .stat.green .num{color:#1D9E75}
    .stat.orange .num{color:#FF9900}

    /* Panels */
    .grid-2{display:grid;grid-template-columns:1fr 1fr;gap:18px}
    .panel{background:#fff;border-radius:12px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.07)}
    .panel h3{font-size:14px;font-weight:700;color:#222;margin:0 0 16px;display:flex;justify-content:space-between;align-items:center}
    .panel h3 a{font-size:12px;color:#3C3489;font-weight:normal;text-decoration:none}
    .order-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #f5f5f5;flex-wrap:wrap;gap:6px}
    .order-row:last-child{border-bottom:none}
    .order-row .meta{font-size:12px;color:#888;margin-top:2px}
    .pill{display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;color:#fff}
    .spend-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #f5f5f5}
    .spend-row:last-child{border-bottom:none}
    .spend-bar-wrap{height:6px;background:#eee;border-radius:3px;margin-top:5px;width:100%}
    .spend-bar{height:6px;background:#3C3489;border-radius:3px}
    .notif-row{display:flex;gap:10px;padding:10px 0;border-bottom:1px solid #f5f5f5;align-items:flex-start}
    .notif-row:last-child{border-bottom:none}
    .ndot{width:8px;height:8px;border-radius:50%;background:#3C3489;margin-top:5px;flex-shrink:0}
    .ndot.read{background:#ccc}
    .notif-text{font-size:13px;color:#444;line-height:1.4}
    .notif-time{font-size:11px;color:#aaa;margin-top:2px}
    .empty{text-align:center;padding:28px;color:#aaa;font-size:14px}

    .bottom-nav{position:fixed;bottom:0;left:0;right:0;background:#131921;display:flex;justify-content:space-around;padding:10px 8px;z-index:100}
    .nav-btn{display:flex;flex-direction:column;align-items:center;gap:3px;color:#fff;background:rgba(255,255,255,.1);border:none;padding:7px 12px;border-radius:10px;font-size:10px;cursor:pointer;min-width:60px}
    .nav-btn .icon{font-size:18px}
    .nav-btn:hover,.nav-btn.active{background:rgba(255,153,0,.3)}

    @media(max-width:680px){.grid-2{grid-template-columns:1fr}}
  </style>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="header">
  <div class="header-inner">
    <h1><i class="fa-solid fa-user"></i> My <span>Account</span></h1>
    <div class="header-right">
      <a href="<?= BASE_URL ?>/index.php"><i class="fa-solid fa-house"></i> Shop</a>
      <a href="<?= BASE_URL ?>/saved_orders.php"><i class="fa-solid fa-box"></i> Orders</a>
      <a href="<?= BASE_URL ?>/auth/logout.php">Sign Out</a>
    </div>
  </div>
</div>

<div class="wrap">

  <!-- Profile -->
  <div class="profile-card">
    <div class="avatar"><i class="fa-solid fa-bag-shopping"></i></div>
    <div class="profile-info">
      <h2><?= htmlspecialchars($user['name']) ?></h2>
      <p><i class="fa-solid fa-envelope"></i> <?= htmlspecialchars($user['email']) ?></p>
      <p><i class="fa-solid fa-mobile"></i> <?= htmlspecialchars($user['phone'] ?? '—') ?></p>
      <p><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($user['location'] ?? '—') ?></p>
<?php if (!empty($user['business_name'] ?? null)): ?>
        <p><i class="fa-solid fa-store"></i> <?= htmlspecialchars($user['business_name'] ?? '') ?></p>
      <?php endif; ?>
      <span class="role-badge"><?= ucfirst($user['role']) ?></span>
    </div>
    <div style="margin-left:auto">
      <p style="font-size:12px;color:#aaa;text-align:right">Member since</p>
      <p style="font-size:13px;color:#555"><?= date('d M Y', strtotime($user['created_at'])) ?></p>
    </div>
  </div>

  <!-- Stats -->
  <div class="stats-row">
    <div class="stat"><div class="num"><?= number_format($spend['total_orders']) ?></div><div class="lbl">Total Orders</div></div>
    <div class="stat green"><div class="num">KES <?= number_format($spend['total_spent']) ?></div><div class="lbl">Total Spent</div></div>
    <div class="stat green"><div class="num"><?= $spend['delivered'] ?></div><div class="lbl">Delivered</div></div>
    <div class="stat orange"><div class="num"><?= $spend['pending'] ?></div><div class="lbl">Pending</div></div>
    <?php if ($unread > 0): ?>
    <div class="stat"><div class="num" style="color:#dc3545"><?= $unread ?></div><div class="lbl">Unread Alerts</div></div>
    <?php endif; ?>
  </div>

  <div class="grid-2">

    <!-- Recent Orders -->
    <div class="panel">
      <h3><i class="fa-solid fa-box"></i> Recent Orders <a href="saved_orders.php">View all →</a></h3>
      <?php if (empty($recent_orders)): ?>
        <div class="empty">No orders yet. <a href="suppliers.php">Browse suppliers →</a></div>
      <?php else: ?>
        <?php foreach ($recent_orders as $o): $col = $status_colors[$o['status']] ?? '#888'; ?>
        <div class="order-row">
          <div>
            <div style="font-size:13px;font-weight:600"><?= htmlspecialchars($o['company_name']) ?></div>
            <div class="meta">Order #<?= $o['id'] ?> · <?= date('d M Y', strtotime($o['created_at'])) ?></div>
          </div>
          <div style="text-align:right">
            <div style="font-weight:700;color:#1D9E75;font-size:14px">KES <?= number_format($o['total_amount']) ?></div>
            <span class="pill" style="background:<?= $col ?>"><?= $o['status'] ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Spend by Supplier -->
    <div class="panel">
      <h3><i class="fa-solid fa-money-bill"></i> Spend by Supplier</h3>
      <?php if (empty($supplier_spend)): ?>
        <div class="empty">No spending data yet</div>
      <?php else:
        $max = max(array_column($supplier_spend, 'spent')) ?: 1;
        foreach ($supplier_spend as $s):
          $pct = round(($s['spent'] / $max) * 100);
      ?>
        <div class="spend-row">
          <div style="flex:1">
            <div style="font-size:13px;font-weight:600"><?= htmlspecialchars($s['company_name']) ?></div>
            <div style="font-size:11px;color:#888"><?= $s['orders'] ?> order<?= $s['orders']!=1?'s':'' ?></div>
            <div class="spend-bar-wrap"><div class="spend-bar" style="width:<?= $pct ?>%"></div></div>
          </div>
          <div style="font-weight:700;color:#3C3489;font-size:14px;margin-left:14px">KES <?= number_format($s['spent']) ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <!-- Notifications -->
    <div class="panel">
      <h3><i class="fa-solid fa-bell"></i> Notifications <?php if($unread>0): ?><span style="background:#dc3545;color:#fff;font-size:11px;padding:1px 7px;border-radius:10px"><?= $unread ?> new</span><?php endif; ?></h3>
      <?php if (empty($notifs)): ?>
        <div class="empty">No notifications</div>
      <?php else: ?>
        <?php foreach ($notifs as $n): ?>
        <div class="notif-row">
          <div class="ndot <?= $n['is_read'] ? 'read' : '' ?>"></div>
          <div>
            <div class="notif-text"><?= htmlspecialchars($n['message']) ?></div>
            <div class="notif-time"><?= date('d M Y, H:i', strtotime($n['created_at'])) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Quick Links -->
    <div class="panel">
      <h3><i class="fa-solid fa-bolt"></i> Quick Actions</h3>
      <div style="display:grid;gap:10px;margin-top:4px">
        <a href="<?= BASE_URL ?>/suppliers.php" style="display:flex;align-items:center;gap:10px;padding:12px;background:#f8f9fa;border-radius:8px;text-decoration:none;color:#333;font-size:14px">
          <i class="fa-solid fa-industry"></i> <span>Browse Suppliers</span>
        </a>
        <a href="<?= BASE_URL ?>/index.php" style="display:flex;align-items:center;gap:10px;padding:12px;background:#f8f9fa;border-radius:8px;text-decoration:none;color:#333;font-size:14px">
          <i class="fa-solid fa-bag-shopping"></i> <span>Browse Products</span>
        </a>
        <a href="<?= BASE_URL ?>/saved_orders.php" style="display:flex;align-items:center;gap:10px;padding:12px;background:#f8f9fa;border-radius:8px;text-decoration:none;color:#333;font-size:14px">
          <i class="fa-solid fa-box"></i> <span>My Orders</span>
        </a>
        <a href="<?= BASE_URL ?>/cart/bulk.php" style="display:flex;align-items:center;gap:10px;padding:12px;background:#f8f9fa;border-radius:8px;text-decoration:none;color:#333;font-size:14px">
          <i class="fa-solid fa-cart-shopping"></i> <span>Bulk Cart</span>
        </a>
        <a href="<?= BASE_URL ?>/product_requests.php" style="display:flex;align-items:center;gap:10px;padding:12px;background:#f8f9fa;border-radius:8px;text-decoration:none;color:#333;font-size:14px">
          <i class="fa-solid fa-pen-to-square"></i> <span>Request a Product</span>
        </a>
      </div>
    </div>

  </div>
</div>

<nav class="bottom-nav">
  <button class="nav-btn" onclick="location.href='<?= BASE_URL ?>/index.php'"><span class="icon"><i class="fa-solid fa-house"></i></span>Home</button>
  <button class="nav-btn" onclick="location.href='<?= BASE_URL ?>/auth/login.php'"><span class="icon"><i class="fa-solid fa-chart-bar"></i></span>Dashboard</button>
  <button class="nav-btn" onclick="location.href='<?= BASE_URL ?>/cart/bulk.php'"><span class="icon"><i class="fa-solid fa-cart-shopping"></i></span>Cart</button>
  <button class="nav-btn" onclick="location.href='<?= BASE_URL ?>/saved_orders.php'"><span class="icon"><i class="fa-solid fa-box"></i></span>Orders</button>
  <button class="nav-btn active" onclick="location.href='<?= BASE_URL ?>/my_account.php'"><span class="icon"><i class="fa-solid fa-user"></i></span>Account</button>
</nav>

</body>
</html>
