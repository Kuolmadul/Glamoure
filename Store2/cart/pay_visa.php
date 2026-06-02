<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('retailer');

$pdo      = get_pdo();
$order_id = (int)($_GET['order_id'] ?? 0);
$amount   = (float)($_GET['amount'] ?? 0);

if ($order_id <= 0) { redirect(BASE_URL . '/cart/bulk.php'); }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$page_title = 'Card Payment';
$errors     = [];
$processing = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf       = (string)($_POST['csrf_token'] ?? '');
    $card_name  = trim((string)($_POST['card_name'] ?? ''));
    $card_no    = preg_replace('/\s+/', '', (string)($_POST['card_number'] ?? ''));
    $expiry     = trim((string)($_POST['expiry'] ?? ''));
    $cvv        = trim((string)($_POST['cvv'] ?? ''));

    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) { http_response_code(403); exit('Invalid request.'); }

    if ($card_name === '')                    $errors[] = 'Cardholder name is required.';
    if (!preg_match('/^\d{13,19}$/', $card_no))   $errors[] = 'Enter a valid card number.';
    if (!preg_match('/^\d{2}\/\d{2}$/', $expiry)) $errors[] = 'Enter expiry as MM/YY.';
    if (!preg_match('/^\d{3,4}$/', $cvv))          $errors[] = 'Enter a valid CVV.';

    if (empty($errors)) {
        // Simulate payment processing
        try {
            $pdo->prepare("UPDATE payments SET status='completed' WHERE order_id=? LIMIT 1")->execute([$order_id]);
            $pdo->prepare("UPDATE orders SET payment_status='paid', status='confirmed' WHERE id=? LIMIT 1")->execute([$order_id]);
            $pdo->prepare("DELETE FROM bulk_cart WHERE retailer_id=?")->execute([current_user_id()]);

            // Notify supplier
            $suppStmt = $pdo->prepare("SELECT DISTINCT supplier_id FROM orders WHERE id=?");
            $suppStmt->execute([$order_id]);
            foreach ($suppStmt->fetchAll() as $row) {
                try { $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")->execute([(int)$row['supplier_id'], 'Payment Received', 'Card payment confirmed for Order #' . $order_id]); } catch (Throwable $e) {}
            }
        } catch (Throwable $e) {}

        redirect('/Store2/cart/payment_success.php?order_id=' . $order_id . '&method=card');
    }
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:24px;max-width:500px">
  <a class="btn" href="/Store2/cart/payment.php?order_id=<?= $order_id ?>&amount=<?= $amount ?>" style="margin-bottom:16px;display:inline-flex">&larr; Back</a>
  <h2 style="font-size:clamp(1.3rem,2vw,1.8rem);font-weight:900">Card Payment</h2>
  <div style="color:var(--muted);font-weight:900;margin-top:4px">Order #<?= $order_id ?> — KES <?= number_format($amount,2) ?></div>

  <!-- Card visual -->
  <div style="margin-top:20px;background:linear-gradient(135deg,#1e3a7b,#0f1f45);border-radius:18px;padding:24px;color:#fff;position:relative;overflow:hidden">
    <div style="position:absolute;top:-20px;right:-20px;width:120px;height:120px;border-radius:50%;background:rgba(255,255,255,.06)"></div>
    <div style="position:absolute;bottom:-30px;right:30px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.04)"></div>
    <div style="font-size:13px;opacity:.7;font-weight:700;letter-spacing:.1em">GLAMOURSTORE B2B</div>
    <div style="font-size:1.3rem;font-weight:900;letter-spacing:.15em;margin-top:16px" id="cardDisplay">•••• •••• •••• ••••</div>
    <div style="display:flex;justify-content:space-between;margin-top:14px;font-size:13px;opacity:.8;font-weight:700">
      <span id="cardNameDisplay">CARDHOLDER NAME</span>
      <span id="cardExpiryDisplay">MM/YY</span>
    </div>
    <div style="margin-top:12px;display:flex;gap:6px;align-items:center">
      <div style="width:26px;height:26px;border-radius:50%;background:rgba(255,153,0,.8)"></div>
      <div style="width:26px;height:26px;border-radius:50%;background:rgba(255,153,0,.4);margin-left:-12px"></div>
      <span style="font-size:11px;font-weight:700;opacity:.7;margin-left:6px">VISA / MASTERCARD</span>
    </div>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin-top:16px"><?= html($errors[0]) ?></div>
  <?php endif; ?>

  <div class="card" style="margin-top:16px">
    <form method="POST" style="display:grid;gap:14px" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">

      <div>
        <label>Cardholder Name</label>
        <input type="text" name="card_name" placeholder="As on card" maxlength="60"
               oninput="document.getElementById('cardNameDisplay').textContent=this.value.toUpperCase()||'CARDHOLDER NAME'"
               value="<?= html((string)($_POST['card_name'] ?? '')) ?>">
      </div>

      <div>
        <label>Card Number</label>
        <input type="text" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19"
               oninput="this.value=this.value.replace(/\D/g,'').replace(/(.{4})/g,'$1 ').trim();var v=this.value.replace(/\s/g,'').padEnd(16,'•');document.getElementById('cardDisplay').textContent=v.replace(/(.{4})/g,'$1 ').trim()"
               value="<?= html((string)($_POST['card_number'] ?? '')) ?>">
      </div>

      <div class="form-row">
        <div>
          <label>Expiry Date</label>
          <input type="text" name="expiry" placeholder="MM/YY" maxlength="5"
                 oninput="this.value=this.value.replace(/\D/g,'').replace(/^(\d{2})(\d)/,'$1/$2');document.getElementById('cardExpiryDisplay').textContent=this.value||'MM/YY'"
                 value="<?= html((string)($_POST['expiry'] ?? '')) ?>">
        </div>
        <div>
          <label>CVV</label>
          <input type="password" name="cvv" placeholder="•••" maxlength="4"
                 value="<?= html((string)($_POST['cvv'] ?? '')) ?>">
        </div>
      </div>

      <div style="padding:12px;background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.3);border-radius:12px;font-size:13px;color:#4ade80;font-weight:900">
        <i class="fa-solid fa-lock"></i> Your payment is secured with 256-bit SSL encryption.
      </div>

      <button class="btn btn-primary" type="submit" style="padding:15px;justify-content:center;font-size:1rem">
        <i class="fa-solid fa-credit-card"></i> Pay KES <?= number_format($amount,2) ?>
      </button>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
