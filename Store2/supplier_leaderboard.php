<?php
require_once __DIR__ . '/include/helpers.php';
require_once __DIR__ . '/include/dbconnect.php';

$pdo        = get_pdo();
$page_title = 'Supplier Leaderboard';

$suppliers = [];
try {
    $s = $pdo->query(
        "SELECT u.id, u.name, u.county, u.created_at,
                sp.company_name, sp.county AS sp_county, sp.description, sp.min_order_value, sp.is_verified, sp.tier,
                COALESCE(AVG(sr.rating),0) AS avg_rating,
                COUNT(DISTINCT sr.id) AS review_count,
                COUNT(DISTINCT p.id) AS product_count,
                COUNT(DISTINCT o.id) AS order_count,
                COALESCE(SUM(CASE WHEN o.payment_status='paid' THEN o.total_amount ELSE 0 END),0) AS revenue
         FROM users u
         LEFT JOIN supplier_profiles sp ON sp.user_id=u.id
         LEFT JOIN supplier_ratings sr ON sr.supplier_id=u.id
         LEFT JOIN products p ON p.supplier_id=u.id AND p.status='active'
         LEFT JOIN orders o ON o.supplier_id=u.id
         WHERE u.role='supplier' AND u.is_active=1
         GROUP BY u.id
         ORDER BY avg_rating DESC, order_count DESC, revenue DESC"
    );
    $suppliers = $s ? $s->fetchAll() : [];
} catch (Throwable $e) {
    try {
        $s = $pdo->query("SELECT u.id, u.name, sp.company_name, sp.is_verified, 0 AS avg_rating, 0 AS review_count, 0 AS product_count, 0 AS order_count, 0 AS revenue FROM users u LEFT JOIN supplier_profiles sp ON sp.user_id=u.id WHERE u.role='supplier' AND u.is_active=1 ORDER BY u.name ASC");
        $suppliers = $s ? $s->fetchAll() : [];
    } catch (Throwable $e2) {}
}

$tierConfig = [
    'platinum' => ['<i class="fa-solid fa-trophy"></i>', '#e5e4e2', 'Platinum'],
    'gold'     => ['<i class="fa-solid fa-medal" style="color:#FFD700"></i>', '#FFD700', 'Gold'],
    'silver'   => ['<i class="fa-solid fa-medal" style="color:#C0C0C0"></i>', '#C0C0C0', 'Silver'],
    'bronze'   => ['<i class="fa-solid fa-medal" style="color:#CD7F32"></i>', '#CD7F32', 'Bronze'],
];

require_once __DIR__ . '/include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900"><i class="fa-solid fa-trophy"></i> Supplier Leaderboard</h2>
      <div style="color:var(--muted);font-weight:900;margin-top:4px">Top-rated verified suppliers on GlamourStore</div>
    </div>
    <a class="btn" href="/Store2/suppliers.php">All Suppliers</a>
  </div>

  <!-- Top 3 podium -->
  <?php if (count($suppliers) >= 3): ?>
  <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-top:20px;align-items:flex-end">
    <?php
    $podium = [1 => $suppliers[1] ?? null, 0 => $suppliers[0] ?? null, 2 => $suppliers[2] ?? null];
    $podiumHeights = [0 => '140px', 1 => '110px', 2 => '90px'];
    $medals = [0 => '<i class="fa-solid fa-medal" style="color:#FFD700"></i>', 1 => '<i class="fa-solid fa-medal" style="color:#C0C0C0"></i>', 2 => '<i class="fa-solid fa-medal" style="color:#CD7F32"></i>'];
    foreach ($podium as $rank => $s):
      if (!$s) continue;
      $displayName = !empty($s['company_name']) ? $s['company_name'] : $s['name'];
    ?>
    <div style="text-align:center">
      <div style="font-size:1.8rem;margin-bottom:6px"><?= $medals[$rank] ?></div>
      <div style="font-weight:900;font-size:14px;margin-bottom:6px"><?= html(mb_substr($displayName,0,18)) ?></div>
      <div style="color:var(--gold);font-weight:900;font-size:13px;margin-bottom:8px"><i class="fa-solid fa-star" style="color:#f59e0b"></i> <?= number_format((float)$s['avg_rating'],1) ?></div>
      <div style="height:<?= $podiumHeights[$rank] ?>;background:<?= $rank===0?'rgba(255,215,0,.2);border:2px solid rgba(255,215,0,.5)':($rank===1?'rgba(192,192,192,.15);border:2px solid rgba(192,192,192,.4)':'rgba(205,127,50,.15);border:2px solid rgba(205,127,50,.4)') ?>;border-radius:14px 14px 0 0;display:flex;align-items:flex-end;justify-content:center;padding-bottom:10px">
        <span style="font-weight:900;font-size:13px;color:var(--muted)">#<?= $rank+1 ?></span>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Full leaderboard -->
  <div style="margin-top:20px;display:grid;gap:10px">
    <?php foreach ($suppliers as $i => $s):
      $displayName = !empty($s['company_name']) ? $s['company_name'] : $s['name'];
      $county      = !empty($s['sp_county']) ? $s['sp_county'] : ($s['county'] ?? '');
      $tier        = $s['tier'] ?? 'bronze';
      [$tierIcon, $tierColor, $tierLabel] = $tierConfig[$tier] ?? $tierConfig['bronze'];
      $rank = $i + 1;
      $medals = [1=>'<i class="fa-solid fa-medal" style="color:#FFD700"></i>',2=>'<i class="fa-solid fa-medal" style="color:#C0C0C0"></i>',3=>'<i class="fa-solid fa-medal" style="color:#CD7F32"></i>'];
    ?>
    <div class="card" style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
      <!-- Rank -->
      <div style="font-size:<?= $rank<=3?'1.8rem':'1.2rem' ?>;font-weight:900;min-width:40px;text-align:center">
        <?= $medals[$rank] ?? '#' . $rank ?>
      </div>

      <!-- Info -->
      <div style="flex:1;min-width:0">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <div style="font-weight:900;font-size:1rem"><?= html($displayName) ?></div>
          <?php if (!empty($s['is_verified'])): ?>
            <span style="padding:2px 8px;border-radius:999px;font-size:11px;font-weight:900;background:rgba(16,185,129,.15);color:#4ade80;border:1px solid rgba(16,185,129,.4)">✓ Verified</span>
          <?php endif; ?>
          <span style="padding:2px 8px;border-radius:999px;font-size:11px;font-weight:900;background:<?= html($tierColor) ?>22;color:<?= html($tierColor) ?>;border:1px solid <?= html($tierColor) ?>55"><?= $tierIcon . ' ' . $tierLabel ?></span>
        </div>
        <?php if ($county): ?>
          <div style="color:var(--muted);font-weight:900;font-size:12px;margin-top:3px"><i class="fa-solid fa-location-dot"></i> <?= html($county) ?></div>
        <?php endif; ?>
        <div style="display:flex;gap:14px;flex-wrap:wrap;margin-top:6px">
          <div style="font-weight:900;color:var(--gold);font-size:13px"><i class="fa-solid fa-star" style="color:#f59e0b"></i> <?= number_format((float)$s['avg_rating'],1) ?>/5 (<?= (int)$s['review_count'] ?> reviews)</div>
          <div style="font-weight:900;color:var(--muted);font-size:13px"><i class="fa-solid fa-box"></i> <?= (int)$s['product_count'] ?> products</div>
          <div style="font-weight:900;color:var(--muted);font-size:13px"><i class="fa-solid fa-cart-shopping"></i> <?= (int)$s['order_count'] ?> orders</div>
        </div>
      </div>

      <!-- Actions -->
      <div style="display:flex;gap:8px;flex-wrap:wrap;flex-shrink:0">
        <a class="btn" href="/Store2/supplier/profile.php?supplier_id=<?= (int)$s['id'] ?>" style="padding:8px 13px;font-size:13px">Profile</a>
        <a class="btn btn-primary" href="/Store2/products.php?supplier_id=<?= (int)$s['id'] ?>" style="padding:8px 13px;font-size:13px">Products</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body>
</html>
