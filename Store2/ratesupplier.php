<?php
require_once __DIR__ . '/include/helpers.php';
require_once __DIR__ . '/include/dbconnect.php';
require_role('retailer');

$pdo         = get_pdo();
$page_title  = 'Rate Supplier';
$retailer_id = current_user_id();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$supplier_id = (int)($_GET['supplier_id'] ?? 0);
$order_id    = (int)($_GET['order_id'] ?? 0);

if ($supplier_id <= 0) {
    set_flash('error', 'Invalid supplier.');
    redirect(BASE_URL . '/retailer/orders.php');
}

// Verify there is a DELIVERED order between this retailer and supplier
$chk = $pdo->prepare("SELECT id FROM orders WHERE retailer_id=? AND supplier_id=? AND status='delivered' LIMIT 1");
$chk->execute([$retailer_id, $supplier_id]);
$deliveredOrder = $chk->fetch();

if (!$deliveredOrder) {
    set_flash('error', 'You can only rate a supplier after a delivered order.');
    redirect(BASE_URL . '/retailer/orders.php');
}

// Check if already rated for this order
$alreadyRated = false;
if ($order_id > 0) {
    try {
        $ar = $pdo->prepare("SELECT id FROM supplier_ratings WHERE supplier_id=? AND retailer_id=? AND order_id=? LIMIT 1");
        $ar->execute([$supplier_id, $retailer_id, $order_id]);
        $alreadyRated = (bool)$ar->fetch();
    } catch (Throwable $e) {}
}

// Load supplier info
$sup = $pdo->prepare("SELECT u.name, sp.company_name FROM users u LEFT JOIN supplier_profiles sp ON sp.user_id=u.id WHERE u.id=? AND u.role='supplier' LIMIT 1");
$sup->execute([$supplier_id]);
$supplier = $sup->fetch();

if (!$supplier) {
    set_flash('error', 'Supplier not found.');
    redirect(BASE_URL . '/retailer/orders.php');
}

$supplierName = !empty($supplier['company_name']) ? $supplier['company_name'] : $supplier['name'];

$error = ''; $success = '';

if (!$alreadyRated && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf        = (string)($_POST['csrf_token'] ?? '');
    $rating      = (int)($_POST['rating'] ?? 0);
    $review_text = trim((string)($_POST['review_text'] ?? ''));

    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) { http_response_code(403); exit('Invalid request.'); }

    if ($rating < 1 || $rating > 5) {
        $error = 'Please select a rating between 1 and 5.';
    } else {
        try {
            $pdo->prepare("INSERT INTO supplier_ratings (supplier_id, retailer_id, order_id, rating, review_text) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating), review_text=VALUES(review_text)")->execute([$supplier_id, $retailer_id, $order_id ?: null, $rating, $review_text]);

            // Notify supplier
            try {
                $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")->execute([$supplier_id, 'New Review', 'You received a ' . $rating . '-star review from a retailer.']);
            } catch (Throwable $e) {}

            $success = 'Thank you! Your review has been submitted.';
            $alreadyRated = true;
        } catch (Throwable $e) {
            $error = 'Could not submit review. Please try again.';
        }
    }
}

require_once __DIR__ . '/include/header.php';
?>
<section class="page" style="padding-top:18px;max-width:560px">
  <a class="btn" href="/Store2/retailer/orders.php" style="margin-bottom:16px;display:inline-flex">&larr; Back to Orders</a>

  <h2 style="font-size:clamp(1.3rem,2vw,1.8rem);font-weight:900">Rate Supplier</h2>
  <div style="color:var(--muted);font-weight:900;margin-top:6px"><?= html($supplierName) ?></div>

  <?php if ($alreadyRated && $success !== ''): ?>
    <div class="alert alert-success" style="margin-top:16px"><?= html($success) ?></div>
    <a class="btn btn-primary" href="/Store2/retailer/orders.php" style="margin-top:14px;display:inline-flex">Back to Orders</a>

  <?php elseif ($alreadyRated): ?>
    <div class="alert" style="margin-top:16px;border-color:rgba(255,153,0,.4);background:rgba(255,153,0,.08)">
      <i class="fa-solid fa-circle-check" style="color:#10b981"></i> You have already rated this supplier for this order.
    </div>
    <a class="btn" href="/Store2/retailer/orders.php" style="margin-top:14px;display:inline-flex">Back to Orders</a>

  <?php else: ?>
    <?php if ($error !== ''): ?>
      <div class="alert alert-error" style="margin-top:16px"><?= html($error) ?></div>
    <?php endif; ?>

    <div class="card" style="margin-top:16px">
      <form method="POST" style="display:grid;gap:16px">
        <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">

        <div>
          <label>Your Rating *</label>
          <div style="display:flex;gap:10px;margin-top:8px;flex-wrap:wrap">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:15px;text-transform:none;letter-spacing:0;color:var(--fg)">
                <input type="radio" name="rating" value="<?= $i ?>" required
                  <?= ((int)($_POST['rating'] ?? 0) === $i) ? 'checked' : '' ?>
                  style="width:auto;border-radius:50%;padding:0;width:18px;height:18px">
                <?= str_repeat('<i class="fa-solid fa-star" style="color:#f59e0b"></i>', $i) ?>
              </label>
            <?php endfor; ?>
          </div>
        </div>

        <div>
          <label>Review (optional)</label>
          <textarea name="review_text" rows="4" maxlength="1000"
            placeholder="Share your experience with this supplier..."><?= html((string)($_POST['review_text'] ?? '')) ?></textarea>
        </div>

        <button class="btn btn-primary" type="submit" style="padding:14px;justify-content:center">
          <i class="fa-solid fa-star" style="color:#f59e0b"></i> Submit Review
        </button>
      </form>
    </div>
  <?php endif; ?>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body>
</html>
