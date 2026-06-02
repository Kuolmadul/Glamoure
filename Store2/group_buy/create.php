<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('retailer');

$pdo         = get_pdo();
$retailer_id = current_user_id();
$page_title  = 'Create Group Buy';

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$order_id = (int)($_GET['order_id'] ?? 0);
$amount   = (float)($_GET['amount'] ?? 0);

// Get cart items to show what we're grouping
$cart_items = [];
try {
    $s = $pdo->prepare("SELECT bc.product_id, bc.quantity, p.name, p.price, p.min_order_qty, p.supplier_id, s.name AS supplier_name FROM bulk_cart bc JOIN products p ON p.id=bc.product_id JOIN users s ON s.id=p.supplier_id WHERE bc.retailer_id=?");
    $s->execute([$retailer_id]);
    $cart_items = $s->fetchAll();
} catch (Throwable $e) {}

$error = ''; $success_id = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf        = (string)($_POST['csrf_token'] ?? '');
    $title       = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $target_qty  = (int)($_POST['target_qty'] ?? 0);
    $target_ret  = (int)($_POST['target_retailers'] ?? 2);
    $discount    = (float)($_POST['discount_pct'] ?? 0);
    $expires_at  = trim((string)($_POST['expires_at'] ?? ''));

    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) { http_response_code(403); exit('Invalid request.'); }
    if ($title === '')       $error = 'Title is required.';
    elseif ($target_qty < 1) $error = 'Target quantity must be at least 1.';
    elseif ($target_ret < 2) $error = 'Need at least 2 retailers for a group buy.';
    elseif ($discount <= 0)  $error = 'Discount must be greater than 0%.';
    else {
        try {
            // Get supplier from cart
            $supplier_id = (int)($cart_items[0]['supplier_id'] ?? 0);
            $product_id  = (int)($cart_items[0]['product_id'] ?? 0);

            $pdo->prepare("INSERT INTO group_buys (product_id, supplier_id, initiator_id, title, description, target_quantity, target_retailers, discount_pct, expires_at, status) VALUES (?,?,?,?,?,?,?,?,?,?)")
                ->execute([$product_id, $supplier_id, $retailer_id, $title, $description, $target_qty, $target_ret, $discount, $expires_at ?: null, 'open']);

            $gbid = (int)$pdo->lastInsertId();

            // Add initiator as first member
            $pdo->prepare("INSERT INTO group_buy_members (group_buy_id, retailer_id, quantity_committed) VALUES (?,?,?)")
                ->execute([$gbid, $retailer_id, $target_qty]);

            // Notify all retailers about new group buy
            try {
                $retailers = $pdo->query("SELECT id FROM users WHERE role='retailer' AND is_active=1 LIMIT 50")->fetchAll();
                foreach ($retailers as $r) {
                    if ((int)$r['id'] === $retailer_id) continue;
                    $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")
                        ->execute([(int)$r['id'], 'New Group Buy Available', $title . ' — Join to get ' . $discount . '% off! Ends ' . ($expires_at ?: 'soon') . '.']);
                }
            } catch (Throwable $e) {}

            $success_id = $gbid;
        } catch (Throwable $e) {
            $error = 'Could not create group buy: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px;max-width:600px">
  <a class="btn" href="/Store2/group_buy/index.php" style="margin-bottom:16px;display:inline-flex">&larr; All Group Buys</a>
  <h2 style="font-size:clamp(1.3rem,2vw,1.8rem);font-weight:900"><i class="fa-solid fa-users"></i> Create Group Buy</h2>
  <div style="color:var(--muted);font-weight:900;margin-top:4px">Invite other retailers to pool orders for bigger discounts</div>

  <?php if ($success_id > 0): ?>
    <div class="card" style="margin-top:20px;text-align:center;padding:36px">
      <div style="font-size:3rem;margin-bottom:14px"><i class="fa-solid fa-champagne-glasses"></i></div>
      <h3 style="font-weight:900;font-size:1.2rem;margin-bottom:10px">Group Buy Created!</h3>
      <p style="color:var(--muted);font-weight:900;line-height:1.6">Other retailers have been notified. Once the target is reached, everyone will be charged the discounted price.</p>
      <div style="display:flex;gap:10px;justify-content:center;margin-top:20px;flex-wrap:wrap">
        <a class="btn btn-primary" href="/Store2/group_buy/view.php?id=<?= $success_id ?>">View Group Buy</a>
        <a class="btn" href="/Store2/group_buy/index.php">All Group Buys</a>
      </div>
    </div>

  <?php else: ?>
    <?php if ($error !== ''): ?>
      <div class="alert alert-error" style="margin-top:14px"><?= html($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($cart_items)): ?>
    <div class="card" style="margin-top:16px">
      <div style="font-size:12px;font-weight:900;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:10px">Items in this group buy</div>
      <?php foreach ($cart_items as $it): ?>
        <div style="display:flex;justify-content:space-between;padding:8px 0;border-top:1px solid var(--line)">
          <div style="font-weight:900"><?= html((string)$it['name']) ?></div>
          <div style="color:var(--muted);font-weight:900">×<?= html((string)$it['quantity']) ?> · KES <?= html(number_format((float)$it['price'],2)) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="card" style="margin-top:14px">
      <form method="POST" style="display:grid;gap:13px">
        <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">

        <div>
          <label>Group Buy Title *</label>
          <input type="text" name="title" required maxlength="200" placeholder="e.g. Summer Dresses Bulk Buy — 20% Off" value="<?= html((string)($_POST['title'] ?? '')) ?>">
        </div>

        <div>
          <label>Description</label>
          <textarea name="description" rows="3" placeholder="Tell retailers what makes this a great deal..."><?= html((string)($_POST['description'] ?? '')) ?></textarea>
        </div>

        <div class="form-row">
          <div>
            <label>Target Total Quantity *</label>
            <input type="number" name="target_qty" min="10" required value="<?= html((string)($_POST['target_qty'] ?? '50')) ?>">
          </div>
          <div>
            <label>Min Retailers Needed *</label>
            <input type="number" name="target_retailers" min="2" required value="<?= html((string)($_POST['target_retailers'] ?? '3')) ?>">
          </div>
        </div>

        <div class="form-row">
          <div>
            <label>Discount % *</label>
            <input type="number" name="discount_pct" min="1" max="50" step="0.5" required value="<?= html((string)($_POST['discount_pct'] ?? '10')) ?>" placeholder="e.g. 15">
          </div>
          <div>
            <label>Expires At (optional)</label>
            <input type="datetime-local" name="expires_at" value="<?= html((string)($_POST['expires_at'] ?? '')) ?>">
          </div>
        </div>

        <div style="padding:12px;background:rgba(255,153,0,.08);border:1px solid rgba(255,153,0,.3);border-radius:12px;font-size:13px;font-weight:900;color:var(--gold)">
          <i class="fa-solid fa-lightbulb"></i> Once the target is reached, all members are charged the discounted price and orders are placed automatically.
        </div>

        <button class="btn btn-primary" type="submit" style="padding:14px;justify-content:center">
          <i class="fa-solid fa-users"></i> Launch Group Buy
        </button>
      </form>
    </div>
  <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
