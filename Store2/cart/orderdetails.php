<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/authcheck.php';
require_once __DIR__ . '/../include/rolecheck.php';
require_once __DIR__ . '/../include/dbconnect.php';

$pdo = get_pdo();
$page_title = 'Order Details';

$order_id = (int)($_GET['id'] ?? 0);
if ($order_id <= 0) {
    redirect(BASE_URL . '/retailer/orders.php');
}

$role = current_role();
$user_id = current_user_id();

$stmt = $pdo->prepare(
    "SELECT o.id, o.retailer_id, o.supplier_id, o.total_amount, o.status, o.payment_status, o.created_at,
            r.name AS retailer_name, s.name AS supplier_name
       FROM orders o
       JOIN users r ON r.id = o.retailer_id
       JOIN users s ON s.id = o.supplier_id
      WHERE o.id = ? LIMIT 1"
);
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Order not found.');
    redirect(BASE_URL . '/retailer/orders.php');
}

if ($role !== 'admin') {
    $allowed = ($role === 'retailer' && (int)($order['retailer_id'] ?? 0) === $user_id)
        || ($role === 'supplier' && (int)($order['supplier_id'] ?? 0) === $user_id);
    if (!$allowed) {
        redirect(BASE_URL . '/index.php');
    }
}

$itemsStmt = $pdo->prepare(
    "SELECT oi.product_id, p.name AS product_name, oi.quantity, oi.unit_price, oi.total_price
       FROM order_items oi
       JOIN products p ON p.id = oi.product_id
      WHERE oi.order_id = ?
      ORDER BY oi.id ASC"
);
$itemsStmt->execute([$order_id]);
$orderItems = $itemsStmt->fetchAll();

$paymentStmt = $pdo->prepare('SELECT status, mpesa_code, phone_number, amount, created_at FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
$paymentStmt->execute([$order_id]);
$payment = $paymentStmt->fetch();

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Order #<?= html((string)$order_id) ?></h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Items, totals, and status</div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <?php if ($role === 'retailer'): ?>
        <a class="btn" href="<?= html(BASE_URL) ?>/retailer/orders.php">Back</a>
      <?php elseif ($role === 'supplier'): ?>
        <a class="btn" href="<?= html(BASE_URL) ?>/supplier/orders.php">Back</a>
      <?php else: ?>
        <a class="btn" href="<?= html(BASE_URL) ?>/admin/manageorders.php">Back</a>
      <?php endif; ?>
    </div>
  </div>

  <div style="display:grid;gap:14px;grid-template-columns:1fr 0.7fr;margin-top:16px;align-items:start">
    <div class="card">
      <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:10px">Items</h3>
      <div class="table-wrap"><table class="table">
        <thead>
          <tr>
            <th>Product</th>
            <th>Qty</th>
            <th>Unit</th>
            <th>Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($orderItems)): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--muted);font-weight:900">No items</td></tr>
          <?php else: ?>
            <?php foreach ($orderItems as $it): ?>
              <?php
                $qty = (int)($it['quantity'] ?? 0);
                $unit = (float)($it['unit_price'] ?? 0);
                $sub = (float)($it['subtotal'] ?? 0);
              ?>
              <tr>
                <td><?= html((string)($it['product_name'] ?? '')) ?></td>
                <td><?= html((string)$qty) ?></td>
                <td><?= html('KES ' . number_format($unit, 2)) ?></td>
                <td><?= html('KES ' . number_format($sub, 2)) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table></div>
    </div>

    <div class="card">
      <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:10px">Summary</h3>
      <div style="display:grid;gap:10px">
        <div style="border:1px solid var(--line);border-radius:16px;padding:12px;background:rgba(245,245,247,0.03)">
          <div style="font-size:12px;color:var(--muted);font-weight:900;letter-spacing:.08em;text-transform:uppercase">Total</div>
          <div style="font-size:1.35rem;font-weight:900;color:var(--gold);margin-top:6px">KES <?= html(number_format((float)($order['total_amount'] ?? 0),2)) ?></div>
        </div>

        <div style="border:1px solid var(--line);border-radius:16px;padding:12px;background:rgba(245,245,247,0.03)">
          <div style="font-size:12px;color:var(--muted);font-weight:900;letter-spacing:.08em;text-transform:uppercase">Order Status</div>
          <div style="font-size:1.2rem;font-weight:900;margin-top:6px">
            <?php
              $st = (string)($order['status'] ?? '');
              if ($st === 'delivered') echo '<span class="badge delivered">delivered</span>';
              elseif ($st === 'shipped') echo '<span class="badge shipped">shipped</span>';
              elseif ($st === 'confirmed') echo '<span class="badge confirmed">confirmed</span>';
              elseif ($st === 'cancelled') echo '<span class="badge cancelled">cancelled</span>';
              else echo '<span class="badge pending">pending</span>';
            ?>
          </div>
        </div>

        <div style="border:1px solid var(--line);border-radius:16px;padding:12px;background:rgba(245,245,247,0.03)">
          <div style="font-size:12px;color:var(--muted);font-weight:900;letter-spacing:.08em;text-transform:uppercase">Payment</div>
          <div style="font-size:1.15rem;font-weight:900;margin-top:6px"><?= html((string)($order['payment_status'] ?? '')) ?></div>
          <?php if (!empty($payment)): ?>
            <div style="margin-top:8px;color:var(--muted);font-weight:900;font-size:12px;line-height:1.6">
              M-Pesa: <?= html((string)($payment['status'] ?? '')) ?>
              <?php if (!empty($payment['mpesa_code'])): ?>
                • Code: <?= html((string)$payment['mpesa_code']) ?>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>

        <div style="color:var(--muted);font-weight:900;font-size:12px;line-height:1.6">
          Supplier: <?= html((string)($order['supplier_name'] ?? '')) ?>
          <br>
          Retailer: <?= html((string)($order['retailer_name'] ?? '')) ?>
          <br>
          Created: <?= html((string)($order['created_at'] ?? '')) ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>

