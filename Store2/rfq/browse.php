<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('supplier');

$pdo        = get_pdo();
$page_title = 'Browse RFQs';
$uid        = current_user_id();

$rfqs = [];
try {
    $s = $pdo->query(
        "SELECT r.*, u.name AS retailer_name,
                (SELECT COUNT(*) FROM rfq_responses WHERE rfq_id=r.id) AS response_count,
                (SELECT quoted_price FROM rfq_responses WHERE rfq_id=r.id AND supplier_id={$uid} LIMIT 1) AS my_quote
         FROM rfq_requests r
         JOIN users u ON u.id=r.retailer_id
         WHERE r.status='open'
         ORDER BY r.created_at DESC"
    );
    $rfqs = $s ? $s->fetchAll() : [];
} catch (Throwable $e) {}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900"><i class="fa-solid fa-clipboard"></i> Open RFQs</h2>
      <div style="color:var(--muted);font-weight:900;margin-top:4px">Submit quotes to win retailer orders</div>
    </div>
    <a class="btn" href="/Store2/supplier/dashboard.php">Dashboard</a>
  </div>

  <div style="margin-top:16px;display:grid;gap:12px">
    <?php if (empty($rfqs)): ?>
      <div class="card" style="text-align:center;padding:40px;color:var(--muted);font-weight:900">No open RFQs at the moment. Check back soon!</div>
    <?php else: ?>
      <?php foreach ($rfqs as $rfq): ?>
        <div class="card">
          <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
            <div style="flex:1;min-width:0">
              <div style="font-weight:900;font-size:1.05rem"><?= html((string)$rfq['title']) ?></div>
              <div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:3px">By <?= html((string)$rfq['retailer_name']) ?></div>
              <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:8px">
                <?php if ($rfq['category']): ?><span style="font-size:13px;font-weight:900;color:var(--muted)"><i class="fa-solid fa-box"></i> <?= html((string)$rfq['category']) ?></span><?php endif; ?>
                <span style="font-size:13px;font-weight:900;color:var(--muted)"><i class="fa-solid fa-list-ol"></i> Qty: <?= (int)$rfq['quantity_needed'] ?></span>
                <?php if ($rfq['budget_per_unit']): ?><span style="font-size:13px;font-weight:900;color:var(--gold)"><i class="fa-solid fa-money-bill"></i> Budget: KES <?= number_format((float)$rfq['budget_per_unit'],0) ?>/unit</span><?php endif; ?>
                <?php if ($rfq['deadline']): ?><span style="font-size:13px;font-weight:900;color:#ef4444"><i class="fa-solid fa-clock"></i> <?= html(date('d M Y',strtotime((string)$rfq['deadline']))) ?></span><?php endif; ?>
              </div>
              <div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:8px;line-height:1.5"><?= html(mb_substr((string)$rfq['description'],0,150)) ?>...</div>
            </div>
            <div style="text-align:center;flex-shrink:0">
              <?php if ($rfq['my_quote']): ?>
                <div style="padding:6px 12px;border-radius:999px;font-size:12px;font-weight:900;background:rgba(16,185,129,.15);color:#4ade80;border:1px solid rgba(16,185,129,.4);white-space:nowrap;margin-bottom:8px">✓ Quoted: KES <?= number_format((float)$rfq['my_quote'],0) ?></div>
              <?php endif; ?>
              <div style="font-size:1.5rem;font-weight:900;color:var(--gold)"><?= (int)$rfq['response_count'] ?></div>
              <div style="font-size:11px;color:var(--muted);font-weight:900">Quotes</div>
            </div>
          </div>
          <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
            <a class="btn btn-primary" href="/Store2/rfq/view.php?id=<?= (int)$rfq['id'] ?>" style="padding:9px 14px;font-size:13px">
              <?= $rfq['my_quote'] ? '<i class="fa-solid fa-pen-to-square"></i> Update Quote' : '<i class="fa-solid fa-comment"></i> Submit Quote' ?>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
