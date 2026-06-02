<?php
require_once __DIR__ . '/include/helpers.php';
require_once __DIR__ . '/include/dbconnect.php';

$pdo        = get_pdo();
$page_title = 'Suppliers';

$search = trim((string)($_GET['q'] ?? ''));

$suppliers = [];
try {
    $where  = "u.role='supplier' AND u.is_active = 1";
    $params = [];
    if ($search !== '') {
        $where .= " AND (u.name LIKE ? OR sp.company_name LIKE ? OR sp.description LIKE ?)";
        $like   = '%' . $search . '%';
        $params = [$like, $like, $like];
    }

    $s = $pdo->prepare(
        "SELECT u.id, u.name, u.created_at,
                sp.company_name, sp.description, sp.county AS sp_county,
                sp.min_order_value, sp.is_verified,
                COALESCE(AVG(sr.rating), 0) AS avg_rating,
                COUNT(DISTINCT sr.id)        AS review_count,
                COUNT(DISTINCT p.id)         AS product_count
         FROM users u
         LEFT JOIN supplier_profiles sp ON sp.user_id = u.id
         LEFT JOIN supplier_ratings  sr ON sr.supplier_id = u.id
         LEFT JOIN products          p  ON p.supplier_id  = u.id AND p.status = 'active'
         WHERE {$where}
         GROUP BY u.id, u.name, u.created_at,
                  sp.company_name, sp.description, sp.county,
                  sp.min_order_value, sp.is_verified
         ORDER BY avg_rating DESC, product_count DESC"
    );
    $s->execute($params);
    $suppliers = $s->fetchAll();
} catch (Throwable $e) {
    try {
        $s = $pdo->prepare(
            "SELECT u.id, u.name, u.created_at,
                    sp.company_name, sp.description, sp.county AS sp_county,
                    sp.min_order_value,
                    0 AS avg_rating, 0 AS review_count, 0 AS product_count
             FROM users u
             LEFT JOIN supplier_profiles sp ON sp.user_id = u.id
             WHERE u.role = 'supplier' AND u.is_active = 1
             ORDER BY u.name ASC"
        );
        $s->execute();
        $suppliers = $s->fetchAll();
    } catch (Throwable $e2) {}
}

require_once __DIR__ . '/include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Suppliers</h2>
      <div style="color:var(--muted);font-weight:900;margin-top:4px">
        <?= html((string)count($suppliers)) ?> verified suppliers
      </div>
    </div>
  </div>

  <form method="GET" style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">
    <div style="flex:1;min-width:200px">
      <input type="text" name="q" value="<?= html($search) ?>" placeholder="Search suppliers..." style="margin-top:0">
    </div>
    <button class="btn btn-primary" type="submit" style="min-width:90px">Search</button>
    <?php if ($search !== ''): ?>
      <a class="btn" href="/Store2/suppliers.php">Clear</a>
    <?php endif; ?>
  </form>

  <div class="grid" style="margin-top:16px">
    <?php if (empty($suppliers)): ?>
      <div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--muted);font-weight:900">
        No suppliers found.
      </div>
    <?php else: ?>
      <?php foreach ($suppliers as $s):
        $displayName = !empty($s['company_name']) ? $s['company_name'] : $s['name'];
        $county      = !empty($s['sp_county']) ? $s['sp_county'] : '';
        $avgRating   = (float)($s['avg_rating'] ?? 0);
      ?>
        <div class="card" style="padding:16px;display:flex;flex-direction:column;gap:10px">

          <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start">
            <div>
              <div style="font-weight:900;font-size:1.05rem"><?= html($displayName) ?></div>
              <?php if ($county): ?>
                <div style="color:var(--muted);font-weight:900;font-size:12px;margin-top:3px"><i class="fa-solid fa-location-dot"></i> <?= html($county) ?></div>
              <?php endif; ?>
            </div>
            <?php if (!empty($s['is_verified'])): ?>
              <span style="padding:3px 9px;border-radius:999px;font-size:11px;font-weight:900;background:rgba(16,185,129,.15);color:#4ade80;border:1px solid rgba(16,185,129,.4);white-space:nowrap">✓ Verified</span>
            <?php endif; ?>
          </div>

          <?php if (!empty($s['description'])): ?>
            <div style="color:var(--muted);font-weight:900;font-size:13px;line-height:1.5">
              <?= html(mb_substr((string)$s['description'], 0, 100)) ?><?= mb_strlen((string)$s['description']) > 100 ? '...' : '' ?>
            </div>
          <?php endif; ?>

          <div style="display:flex;gap:14px;flex-wrap:wrap">
            <?php if ($avgRating > 0): ?>
              <div style="font-size:13px;font-weight:900;color:var(--gold)"><i class="fa-solid fa-star" style="color:#f59e0b"></i> <?= html(number_format($avgRating, 1)) ?>/5 (<?= html((string)$s['review_count']) ?>)</div>
            <?php endif; ?>
            <?php if ((int)$s['product_count'] > 0): ?>
              <div style="font-size:13px;font-weight:900;color:var(--muted)"><?= html((string)$s['product_count']) ?> products</div>
            <?php endif; ?>
            <?php if (!empty($s['min_order_value']) && (float)$s['min_order_value'] > 0): ?>
              <div style="font-size:13px;font-weight:900;color:var(--muted)">Min <?= html(number_format((float)$s['min_order_value'], 0)) ?> units</div>
            <?php endif; ?>
          </div>

          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:auto">
            <a class="btn" href="/Store2/supplier/profile.php?supplier_id=<?= html((string)$s['id']) ?>" style="flex:1">View Profile</a>
            <a class="btn btn-primary" href="/Store2/products.php?supplier_id=<?= html((string)$s['id']) ?>" style="flex:1">Browse Products</a>
          </div>

        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body>
</html>