<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('retailer');

$pdo      = get_pdo();
$order_id = (int)($_GET['order_id'] ?? 0);
$amount   = (float)($_GET['amount'] ?? 0);

if ($order_id <= 0 || $amount <= 0) {
    set_flash('error', 'Invalid payment request.');
    redirect(BASE_URL . '/cart/bulk.php');
}

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$page_title = 'Choose Payment Method';

// Handle payment method selection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf   = (string)($_POST['csrf_token'] ?? '');
    $method = (string)($_POST['payment_method'] ?? '');
    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) { http_response_code(403); exit('Invalid request.'); }

    if ($method === 'mpesa') {
        redirect(BASE_URL . '/mpesa/stkpush.php?order_id=' . $order_id);
    } elseif ($method === 'visa') {
        redirect(BASE_URL . '/cart/pay_visa.php?order_id=' . $order_id . '&amount=' . $amount);
    } elseif ($method === 'bank') {
        redirect(BASE_URL . '/cart/pay_bank.php?order_id=' . $order_id . '&amount=' . $amount);
    } elseif ($method === 'group_buy') {
        redirect(BASE_URL . '/group_buy/create.php?order_id=' . $order_id . '&amount=' . $amount);
    }
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:24px;max-width:580px">
  <h2 style="font-size:clamp(1.3rem,2vw,1.8rem);font-weight:900">Choose Payment Method</h2>
  <div style="color:var(--muted);font-weight:900;margin-top:4px">Order #<?= (int)$order_id ?> — KES <?= number_format($amount,2) ?></div>

  <form method="POST" style="display:grid;gap:12px;margin-top:20px">
    <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">

    <!-- M-Pesa -->
    <label style="cursor:pointer;text-transform:none;letter-spacing:0;color:var(--fg)">
      <div class="card" style="display:flex;align-items:center;gap:16px;padding:18px;border-color:rgba(0,200,100,.3);transition:border-color .2s" onmouseover="this.style.borderColor='rgba(0,200,100,.6)'" onmouseout="this.style.borderColor='rgba(0,200,100,.3)'">
        <input type="radio" name="payment_method" value="mpesa" required style="width:20px;height:20px;border-radius:50%;flex-shrink:0;padding:0">
        <div style="font-size:2rem"><i class="fa-solid fa-mobile"></i></div>
        <div>
          <div style="font-weight:900;font-size:1rem">M-Pesa</div>
          <div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:2px">Pay via M-Pesa STK Push. Instant confirmation.</div>
        </div>
        <span style="margin-left:auto;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:900;background:rgba(0,200,100,.15);color:#4ade80;border:1px solid rgba(0,200,100,.4);white-space:nowrap">Recommended</span>
      </div>
    </label>

    <!-- Visa/Card -->
    <label style="cursor:pointer;text-transform:none;letter-spacing:0;color:var(--fg)">
      <div class="card" style="display:flex;align-items:center;gap:16px;padding:18px;border-color:rgba(59,130,246,.3);transition:border-color .2s" onmouseover="this.style.borderColor='rgba(59,130,246,.6)'" onmouseout="this.style.borderColor='rgba(59,130,246,.3)'">
        <input type="radio" name="payment_method" value="visa" style="width:20px;height:20px;border-radius:50%;flex-shrink:0;padding:0">
        <div style="font-size:2rem"><i class="fa-solid fa-credit-card"></i></div>
        <div>
          <div style="font-weight:900;font-size:1rem">Visa / Mastercard</div>
          <div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:2px">Pay with debit or credit card. Secure checkout.</div>
        </div>
      </div>
    </label>

    <!-- Bank Transfer -->
    <label style="cursor:pointer;text-transform:none;letter-spacing:0;color:var(--fg)">
      <div class="card" style="display:flex;align-items:center;gap:16px;padding:18px;border-color:rgba(168,85,247,.3);transition:border-color .2s" onmouseover="this.style.borderColor='rgba(168,85,247,.6)'" onmouseout="this.style.borderColor='rgba(168,85,247,.3)'">
        <input type="radio" name="payment_method" value="bank" style="width:20px;height:20px;border-radius:50%;flex-shrink:0;padding:0">
        <div style="font-size:2rem"><i class="fa-solid fa-building-columns"></i></div>
        <div>
          <div style="font-weight:900;font-size:1rem">Bank Transfer</div>
          <div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:2px">Transfer directly to our bank. Upload proof of payment.</div>
        </div>
      </div>
    </label>

    <!-- Group Buy -->
    <label style="cursor:pointer;text-transform:none;letter-spacing:0;color:var(--fg)">
      <div class="card" style="display:flex;align-items:center;gap:16px;padding:18px;border-color:rgba(255,153,0,.3);transition:border-color .2s" onmouseover="this.style.borderColor='rgba(255,153,0,.6)'" onmouseout="this.style.borderColor='rgba(255,153,0,.3)'">
        <input type="radio" name="payment_method" value="group_buy" style="width:20px;height:20px;border-radius:50%;flex-shrink:0;padding:0">
        <div style="font-size:2rem"><i class="fa-solid fa-users"></i></div>
        <div>
          <div style="font-weight:900;font-size:1rem">Group Buy</div>
          <div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:2px">Pool order with other retailers to unlock bulk discounts.</div>
        </div>
        <span style="margin-left:auto;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:900;background:rgba(255,153,0,.15);color:var(--gold);border:1px solid rgba(255,153,0,.4);white-space:nowrap">New</span>
      </div>
    </label>

    <button class="btn btn-primary" type="submit" style="padding:15px;justify-content:center;margin-top:6px">
      Continue to Payment →
    </button>
    <a class="btn" href="/Store2/cart/checkoutbulk.php" style="justify-content:center">← Back to Checkout</a>
  </form>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
