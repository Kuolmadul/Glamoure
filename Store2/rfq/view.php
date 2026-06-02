<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

if (!is_logged_in()) redirect(BASE_URL . '/auth/login.php');

$pdo  = get_pdo();
$uid  = current_user_id();
$role = current_role();
$id   = (int)($_GET['id'] ?? 0);

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Load RFQ
$rfq = null;
try {
    $s = $pdo->prepare("SELECT r.*, u.name AS retailer_name FROM rfq_requests r JOIN users u ON u.id=r.retailer_id WHERE r.id=? LIMIT 1");
    $s->execute([$id]);
    $rfq = $s->fetch();
} catch (Throwable $e) {}

if (!$rfq) { set_flash('error', 'RFQ not found.'); redirect(BASE_URL . '/rfq/my_rfqs.php'); }

// Access check
if ($role === 'retailer' && (int)$rfq['retailer_id'] !== $uid) {
    set_flash('error', 'Access denied.'); redirect(BASE_URL . '/rfq/my_rfqs.php');
}

// Supplier submitting a quote
if ($role === 'supplier' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quoted_price'])) {
    $csrf        = (string)($_POST['csrf_token'] ?? '');
    $price       = (float)($_POST['quoted_price'] ?? 0);
    $notes       = trim((string)($_POST['notes'] ?? ''));
    $delivery    = trim((string)($_POST['delivery_days'] ?? ''));

    if (hash_equals((string)$_SESSION['csrf_token'], $csrf) && $price > 0) {
        try {
            $pdo->prepare("INSERT INTO rfq_responses (rfq_id, supplier_id, quoted_price, notes, delivery_days) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE quoted_price=VALUES(quoted_price), notes=VALUES(notes), delivery_days=VALUES(delivery_days)")->execute([$id, $uid, $price, $notes, $delivery ?: null]);
            // Notify retailer
            try { $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")->execute([(int)$rfq['retailer_id'], 'New Quote Received', 'A supplier submitted a quote for your RFQ: ' . $rfq['title']]); } catch (Throwable $e) {}
            set_flash('success', 'Quote submitted successfully!');
        } catch (Throwable $e) {
            set_flash('error', 'Could not submit quote.');
        }
        redirect(BASE_URL . '/rfq/view.php?id=' . $id);
    }
}

// Load responses
$responses = [];
try {
    $rs = $pdo->prepare("SELECT rr.*, u.name AS supplier_name, sp.company_name FROM rfq_responses rr JOIN users u ON u.id=rr.supplier_id LEFT JOIN supplier_profiles sp ON sp.user_id=rr.supplier_id WHERE rr.rfq_id=? ORDER BY rr.quoted_price ASC");
    $rs->execute([$id]);
    $responses = $rs->fetchAll();
} catch (Throwable $e) {}

// Check if supplier already responded
$myResponse = null;
if ($role === 'supplier') {
    foreach ($responses as $r) {
        if ((int)$r['supplier_id'] === $uid) { $myResponse = $r; break; }
    }
}

$page_title = 'RFQ: ' . ($rfq['title'] ?? '');
require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-bottom:16px">
    <div>
      <h2 style="font-size:clamp(1.3rem,2vw,1.8rem);font-weight:900"><?= html((string)$rfq['title']) ?></h2>
      <div style="color:var(--muted);font-weight:900;margin-top:4px">By <?= html((string)$rfq['retailer_name']) ?> · <?= html(date('d M Y', strtotime((string)$rfq['created_at']))) ?></div>
    </div>
    <?php if ($role === 'retailer'): ?>
      <a class="btn" href="/Store2/rfq/my_rfqs.php">← My RFQs</a>
    <?php else: ?>
      <a class="btn" href="/Store2/supplier/dashboard.php">← Dashboard</a>
    <?php endif; ?>
  </div>

  <?php if ($flash = get_flash()): ?><div class="alert <?= $flash['type']==='success'?'alert-success':'alert-error' ?>" style="margin-bottom:14px"><?= html((string)$flash['message']) ?></div><?php endif; ?>

  <!-- RFQ Details -->
  <div class="card" style="margin-bottom:16px">
    <h3 style="font-weight:900;margin-bottom:12px"><i class="fa-solid fa-clipboard"></i> RFQ Details</h3>
    <div style="display:grid;gap:8px">
      <div style="color:var(--muted);font-weight:900;line-height:1.6"><?= html((string)$rfq['description']) ?></div>
      <div style="display:flex;gap:14px;flex-wrap:wrap;margin-top:6px">
        <?php if ($rfq['category']): ?><div style="font-weight:900;font-size:13px"><i class="fa-solid fa-box"></i> <?= html((string)$rfq['category']) ?></div><?php endif; ?>
        <div style="font-weight:900;font-size:13px"><i class="fa-solid fa-list-ol"></i> Qty needed: <?= (int)$rfq['quantity_needed'] ?></div>
        <?php if ($rfq['budget_per_unit']): ?><div style="font-weight:900;font-size:13px;color:var(--gold)"><i class="fa-solid fa-money-bill"></i> Budget: KES <?= number_format((float)$rfq['budget_per_unit'],2) ?>/unit</div><?php endif; ?>
        <?php if ($rfq['deadline']): ?><div style="font-weight:900;font-size:13px;color:#ef4444"><i class="fa-solid fa-clock"></i> Deadline: <?= html(date('d M Y', strtotime((string)$rfq['deadline']))) ?></div><?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Supplier: Submit quote -->
  <?php if ($role === 'supplier' && $rfq['status'] === 'open'): ?>
    <div class="card" style="margin-bottom:16px;border-color:rgba(255,153,0,.4)">
      <h3 style="font-weight:900;margin-bottom:12px"><i class="fa-solid fa-comment"></i> <?= $myResponse ? 'Update Your Quote' : 'Submit Your Quote' ?></h3>
      <form method="POST" style="display:grid;gap:12px">
        <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
        <div class="form-row">
          <div><label>Your Price per Unit (KES) *</label><input type="number" name="quoted_price" step="0.01" min="0.01" required value="<?= html((string)($myResponse['quoted_price']??'')) ?>"></div>
          <div><label>Delivery Days</label><input type="number" name="delivery_days" min="1" placeholder="e.g. 7" value="<?= html((string)($myResponse['delivery_days']??'')) ?>"></div>
        </div>
        <div><label>Additional Notes</label><textarea name="notes" rows="3" maxlength="500" placeholder="Minimum quantities, payment terms, etc."><?= html((string)($myResponse['notes']??'')) ?></textarea></div>
        <button class="btn btn-primary" type="submit" style="padding:13px;justify-content:center"><?= $myResponse ? '<i class="fa-solid fa-pen-to-square"></i> Update Quote' : '<i class="fa-solid fa-upload"></i> Submit Quote' ?></button>
      </form>
    </div>
  <?php endif; ?>

  <!-- Quotes list -->
  <div class="card">
    <h3 style="font-weight:900;margin-bottom:14px"><i class="fa-solid fa-comment"></i> Quotes Received (<?= count($responses) ?>)</h3>
    <?php if (empty($responses)): ?>
      <div style="text-align:center;padding:24px;color:var(--muted);font-weight:900">No quotes yet.</div>
    <?php else: ?>
      <div style="display:grid;gap:10px">
        <?php foreach ($responses as $i => $r):
          $sName = !empty($r['company_name']) ? $r['company_name'] : $r['supplier_name'];
          $isBest = $i === 0; // cheapest
        ?>
          <div style="padding:14px;border:1px solid <?= $isBest?'rgba(16,185,129,.4)':'var(--line)' ?>;border-radius:14px;background:<?= $isBest?'rgba(16,185,129,.04)':'transparent' ?>">
            <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
              <div>
                <div style="font-weight:900"><?= html($sName) ?> <?= $isBest?'<span style="padding:2px 8px;border-radius:999px;font-size:11px;background:rgba(16,185,129,.2);color:#4ade80;border:1px solid rgba(16,185,129,.4)">Best Price</span>':'' ?></div>
                <div style="margin-top:6px;font-size:1.2rem;font-weight:900;color:var(--gold)">KES <?= number_format((float)$r['quoted_price'],2) ?>/unit</div>
                <?php if ($r['delivery_days']): ?><div style="font-size:13px;color:var(--muted);font-weight:900;margin-top:3px"><i class="fa-solid fa-truck"></i> <?= (int)$r['delivery_days'] ?> days delivery</div><?php endif; ?>
                <?php if ($r['notes']): ?><div style="font-size:13px;color:var(--muted);font-weight:900;margin-top:6px"><?= html((string)$r['notes']) ?></div><?php endif; ?>
              </div>
              <?php if ($role === 'retailer'): ?>
                <a class="btn btn-primary" href="/Store2/supplier/profile.php?supplier_id=<?= (int)$r['supplier_id'] ?>" style="padding:9px 14px;font-size:13px;flex-shrink:0">View Supplier</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
