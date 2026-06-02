<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

if (!is_logged_in()) redirect(BASE_URL . '/auth/login.php');

$pdo      = get_pdo();
$order_id = (int)($_GET['order_id'] ?? 0);
$method   = (string)($_GET['method'] ?? 'mpesa');

$order  = null;
$amount = 0.0;

if ($order_id > 0) {
    try {
        $s = $pdo->prepare("SELECT o.id, o.total_amount, o.status, o.payment_status, o.created_at, s.name AS supplier_name FROM orders o JOIN users s ON s.id=o.supplier_id WHERE o.id=? LIMIT 1");
        $s->execute([$order_id]);
        $order  = $s->fetch();
        $amount = (float)($order['total_amount'] ?? 0);
    } catch (Throwable $e) {}
}

$methodLabels = [
    'mpesa'    => ['M-Pesa', '<i class="fa-solid fa-mobile"></i>'],
    'card'     => ['Card Payment', '<i class="fa-solid fa-credit-card"></i>'],
    'visa'     => ['Visa/Mastercard', '<i class="fa-solid fa-credit-card"></i>'],
    'bank'     => ['Bank Transfer', '<i class="fa-solid fa-building-columns"></i>'],
    'group_buy'=> ['Group Buy', '<i class="fa-solid fa-users"></i>'],
];
[$methodLabel, $methodIcon] = $methodLabels[$method] ?? ['Payment', '<i class="fa-solid fa-circle-check" style="color:#10b981"></i>'];

$page_title = 'Payment Successful';
require_once __DIR__ . '/../include/header.php';
?>
<section style="min-height:80vh;display:flex;align-items:center;justify-content:center;padding:20px">
  <div style="max-width:520px;width:100%;text-align:center">

    <!-- Success animation -->
    <div style="width:90px;height:90px;border-radius:50%;background:rgba(16,185,129,.15);border:3px solid #10b981;display:flex;align-items:center;justify-content:center;font-size:2.5rem;margin:0 auto 20px"><i class="fa-solid fa-circle-check" style="color:#10b981"></i></div>

    <h1 style="font-size:clamp(1.6rem,3vw,2.2rem);font-weight:900;color:#10b981">Payment Successful!</h1>
    <p style="color:var(--muted);font-weight:900;margin-top:8px;line-height:1.6">
      Your order has been confirmed and payment received via <?= html($methodLabel) ?>.
    </p>

    <!-- Order details card -->
    <div class="card" style="margin-top:24px;text-align:left">
      <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:14px">
        <div style="font-weight:900;font-size:1.05rem">Order Details</div>
        <span style="padding:4px 12px;border-radius:999px;font-size:12px;font-weight:900;background:rgba(16,185,129,.15);color:#4ade80;border:1px solid rgba(16,185,129,.3)">Confirmed</span>
      </div>

      <div style="display:grid;gap:10px">
        <div style="display:flex;justify-content:space-between;gap:10px">
          <span style="color:var(--muted);font-weight:900">Order ID</span>
          <span style="font-weight:900">#<?= html((string)$order_id) ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;gap:10px">
          <span style="color:var(--muted);font-weight:900">Amount Paid</span>
          <span style="font-weight:900;color:var(--gold)">KES <?= html(number_format($amount, 2)) ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;gap:10px">
          <span style="color:var(--muted);font-weight:900">Payment Method</span>
          <span style="font-weight:900"><?= html($methodIcon . ' ' . $methodLabel) ?></span>
        </div>
        <?php if (!empty($order['supplier_name'])): ?>
        <div style="display:flex;justify-content:space-between;gap:10px">
          <span style="color:var(--muted);font-weight:900">Supplier</span>
          <span style="font-weight:900"><?= html((string)$order['supplier_name']) ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty($order['created_at'])): ?>
        <div style="display:flex;justify-content:space-between;gap:10px">
          <span style="color:var(--muted);font-weight:900">Date</span>
          <span style="font-weight:900"><?= html(date('d M Y, H:i', strtotime((string)$order['created_at']))) ?></span>
        </div>
        <?php endif; ?>
      </div>

      <!-- Fee breakdown -->
      <?php if ($amount > 0): ?>
      <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--line)">
        <div style="font-size:12px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.08em;margin-bottom:8px">Payment Breakdown</div>
        <?php
          $subtotal     = round($amount / 1.17, 2);
          $delivery_fee = round($subtotal * 0.12, 2);
          $platform_fee = round($subtotal * 0.05, 2);
        ?>
        <div style="display:grid;gap:6px;font-size:13px">
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Products subtotal</span><span style="font-weight:900">KES <?= number_format($subtotal,2) ?></span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Delivery (12%)</span><span style="font-weight:900">KES <?= number_format($delivery_fee,2) ?></span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Platform (5%)</span><span style="font-weight:900">KES <?= number_format($platform_fee,2) ?></span></div>
          <div style="display:flex;justify-content:space-between;border-top:1px solid var(--line);padding-top:6px;margin-top:2px">
            <span style="font-weight:900">Total Paid</span>
            <span style="font-weight:900;color:var(--gold)">KES <?= number_format($amount,2) ?></span>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- What happens next -->
    <div class="card" style="margin-top:14px;text-align:left">
      <div style="font-weight:900;margin-bottom:12px">What happens next?</div>
      <div style="display:grid;gap:10px">
        <?php
        $steps = [
          ['<i class="fa-solid fa-hourglass-half"></i>', 'Supplier Reviews Order', 'Your supplier will approve and confirm the order shortly.'],
          ['<i class="fa-solid fa-box"></i>', 'Order is Prepared', 'Products are packed and prepared for delivery.'],
          ['<i class="fa-solid fa-truck"></i>', 'Shipped to You', 'You will receive delivery details and tracking information.'],
          ['<i class="fa-solid fa-circle-check" style="color:#10b981"></i>', 'Delivery Confirmed', 'Confirm receipt and rate your supplier experience.'],
        ];
        foreach ($steps as $i => [$icon, $title, $desc]):
        ?>
        <div style="display:flex;gap:12px;align-items:flex-start">
          <div style="width:34px;height:34px;border-radius:50%;background:var(--gold-dim);border:1px solid rgba(255,153,0,.4);display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0"><?= $icon ?></div>
          <div>
            <div style="font-weight:900;font-size:14px"><?= html($title) ?></div>
            <div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:2px"><?= html($desc) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div style="margin-top:20px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
      <a class="btn btn-primary" href="/Store2/retailer/orders.php" style="padding:13px 24px"><i class="fa-solid fa-box"></i> Track My Orders</a>
      <a class="btn" href="/Store2/products.php" style="padding:13px 24px">Continue Shopping</a>
    </div>

  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
