<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('retailer');

$pdo      = get_pdo();
$order_id = (int)($_GET['order_id'] ?? 0);
$amount   = (float)($_GET['amount'] ?? 0);

if ($order_id <= 0) { redirect(BASE_URL . '/cart/bulk.php'); }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$page_title = 'Bank Transfer';
$success    = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf         = (string)($_POST['csrf_token'] ?? '');
    $sender_name  = trim((string)($_POST['sender_name'] ?? ''));
    $bank_name    = trim((string)($_POST['bank_name'] ?? ''));
    $ref_number   = trim((string)($_POST['ref_number'] ?? ''));

    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) { http_response_code(403); exit('Invalid.'); }

    if ($sender_name && $ref_number) {
        try {
            // Mark as pending bank verification
            $pdo->prepare("UPDATE orders SET payment_status='pending_bank', status='pending' WHERE id=? LIMIT 1")->execute([$order_id]);
            $pdo->prepare("UPDATE payments SET status='pending_verification', callback_data=? WHERE order_id=? LIMIT 1")->execute([json_encode(['method'=>'bank','sender'=>$sender_name,'bank'=>$bank_name,'ref'=>$ref_number]), $order_id]);

            // Notify admin to verify
            $admins = $pdo->query("SELECT id FROM users WHERE role='admin' LIMIT 3")->fetchAll();
            foreach ($admins as $admin) {
                try { $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")->execute([(int)$admin['id'], 'Bank Transfer Pending', 'Order #' . $order_id . ' — bank transfer from ' . $sender_name . ' ref: ' . $ref_number . '. Please verify and approve.']); } catch (Throwable $e) {}
            }
            $success = true;
        } catch (Throwable $e) {}
    }
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:24px;max-width:520px">
  <a class="btn" href="/Store2/cart/payment.php?order_id=<?= $order_id ?>&amount=<?= $amount ?>" style="margin-bottom:16px;display:inline-flex">&larr; Back</a>
  <h2 style="font-size:clamp(1.3rem,2vw,1.8rem);font-weight:900">Bank Transfer</h2>
  <div style="color:var(--muted);font-weight:900;margin-top:4px">Order #<?= $order_id ?> — KES <?= number_format($amount,2) ?></div>

  <?php if ($success): ?>
    <div class="card" style="margin-top:20px;text-align:center;padding:36px">
      <div style="font-size:3rem;margin-bottom:14px"><i class="fa-solid fa-building-columns"></i></div>
      <h3 style="font-weight:900;font-size:1.2rem;margin-bottom:10px">Transfer Submitted!</h3>
      <p style="color:var(--muted);font-weight:900;line-height:1.6">Your transfer details have been submitted. Admin will verify your payment within 1-2 business days and confirm your order.</p>
      <a class="btn btn-primary" href="/Store2/retailer/orders.php" style="margin-top:20px;display:inline-flex">View My Orders</a>
    </div>

  <?php else: ?>
    <!-- Bank details -->
    <div class="card" style="margin-top:20px;border-color:rgba(168,85,247,.4)">
      <h3 style="font-weight:900;margin-bottom:14px"><i class="fa-solid fa-clipboard"></i> Our Bank Details</h3>
      <div style="display:grid;gap:10px">
        <?php foreach ([
          ['Bank Name','Equity Bank Kenya'],
          ['Account Name','GlamourStore Ltd'],
          ['Account Number','0123456789012'],
          ['Branch','Nairobi CBD'],
          ['Swift Code','EQBLKENA'],
          ['Amount to Transfer','KES ' . number_format($amount,2)],
          ['Reference','ORDER-' . $order_id],
        ] as [$label,$val]): ?>
          <div style="display:flex;justify-content:space-between;gap:12px;padding:10px;border-radius:10px;background:rgba(168,85,247,.06);border:1px solid rgba(168,85,247,.15)">
            <span style="color:var(--muted);font-weight:900;font-size:13px"><?= html($label) ?></span>
            <span style="font-weight:900;font-size:13px;text-align:right"><?= html($val) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <div style="margin-top:14px;padding:10px 14px;background:rgba(255,153,0,.08);border:1px solid rgba(255,153,0,.3);border-radius:10px;font-size:13px;font-weight:900;color:var(--gold)">
        <i class="fa-solid fa-triangle-exclamation"></i> Use <strong>ORDER-<?= $order_id ?></strong> as your payment reference.
      </div>
    </div>

    <!-- Confirmation form -->
    <div class="card" style="margin-top:14px">
      <h3 style="font-weight:900;margin-bottom:14px"><i class="fa-solid fa-circle-check" style="color:#10b981"></i> Confirm Your Transfer</h3>
      <form method="POST" style="display:grid;gap:13px">
        <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
        <div>
          <label>Your Full Name (as on bank account)</label>
          <input type="text" name="sender_name" required placeholder="John Kamau" value="<?= html((string)($_POST['sender_name'] ?? '')) ?>">
        </div>
        <div>
          <label>Bank Name</label>
          <select name="bank_name" required>
            <option value="">-- Select your bank --</option>
            <?php foreach (['Equity Bank','KCB Bank','Co-operative Bank','Absa Bank','Standard Chartered','NCBA Bank','DTB Bank','Family Bank','I&M Bank','Stanbic Bank','Other'] as $b): ?>
              <option value="<?= html($b) ?>"><?= html($b) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Transaction / Reference Number</label>
          <input type="text" name="ref_number" required placeholder="e.g. FT2024XXXXXX" value="<?= html((string)($_POST['ref_number'] ?? '')) ?>">
        </div>
        <button class="btn btn-primary" type="submit" style="padding:14px;justify-content:center">
          <i class="fa-solid fa-building-columns"></i> Submit Transfer Confirmation
        </button>
      </form>
    </div>
  <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
