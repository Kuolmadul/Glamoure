<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_once __DIR__ . '/../include/bulkcarthelpers.php';

require_role('retailer');

$pdo        = get_pdo();
$page_title = 'Checkout';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$retailer_id = current_user_id();
$items       = [];

try {
    $stmt = $pdo->prepare(
        "SELECT bc.product_id, bc.supplier_id, bc.quantity,
                p.name, p.price, p.min_order_qty, p.stock_qty, p.image_path,
                s.name AS supplier_name
           FROM bulk_cart bc
           JOIN products p ON p.id = bc.product_id
           JOIN users s ON s.id = bc.supplier_id
          WHERE bc.retailer_id = ?"
    );
    $stmt->execute([$retailer_id]);
    $items = $stmt->fetchAll();
} catch (Throwable $e) { $items = []; }

if (empty($items)) {
    set_flash('error', 'Your bulk cart is empty.');
    redirect(BASE_URL . '/cart/bulk.php');
}

$grouped  = [];
$subtotal = 0.0;
foreach ($items as $it) {
    $sid = (int)($it['supplier_id'] ?? 0);
    if ($sid <= 0) continue;
    if (!isset($grouped[$sid])) {
        $grouped[$sid] = ['supplier_id' => $sid, 'supplier_name' => (string)($it['supplier_name'] ?? ''), 'items' => [], 'sub_total' => 0.0];
    }
    $line = (int)$it['quantity'] * (float)$it['price'];
    $grouped[$sid]['items'][]     = $it;
    $grouped[$sid]['sub_total']  += $line;
    $subtotal += $line;
}

$delivery_fee = round($subtotal * 0.12, 2);
$platform_fee = round($subtotal * 0.05, 2);
$grand_total  = round($subtotal + $delivery_fee + $platform_fee, 2);

$errors = [];
$phone  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403); exit('Invalid request.');
    }

    $phone = trim((string)($_POST['phone'] ?? ''));
    if ($phone === '' || !preg_match('/^254\d{9}$|^0\d{9}$/', $phone)) {
        $errors[] = 'Enter a valid phone number (e.g. 0712345678).';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $createdOrders = [];

            foreach ($grouped as $sid => $bundle) {
                $supplier_id = (int)$sid;
                $sub_total   = (float)$bundle['sub_total'];
                $proportion  = $subtotal > 0 ? $sub_total / $subtotal : 1;
                $sup_total   = round($sub_total + ($delivery_fee * $proportion) + ($platform_fee * $proportion), 2);

                $insOrder = $pdo->prepare(
                    'INSERT INTO orders (retailer_id, supplier_id, total_amount, status, payment_status, created_at)
                     VALUES (?, ?, ?, "pending", "unpaid", NOW())'
                );
                $insOrder->execute([$retailer_id, $supplier_id, $sup_total]);
                $order_id = (int)$pdo->lastInsertId();

                $insItem = $pdo->prepare(
                    'INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)'
                );
                foreach ($bundle['items'] as $it) {
                    $qty  = (int)$it['quantity'];
                    $unit = (float)$it['price'];
                    $insItem->execute([$order_id, (int)$it['product_id'], $qty, $unit, $qty * $unit]);
                }

                $createdOrders[] = $order_id;

                // Reduce stock
                $updStock = $pdo->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ? AND supplier_id = ?');
                foreach ($bundle['items'] as $it) {
                    $updStock->execute([(int)$it['quantity'], (int)$it['product_id'], $supplier_id]);
                }

                // Notify supplier of new order
                try {
                    $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)')->execute([
                        $supplier_id,
                        'New Order Received',
                        'You have a new order #' . $order_id . ' awaiting your approval.'
                    ]);
                } catch (Throwable $e) {}
            }

            $firstOrderId = (int)($createdOrders[0] ?? 0);
            if ($firstOrderId <= 0) throw new RuntimeException('Could not create orders.');

            $normPhone = $phone;
            if (str_starts_with($normPhone, '0')) $normPhone = '254' . substr($normPhone, 1);

            $pdo->prepare(
                'INSERT INTO payments (order_id, mpesa_code, phone_number, amount, status, created_at) VALUES (?, ?, ?, ?, "initiated", NOW())'
            )->execute([$firstOrderId, 'GLAMOUR-' . $firstOrderId, $normPhone, $grand_total]);

            $pdo->commit();
            redirect(BASE_URL . '/cart/payment.php?order_id=' . $firstOrderId . '&amount=' . $grand_total);

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Checkout failed: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Checkout</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Review your order and pay</div>
    </div>
    <a class="btn" href="/Store2/cart/bulk.php">Back to Cart</a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin-top:16px"><?= html($errors[0]) ?></div>
  <?php endif; ?>

  <div class="card" style="margin-top:16px">
    <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:14px">Order Summary</h3>
    <div style="display:grid;gap:10px">
      <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Subtotal</span><span style="font-weight:900">KES <?= html(number_format($subtotal,2)) ?></span></div>
      <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Delivery fee (12%)</span><span style="font-weight:900">KES <?= html(number_format($delivery_fee,2)) ?></span></div>
      <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Platform fee (5%)</span><span style="font-weight:900">KES <?= html(number_format($platform_fee,2)) ?></span></div>
      <div style="border-top:1px solid var(--line);padding-top:10px;display:flex;justify-content:space-between">
        <span style="font-weight:900;font-size:1.1rem">Total</span>
        <span style="font-weight:900;font-size:1.4rem;color:var(--gold)">KES <?= html(number_format($grand_total,2)) ?></span>
      </div>
    </div>
  </div>

  <div class="card" style="margin-top:14px">
    <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:12px">Items</h3>
    <?php foreach ($grouped as $bundle): ?>
      <div style="border-top:1px solid var(--line);padding-top:12px;margin-top:12px">
        <div style="font-weight:900;color:var(--gold)"><?= html((string)$bundle['supplier_name']) ?></div>
        <div style="margin-top:8px;display:grid;gap:6px">
          <?php foreach ($bundle['items'] as $it): ?>
            <div style="display:flex;justify-content:space-between;gap:12px">
              <span style="font-weight:900"><?= html((string)$it['name']) ?></span>
              <span style="color:var(--muted);font-weight:900">×<?= html((string)$it['quantity']) ?></span>
              <span style="font-weight:900">KES <?= html(number_format((float)$it['price']*(int)$it['quantity'],2)) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card" style="margin-top:14px">
    <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:12px">Pay with M-Pesa</h3>
    <form method="POST" style="display:grid;gap:14px">
      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
      <input type="hidden" name="amount" value="<?= html((string)$grand_total) ?>">
      <div>
        <label>M-Pesa Phone Number</label>
        <input type="text" name="phone" value="<?= html($phone) ?>" placeholder="0712345678" required style="max-width:340px">
        <div style="margin-top:6px;font-size:12px;color:var(--muted);font-weight:900">Total payable: KES <?= html(number_format($grand_total,2)) ?> (includes delivery + platform fees)</div>
      </div>
      <button class="btn btn-primary" type="submit" style="padding:14px 28px;justify-content:center;max-width:340px">
        Pay KES <?= html(number_format($grand_total,2)) ?> via M-Pesa
      </button>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
