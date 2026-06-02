<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('retailer');

$pdo         = get_pdo();
$page_title  = 'My RFQs';
$retailer_id = current_user_id();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Close RFQ action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf   = (string)($_POST['csrf_token'] ?? '');
    $rfq_id = (int)($_POST['rfq_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    if (hash_equals((string)$_SESSION['csrf_token'], $csrf) && $rfq_id > 0) {
        if ($action === 'close') {
            try { $pdo->prepare("UPDATE rfq_requests SET status='closed' WHERE id=? AND retailer_id=? LIMIT 1")->execute([$rfq_id, $retailer_id]); } catch (Throwable $e) {}
        }
    }
    redirect(BASE_URL . '/rfq/my_rfqs.php');
}

$rfqs = [];
try {
    $s = $pdo->prepare("SELECT r.*, (SELECT COUNT(*) FROM rfq_responses WHERE rfq_id=r.id) AS response_count FROM rfq_requests r WHERE r.retailer_id=? ORDER BY r.created_at DESC");
    $s->execute([$retailer_id]);
    $rfqs = $s->fetchAll();
} catch (Throwable $e) {}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">My RFQs</h2>
      <div style="color:var(--muted);font-weight:900;margin-top:4px">Your requests for quotes from suppliers</div>
    </div>
    <a class="btn btn-primary" href="/Store2/rfq/create.php">+ New RFQ</a>
  </div>

  <?php if ($flash = get_flash()): ?><div class="alert alert-success" style="margin-top:14px"><?= html((string)$flash['message']) ?></div><?php endif; ?>

  <div style="margin-top:16px;display:grid;gap:12px">
    <?php if (empty($rfqs)): ?>
      <div class="card" style="text-align:center;padding:40px">
        <div style="font-size:2.5rem;margin-bottom:12px"><i class="fa-solid fa-clipboard"></i></div>
        <div style="font-weight:900;font-size:1.1rem">No RFQs yet</div>
        <div style="color:var(--muted);font-weight:900;margin-top:6px">Post a request and suppliers will send you quotes.</div>
        <a class="btn btn-primary" href="/Store2/rfq/create.php" style="margin-top:16px;display:inline-flex">+ Create RFQ</a>
      </div>
    <?php else: ?>
      <?php foreach ($rfqs as $rfq): ?>
        <?php $statusColors = ['open'=>'#10b981','closed'=>'#6b7280','fulfilled'=>'#3b82f6']; $sc = $statusColors[$rfq['status']] ?? '#888'; ?>
        <div class="card">
          <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
            <div style="flex:1;min-width:0">
              <div style="font-weight:900;font-size:1.05rem"><?= html((string)$rfq['title']) ?></div>
              <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:6px">
                <span style="padding:3px 10px;border-radius:999px;font-size:11px;font-weight:900;background:<?= $sc ?>22;color:<?= $sc ?>;border:1px solid <?= $sc ?>44"><?= ucfirst((string)$rfq['status']) ?></span>
                <?php if ($rfq['category']): ?><span style="font-size:13px;color:var(--muted);font-weight:900"><?= html((string)$rfq['category']) ?></span><?php endif; ?>
                <span style="font-size:13px;color:var(--muted);font-weight:900">Qty: <?= (int)$rfq['quantity_needed'] ?></span>
                <?php if ($rfq['budget_per_unit']): ?><span style="font-size:13px;color:var(--gold);font-weight:900">Budget: KES <?= number_format((float)$rfq['budget_per_unit'],0) ?>/unit</span><?php endif; ?>
              </div>
              <div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:8px;line-height:1.5"><?= html(mb_substr((string)$rfq['description'],0,120)) ?>...</div>
              <div style="margin-top:8px;font-size:12px;color:var(--muted);font-weight:900">Posted: <?= html(date('d M Y', strtotime((string)$rfq['created_at']))) ?><?= $rfq['deadline']?' · Deadline: '.html(date('d M Y',strtotime((string)$rfq['deadline']))):'' ?></div>
            </div>
            <div style="text-align:center;flex-shrink:0">
              <div style="font-size:1.8rem;font-weight:900;color:var(--gold)"><?= (int)$rfq['response_count'] ?></div>
              <div style="font-size:11px;color:var(--muted);font-weight:900">Quotes</div>
            </div>
          </div>
          <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
            <a class="btn btn-primary" href="/Store2/rfq/view.php?id=<?= (int)$rfq['id'] ?>" style="padding:9px 14px;font-size:13px">View Quotes (<?= (int)$rfq['response_count'] ?>)</a>
            <?php if ($rfq['status'] === 'open'): ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                <input type="hidden" name="rfq_id" value="<?= (int)$rfq['id'] ?>">
                <input type="hidden" name="action" value="close">
                <button class="btn" type="submit" style="padding:9px 14px;font-size:13px">Close RFQ</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
