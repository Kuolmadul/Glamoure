<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
if (!is_logged_in()) redirect(BASE_URL . '/auth/login.php');

$pdo        = get_pdo();
$page_title = 'Group Buy';
$uid        = current_user_id();
$role       = current_role();
$gb_id      = (int)($_GET['id'] ?? 0);

if ($gb_id <= 0) redirect(BASE_URL . '/group_buy/index.php');
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$gb = null;
try {
    $s = $pdo->prepare("SELECT gb.*, u.name AS initiator_name, p.name AS product_name, p.price AS original_price, p.supplier_id, COUNT(gbm.id) AS member_count, COALESCE(SUM(gbm.quantity_committed),0) AS qty_committed FROM group_buys gb JOIN users u ON u.id=gb.initiator_id LEFT JOIN products p ON p.id=gb.product_id LEFT JOIN group_buy_members gbm ON gbm.group_buy_id=gb.id WHERE gb.id=? GROUP BY gb.id");
    $s->execute([$gb_id]);
    $gb = $s->fetch();
} catch (Throwable $e) {}

if (!$gb) { set_flash('error','Group buy not found.'); redirect(BASE_URL . '/group_buy/index.php'); }

// Check if already joined
$already_joined = false;
try {
    $aj = $pdo->prepare("SELECT id FROM group_buy_members WHERE group_buy_id=? AND retailer_id=? LIMIT 1");
    $aj->execute([$gb_id, $uid]);
    $already_joined = (bool)$aj->fetch();
} catch (Throwable $e) {}

$error = '';

if ($role === 'retailer' && !$already_joined && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    $qty  = (int)($_POST['quantity'] ?? 1);
    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) { http_response_code(403); exit('Invalid.'); }
    if ($qty < 1) $error = 'Quantity must be at least 1.';
    else {
        try {
            $pdo->prepare("INSERT INTO group_buy_members (group_buy_id, retailer_id, quantity_committed) VALUES (?,?,?)")->execute([$gb_id, $uid, $qty]);
            $already_joined = true;

            // Check if target reached
            $newQty = (int)$gb['qty_committed'] + $qty;
            $newMem = (int)$gb['member_count'] + 1;
            if ($newQty >= (int)$gb['target_quantity'] && $newMem >= (int)$gb['target_retailers']) {
                $pdo->prepare("UPDATE group_buys SET status='active' WHERE id=? LIMIT 1")->execute([$gb_id]);
                // Notify all members
                $members = $pdo->prepare("SELECT retailer_id FROM group_buy_members WHERE group_buy_id=?");
                $members->execute([$gb_id]);
                foreach ($members->fetchAll() as $m) {
                    try { $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")->execute([(int)$m['retailer_id'], 'Group Buy Target Reached!', '"' . $gb['title'] . '" has reached its target. Your discounted order will be processed.']); } catch (Throwable $e) {}
                }
            }
            set_flash('success', "You've joined the group buy!");
            redirect(BASE_URL . '/group_buy/view.php?id=' . $gb_id);
        } catch (Throwable $e) { $error = 'Could not join. ' . $e->getMessage(); }
    }
}

$pct = $gb['target_quantity'] > 0 ? min(100, round($gb['qty_committed'] / $gb['target_quantity'] * 100)) : 0;
$discounted = (float)$gb['original_price'] * (1 - (float)$gb['discount_pct'] / 100);

$members = [];
try {
    $m = $pdo->prepare("SELECT u.name, gbm.quantity_committed, gbm.created_at FROM group_buy_members gbm JOIN users u ON u.id=gbm.retailer_id WHERE gbm.group_buy_id=? ORDER BY gbm.created_at ASC");
    $m->execute([$gb_id]);
    $members = $m->fetchAll();
} catch (Throwable $e) {}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <a class="btn" href="/Store2/group_buy/index.php" style="margin-bottom:16px;display:inline-flex">&larr; All Group Buys</a>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type']==='success'?'alert-success':'alert-error' ?>" style="margin-bottom:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px">
    <div>
      <div class="card">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px">
          <span style="padding:4px 12px;border-radius:999px;font-size:13px;font-weight:900;background:rgba(255,153,0,.15);color:var(--gold);border:1px solid rgba(255,153,0,.4)"><?= html(number_format((float)$gb['discount_pct'],1)) ?>% OFF</span>
          <span style="padding:4px 12px;border-radius:999px;font-size:12px;font-weight:900;background:var(--card-bg);border:1px solid var(--line);color:var(--muted)"><?= html(ucfirst((string)$gb['status'])) ?></span>
        </div>
        <h2 style="font-weight:900;font-size:1.2rem"><?= html((string)$gb['title']) ?></h2>
        <?php if (!empty($gb['description'])): ?>
          <p style="color:var(--muted);font-weight:900;font-size:14px;margin-top:8px;line-height:1.6"><?= html((string)$gb['description']) ?></p>
        <?php endif; ?>

        <div style="margin-top:14px;display:grid;gap:8px">
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Product</span><span style="font-weight:900"><?= html((string)$gb['product_name']) ?></span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Original Price</span><span style="font-weight:900;text-decoration:line-through;color:var(--muted)">KES <?= html(number_format((float)$gb['original_price'],2)) ?></span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Group Price</span><span style="font-weight:900;color:#10b981;font-size:1.1rem">KES <?= html(number_format($discounted,2)) ?></span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Target Qty</span><span style="font-weight:900"><?= html((string)$gb['target_quantity']) ?> units</span></div>
          <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Min Retailers</span><span style="font-weight:900"><?= html((string)$gb['target_retailers']) ?></span></div>
          <?php if ($gb['expires_at']): ?>
            <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Expires</span><span style="font-weight:900"><?= html(date('d M Y H:i', strtotime($gb['expires_at']))) ?></span></div>
          <?php endif; ?>
        </div>

        <!-- Progress -->
        <div style="margin-top:16px">
          <div style="display:flex;justify-content:space-between;margin-bottom:6px">
            <span style="font-weight:900;font-size:13px"><?= html((string)$gb['qty_committed']) ?> / <?= html((string)$gb['target_quantity']) ?> units</span>
            <span style="font-weight:900;font-size:13px;color:var(--gold)"><?= $pct ?>%</span>
          </div>
          <div style="height:10px;background:var(--line);border-radius:999px;overflow:hidden">
            <div style="height:100%;width:<?= $pct ?>%;background:var(--gold);border-radius:999px"></div>
          </div>
          <div style="margin-top:6px;font-size:12px;color:var(--muted);font-weight:900"><?= html((string)$gb['member_count']) ?> / <?= html((string)$gb['target_retailers']) ?> retailers joined</div>
        </div>
      </div>

      <!-- Join form -->
      <?php if ($role === 'retailer' && !$already_joined && $gb['status'] === 'open'): ?>
      <div class="card" style="margin-top:14px">
        <h3 style="font-weight:900;margin-bottom:12px">Join this Group Buy</h3>
        <?php if ($error !== ''): ?><div class="alert alert-error" style="margin-bottom:12px"><?= html($error) ?></div><?php endif; ?>
        <form method="POST" style="display:grid;gap:12px">
          <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
          <div>
            <label>Your Quantity Commitment</label>
            <input type="number" name="quantity" min="1" required value="1">
          </div>
          <button class="btn btn-primary" type="submit" style="padding:13px;justify-content:center"><i class="fa-solid fa-users"></i> Join Group Buy</button>
        </form>
      </div>
      <?php elseif ($already_joined): ?>
      <div class="card" style="margin-top:14px;text-align:center;border-color:rgba(16,185,129,.4)">
        <div style="color:#4ade80;font-weight:900;font-size:1.1rem"><i class="fa-solid fa-circle-check" style="color:#10b981"></i> You've joined this group buy!</div>
        <div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:6px">You'll be notified when the target is reached.</div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Members list -->
    <div class="card" style="align-self:start">
      <h3 style="font-weight:900;margin-bottom:12px"><i class="fa-solid fa-users"></i> Members (<?= html((string)count($members)) ?>)</h3>
      <?php if (empty($members)): ?>
        <div style="color:var(--muted);font-weight:900;text-align:center;padding:20px">No members yet — be the first!</div>
      <?php else: ?>
        <div style="display:grid;gap:8px">
          <?php foreach ($members as $i => $m): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border-radius:10px;background:rgba(245,245,247,.03)">
              <div style="display:flex;align-items:center;gap:8px">
                <div style="width:30px;height:30px;border-radius:50%;background:var(--gold-dim);display:flex;align-items:center;justify-content:center;font-weight:900;font-size:13px;color:var(--gold)"><?= $i+1 ?></div>
                <span style="font-weight:900"><?= html((string)$m['name']) ?></span>
              </div>
              <span style="color:var(--muted);font-weight:900;font-size:13px"><?= html((string)$m['quantity_committed']) ?> units</span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
