<?php
require_once __DIR__ . '/include/helpers.php';
require_once __DIR__ . '/include/dbconnect.php';
require_role('retailer');

$pdo         = get_pdo();
$page_title  = 'Wishlist';
$retailer_id = current_user_id();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$items = [];
try {
    $s = $pdo->prepare(
        "SELECT w.product_id, w.added_at, p.name, p.price, p.stock_qty, p.min_order_qty, p.image_path, p.supplier_id, u.name AS supplier_name
         FROM wishlist w
         JOIN products p ON p.id=w.product_id
         JOIN users u ON u.id=p.supplier_id
         WHERE w.retailer_id=? AND p.status='active'
         ORDER BY w.added_at DESC"
    );
    $s->execute([$retailer_id]);
    $items = $s->fetchAll();
} catch (Throwable $e) {}

require_once __DIR__ . '/include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900"><i class="fa-regular fa-heart"></i> Wishlist</h2>
      <div style="color:var(--muted);font-weight:900;margin-top:4px"><?= html((string)count($items)) ?> saved items</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn" href="/Store2/products.php">Browse Products</a>
      <a class="btn" href="/Store2/retailer/dashboard.php">Dashboard</a>
    </div>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type']==='success'?'alert-success':'alert-error' ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <?php if (empty($items)): ?>
    <div class="card" style="margin-top:18px;text-align:center;padding:40px">
      <div style="font-size:2.5rem;margin-bottom:12px"><i class="fa-regular fa-heart"></i></div>
      <div style="font-weight:900;font-size:1.1rem">Your wishlist is empty</div>
      <div style="color:var(--muted);font-weight:900;margin-top:6px">Browse products and save the ones you like.</div>
      <a class="btn btn-primary" href="/Store2/products.php" style="margin-top:16px;display:inline-flex">Browse Products</a>
    </div>
  <?php else: ?>
    <div class="grid" style="margin-top:16px">
      <?php foreach ($items as $p):
        $imgPath = ltrim((string)($p['image_path'] ?? ''), '/');
        $imgUrl  = $imgPath !== '' ? '/Store2/' . $imgPath : '/Store2/assets/placeholder.png';
      ?>
        <div class="card" style="padding:14px">
          <img src="<?= html($imgUrl) ?>"
               alt="<?= html((string)$p['name']) ?>"
               style="width:100%;height:170px;object-fit:contain;background:#111;border-radius:12px;margin-bottom:10px"
               onerror="this.src='/Store2/assets/placeholder.png'">
          <div style="font-weight:900;font-size:1rem"><?= html((string)$p['name']) ?></div>
          <div style="color:var(--muted);font-weight:900;font-size:12px;margin-top:3px"><?= html((string)$p['supplier_name']) ?></div>
          <div style="font-weight:900;color:var(--gold);margin-top:6px">KES <?= html(number_format((float)$p['price'],2)) ?></div>
          <div style="font-size:12px;color:var(--muted);font-weight:900;margin-top:2px">Min: <?= html((string)$p['min_order_qty']) ?> · Stock: <?= html((string)$p['stock_qty']) ?></div>
          <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap">
            <a class="btn" href="/Store2/productdetail.php?id=<?= html((string)$p['product_id']) ?>" style="flex:1">View</a>
            <form method="POST" action="/Store2/cart/addtobulk.php" style="flex:1">
              <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
              <input type="hidden" name="product_id" value="<?= html((string)$p['product_id']) ?>">
              <input type="hidden" name="supplier_id" value="<?= html((string)$p['supplier_id']) ?>">
              <input type="hidden" name="quantity" value="<?= html((string)$p['min_order_qty']) ?>">
              <button class="btn btn-primary" type="submit" style="width:100%">Add to Cart</button>
            </form>
            <form method="POST" action="/Store2/wishlist_remove.php">
              <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
              <input type="hidden" name="product_id" value="<?= html((string)$p['product_id']) ?>">
              <button class="btn" type="submit" title="Remove" style="padding:10px 12px;border-color:rgba(255,80,80,.5);color:rgba(255,80,80,.9)"><i class="fa-solid fa-trash"></i></button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body>
</html>

