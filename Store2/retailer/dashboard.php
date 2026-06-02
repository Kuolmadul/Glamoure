<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('retailer');

$pdo = get_pdo();
$page_title = 'Retailer Dashboard';
$retailer_id = current_user_id();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Schema-tolerant counts (tables may not exist immediately after first deployment)
$bulkCartCount = 0;
try {
  $chk = $pdo->prepare("SELECT 1 FROM information_schema.TABLES WHERE table_schema='glamourstore' AND table_name='bulk_cart' LIMIT 1");
  $chk->execute();
  $hasBulkCart = (bool)($chk->fetch()['1'] ?? $chk->fetchColumn());
  if ($hasBulkCart) {
    $bulkCountStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM bulk_cart WHERE retailer_id = ?');
    $bulkCountStmt->execute([$retailer_id]);
    $bulkCartCount = (int)($bulkCountStmt->fetch()['c'] ?? 0);
  }
} catch (Throwable $e) {
  $bulkCartCount = 0;
}

$wishlistCount = 0;
try {
  $chkN = $pdo->prepare("SELECT 1 FROM information_schema.TABLES WHERE table_schema='glamourstore' AND table_name='wishlist' LIMIT 1");
  $chkN->execute();
  $hasWishlist = (bool)($chkN->fetch()['1'] ?? $chkN->fetchColumn());
  if ($hasWishlist) {
    $wishlistCountStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM wishlist WHERE retailer_id = ?');
    $wishlistCountStmt->execute([$retailer_id]);
    $wishlistCount = (int)($wishlistCountStmt->fetch()['c'] ?? 0);
  }
} catch (Throwable $e) {
  $wishlistCount = 0;
}


$recentOrders = [];
try {
  $chkO = $pdo->prepare("SELECT 1 FROM information_schema.TABLES WHERE table_schema='glamourstore' AND table_name='orders' LIMIT 1");
  $chkO->execute();
  $hasOrders = (bool)($chkO->fetch()['1'] ?? $chkO->fetchColumn());

  if ($hasOrders) {
    $recentOrdersStmt = $pdo->prepare(
      "SELECT o.id, o.created_at, o.total_amount, o.status, o.payment_status,
              s.name AS supplier_name
       FROM orders o
       JOIN users s ON s.id = o.supplier_id
       WHERE o.retailer_id = ?
       ORDER BY o.created_at DESC
       LIMIT 10"
    );
    $recentOrdersStmt->execute([$retailer_id]);
    $recentOrders = $recentOrdersStmt->fetchAll();
  }
} catch (Throwable $e) {
  $recentOrders = [];
}


require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Retailer Dashboard</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Recent orders, bulk cart count, and wishlist count</div>
    </div>
  <div class="dash-nav">
      <a class="btn btn-primary" href="/Store2/products.php"><i class="fa-solid fa-tag"></i> Catalogue</a>
      <a class="btn" href="/Store2/suppliers.php"><i class="fa-solid fa-industry"></i> Suppliers</a>
      <a class="btn" href="/Store2/cart/bulk.php"><i class="fa-solid fa-cart-shopping"></i> Bulk Cart</a>
      <a class="btn" href="/Store2/retailer/orders.php"><i class="fa-solid fa-box"></i> My Orders</a>
      <a class="btn" href="/Store2/wishlist.php"><i class="fa-regular fa-heart"></i> Wishlist</a>
      <a class="btn" href="/Store2/savedorders.php"><i class="fa-solid fa-floppy-disk"></i> Saved Orders</a>
      <a class="btn" href="/Store2/retailer/profile.php"><i class="fa-solid fa-user"></i> My Profile</a>
      <a class="btn" href="/Store2/rfq/create.php"><i class="fa-solid fa-clipboard"></i> Request Quote</a>
      <a class="btn" href="/Store2/supplier_leaderboard.php"><i class="fa-solid fa-trophy"></i> Top Suppliers</a>
      <a class="btn" href="/Store2/submit_report.php"><i class="fa-solid fa-triangle-exclamation"></i> Report Issue</a>
      <a class="btn" href="/Store2/request_deletion.php" style="border-color:rgba(255,80,80,.5);color:rgba(255,80,80,.9)"><i class="fa-solid fa-trash"></i> Delete Account</a>
    </div>
  </div>

  <div class="card" style="margin-top:16px">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px">
      <div class="card" style="box-shadow:none;background:transparent">
        <div style="font-size:12px;color:var(--muted);font-weight:900;letter-spacing:.08em;text-transform:uppercase">Bulk Cart Items</div>
        <div style="font-size:2rem;font-weight:900;margin-top:8px"><?= html((string)$bulkCartCount) ?></div>
      </div>
      <div class="card" style="box-shadow:none;background:transparent">
        <div style="font-size:12px;color:var(--muted);font-weight:900;letter-spacing:.08em;text-transform:uppercase">Wishlist Items</div>
        <div style="font-size:2rem;font-weight:900;margin-top:8px"><?= html((string)$wishlistCount) ?></div>
      </div>
      <div class="card" style="box-shadow:none;background:transparent">
        <div style="font-size:12px;color:var(--muted);font-weight:900;letter-spacing:.08em;text-transform:uppercase">Recent Orders</div>
        <div style="font-size:2rem;font-weight:900;margin-top:8px"><?= html((string)count($recentOrders)) ?></div>
      </div>
    </div>
  </div>

  <div class="card" style="margin-top:14px">
    <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:10px">Recent Orders</h3>
    <div class="table-wrap"><table class="table">
      <thead>
        <tr>
          <th>Order #</th>
          <th>Supplier</th>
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
            <td><?= html((string)($o['supplier_name'] ?? '')) ?></td>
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

