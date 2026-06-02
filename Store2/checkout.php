<?php
require_once __DIR__ . '/include/helpers.php';
require_once __DIR__ . '/include/authcheck.php';

if (current_role() !== 'retailer') {
    redirect(BASE_URL . '/index.php');
}

$pdo = get_pdo();
$page_title = 'Checkout';

// Basic cart read
$retailer_id = current_user_id();

$itemsStmt = $pdo->prepare(
    'SELECT bc.id, bc.product_id, bc.supplier_id, bc.quantity,
            p.name, p.image_path, p.price, p.min_order_qty, p.stock_qty
     FROM bulk_cart bc
     JOIN products p ON p.id = bc.product_id
     WHERE bc.retailer_id = ?'
);
$itemsStmt->execute([$retailer_id]);
$items = $itemsStmt->fetchAll();

if (!$items) {
    redirect(BASE_URL . '/cart/bulk.php');
}

$subtotal = 0.0;
foreach ($items as $it) {
    $subtotal += (float)$it['quantity'] * (float)$it['price'];
}

$total = $subtotal;

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($expected) || $csrf === '' || !hash_equals((string)$expected, (string)$csrf)) {
        http_response_code(403);
        exit;
    }

    $phone = trim((string)($_POST['phone'] ?? ''));
    $amount = (float)($_POST['amount'] ?? 0);

    if (!preg_match('/^\+?254\d{9,10}$/', $phone) && !preg_match('/^0\d{9,10}$/', $phone)) {
        $err = 'Enter a valid Kenyan phone number.';
    } elseif ($amount <= 0) {
        $err = 'Invalid amount.';
    } else {
        $amountKsh = $amount;

        // Create order first (confirmed after callback)
        // Use supplier_id from first cart row for orders schema.
        $supplier_id = (int)$items[0]['supplier_id'];

        $pdo->beginTransaction();
        try {
            $insOrder = $pdo->prepare('INSERT INTO orders (retailer_id, supplier_id, total_amount, status, payment_status, created_at) VALUES (?, ?, ?, "pending", "unpaid", NOW())');
            $insOrder->execute([$retailer_id, $supplier_id, $amountKsh]);
            $order_id = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)');
            foreach ($items as $it) {
                $qty = (int)$it['quantity'];
                $unit = (float)$it['price'];
                $subtotalLine = $qty * $unit;
                $insItem->execute([$order_id, (int)$it['product_id'], $qty, $unit, $subtotalLine]);
            }

            // Create payment initiation row
            $insPay = $pdo->prepare('INSERT INTO payments (order_id, mpesa_code, phone_number, amount, status, callback_data, created_at) VALUES (?, ?, ?, ?, "initiated", NULL, NOW())');
            $mpesa_code = bin2hex(random_bytes(8));
            $insPay->execute([$order_id, $mpesa_code, $phone, $amountKsh]);

            $pdo->commit();

            redirect(
                BASE_URL . '/mpesa/stkpush.php?order_id=' . rawurlencode((string)$order_id) .
                '&amount=' . rawurlencode((string)$amountKsh) .
                '&phone=' . rawurlencode($phone) .
                '&mpesa_code=' . rawurlencode($mpesa_code)
            );
        } catch (Throwable $e) {
            $pdo->rollBack();
            $err = 'Unable to prepare payment. Please try again.';
        }
    }
}

require_once __DIR__ . '/include/header.php';
?>
<section class="page" style="padding-top:22px">
  <div class="card">
    <h1 style="font-size:clamp(1.6rem,2.4vw,2.1rem);margin-bottom:10px">Checkout</h1>
    <p style="color:var(--muted);font-weight:900">Pay for your bulk cart using M-Pesa STK Push. Confirmation happens via callback.</p>

    <div style="margin-top:16px" class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Product</th>
            <th>Qty</th>
            <th>Unit</th>
            <th>Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <?php $line = (int)$it['quantity'] * (float)$it['price']; ?>
            <tr>
              <td><?= html((string)$it['name']) ?></td>
              <td><?= html((string)$it['quantity']) ?></td>
              <td>KES <?= html(number_format((float)$it['price'], 2)) ?></td>
              <td>KES <?= html(number_format((float)$line, 2)) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div style="display:flex;justify-content:flex-end;margin-top:14px">
      <div style="font-weight:900;color:var(--fg);min-width:240px">
        <div style="color:var(--muted);font-size:12px;letter-spacing:.08em;text-transform:uppercase">Total</div>
        <div style="font-size:1.7rem;color:var(--gold)">KES <?= html(number_format((float)$total, 2)) ?></div>
      </div>
    </div>

    <?php if ($err !== ''): ?>
      <div class="alert alert-error" style="margin-top:16px"><?= html($err) ?></div>
    <?php endif; ?>

    <form method="POST" style="margin-top:18px">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <div class="form-row">
        <div>
          <label>M-Pesa Phone Number</label>
          <input type="text" name="phone" required placeholder="2547XXXXXXXX" value="">
        </div>
        <div>
          <label>Amount (KES)</label>
          <input type="number" step="0.01" name="amount" required value="<?= (float)$total ?>" readonly>
        </div>
      </div>
      <div style="margin-top:14px;display:flex;gap:12px;flex-wrap:wrap">
        <a class="btn" href="<?= html(BASE_URL) ?>/cart/bulk.php">Back to Bulk Cart</a>
        <button class="btn btn-primary" type="submit" style="margin-left:auto">Pay with M-Pesa</button>
      </div>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body>
</html>

