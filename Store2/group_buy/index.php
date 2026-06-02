<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
if (!is_logged_in()) redirect(BASE_URL . '/auth/login.php');

$pdo        = get_pdo();
$page_title = 'Group Buys';
$uid        = current_user_id();
$role       = current_role();

$group_buys = [];
try {
    $s = $pdo->query("SELECT gb.id, gb.title, gb.description, gb.target_quantity, gb.target_retailers, gb.discount_pct, gb.expires_at, gb.status, gb.created_at, u.name AS initiator_name, p.name AS product_name, p.price AS original_price, COUNT(gbm.id) AS member_count, COALESCE(SUM(gbm.quantity_committed),0) AS qty_committed FROM group_buys gb JOIN users u ON u.id=gb.initiator_id LEFT JOIN products p ON p.id=gb.product_id LEFT JOIN group_buy_members gbm ON gbm.group_buy_id=gb.id WHERE gb.status='open' GROUP BY gb.id ORDER BY gb.created_at DESC LIMIT 50");
    $group_buys = $s ? $s->fetchAll() : [];
} catch (Throwable $e) {}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900"><i class="fa-solid fa-users"></i> Group Buys</h2>
      <div style="color:var(--muted);font-weight:900;margin-top:4px">Join retailers to unlock bulk discounts</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <?php if ($role === 'retailer'): ?>
        <a class="btn btn-primary" href="/Store2/cart/bulk.php"><i class="fa-solid fa-cart-shopping"></i> Start Group Buy from Cart</a>
      <?php endif; ?>
    </div>
  </div>

  <div style="margin-top:16px;display:grid;gap:12px">
    <?php if (empty($group_buys)): ?>
      <div class="card" style="text-align:center;padding:40px">
        <div style="font-size:2.5rem;margin-bottom:12px"><i class="fa-solid fa-users"></i></div>
        <div style="font-weight:900;font-size:1.1rem">No active group buys</div>
        <div style="color:var(--muted);font-weight:900;margin-top:6px">Start one from your cart to invite other retailers.</div>
        <?php if ($role === 'retailer'): ?><a class="btn btn-primary" href="/Store2/cart/bulk.php" style="margin-top:16px;display:inline-flex">Browse Products</a><?php endif; ?>
      </div>
    <?php else: ?>
      <?php foreach ($group_buys as $gb):
        $pct = $gb['target_quantity'] > 0 ? min(100, round($gb['qty_committed'] / $gb['target_quantity'] * 100)) : 0;
        $discounted = (float)$gb['original_price'] * (1 - (float)$gb['discount_pct'] / 100);
        $isExpired  = $gb['expires_at'] && strtotime($gb['expires_at']) < time();
      ?>
        <div class="card" style="<?= $isExpired ? 'opacity:.6' : '' ?>">
          <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
            <div style="flex:1;min-width:0">
              <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                <span style="padding:3px 10px;border-radius:999px;font-size:12px;font-weight:900;background:rgba(255,153,0,.15);color:var(--gold);border:1px solid rgba(255,153,0,.4)"><?= html(number_format((float)$gb['discount_pct'],1)) ?>% OFF</span>
                <h3 style="font-weight:900;font-size:1rem"><?= html((string)$gb['title']) ?></h3>
              </div>
              <?php if (!empty($gb['description'])): ?>
                <div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:6px;line-height:1.5"><?= html(mb_substr((string)$gb['description'],0,120)) ?><?= mb_strlen((string)$gb['description'])>120?'...':'' ?></div>
              <?php endif; ?>
              <div style="margin-top:10px;display:flex;gap:16px;flex-wrap:wrap">
                <div style="font-size:13px;font-weight:900">Product: <span style="color:var(--gold)"><?= html((string)$gb['product_name']) ?></span></div>
                <div style="font-size:13px;font-weight:900">Original: <span style="text-decoration:line-through;color:var(--muted)">KES <?= html(number_format((float)$gb['original_price'],2)) ?></span> → <span style="color:#10b981">KES <?= html(number_format($discounted,2)) ?></span></div>
                <div style="font-size:13px;font-weight:900;color:var(--muted)">By: <?= html((string)$gb['initiator_name']) ?></div>
              </div>
            </div>
            <div style="text-align:right;flex-shrink:0">
              <div style="font-size:1.3rem;font-weight:900;color:var(--gold)"><?= html((string)$gb['member_count']) ?>/<?= html((string)$gb['target_retailers']) ?></div>
              <div style="font-size:12px;color:var(--muted);font-weight:900">retailers joined</div>
              <?php if ($gb['expires_at']): ?>
                <div style="font-size:12px;color:<?= $isExpired?'#ef4444':'var(--muted)' ?>;font-weight:900;margin-top:4px"><?= $isExpired ? 'Expired' : 'Ends: ' . html(date('d M Y', strtotime($gb['expires_at']))) ?></div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Progress bar -->
          <div style="margin-top:12px">
            <div style="display:flex;justify-content:space-between;margin-bottom:5px">
              <span style="font-size:12px;font-weight:900;color:var(--muted)"><?= html((string)$gb['qty_committed']) ?> / <?= html((string)$gb['target_quantity']) ?> units committed</span>
              <span style="font-size:12px;font-weight:900;color:var(--gold)"><?= $pct ?>%</span>
            </div>
            <div style="height:8px;background:var(--line);border-radius:999px;overflow:hidden">
              <div style="height:100%;width:<?= $pct ?>%;background:var(--gold);border-radius:999px;transition:width .5s"></div>
            </div>
          </div>

          <?php if (!$isExpired && $role === 'retailer'): ?>
          <div style="margin-top:12px">
            <a class="btn btn-primary" href="/Store2/group_buy/view.php?id=<?= html((string)$gb['id']) ?>" style="font-size:13px;padding:9px 16px">Join This Group Buy</a>
          </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
