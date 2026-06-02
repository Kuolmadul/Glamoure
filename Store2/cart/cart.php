<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/authcheck.php';
require_once __DIR__ . '/../include/rolecheck.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('retailer');

$pdo = get_pdo();
$page_title = 'Cart';
$retailer_id = current_user_id();

$items = [];
$total = 0.0;

$stmt = $pdo->prepare(
  "SELECT bc.id AS bulk_cart_id,
          p.id AS product_id,
          p.name AS product_name,
          p.image_path,
          p.price,
          p.min_order_qty,
          bc.quantity
   FROM bulk_cart bc
   JOIN products p ON p.id = bc.product_id
   WHERE bc.retailer_id = ?
   ORDER BY bc.added_at DESC"
);
$stmt->execute([$retailer_id]);
$items = $stmt->fetchAll();

foreach ($items as $it) {
    $qty = (int)($it['quantity'] ?? 0);
    $price = (float)($it['price'] ?? 0);
    $total += $qty * $price;
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Bulk Cart (Session-less)</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Review items before checkout</div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <a class="btn" href="<?= html(BASE_URL) ?>/products.php">Catalogue</a>
      <a class="btn btn-primary" href="<?= html(BASE_URL) ?>/cart/checkoutbulk.php">Proceed to Checkout</a>
    </div>

  <div class="card" style="margin-top:16px">
    <?php if (empty($items)): ?>
      <div style="text-align:center;padding:34px 12px">
        <div style="font-size:44px;line-height:1;margin-bottom:8px"><i class="fa-solid fa-cart-shopping"></i></div>
        <div style="font-weight:900;font-size:1.2rem">Your cart is empty</div>
        <div style="margin-top:8px;color:var(--muted);font-weight:900">Add products from the catalogue or suppliers.</div>
        <div style="margin-top:16px">
          <a class="btn btn-primary" href="<?= html(BASE_URL) ?>/products.php">Discover products</a>
        </div>
    <?php else: ?>
      <div class="table-wrap"><table class="table">
        <thead>
          <tr>
            <th>Product</th>
            <th>Min Qty</th>
            <th>Price</th>
            <th>Qty</th>
            <th>Subtotal</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $row): ?>
          <?php
            $product_id = (int)($row['product_id'] ?? 0);
            $qty = (int)($row['quantity'] ?? 0);
            $price = (float)($row['price'] ?? 0);
            $subtotal = $qty * $price;
            $img = $row['image_path'] ? (BASE_URL . '/' . ltrim((string)$row['image_path'], '/')) : (BASE_URL . '/assets/placeholder.png');
          ?>
          <tr>
            <td>
              <div style="display:flex;gap:12px;align-items:center">
                <img src="<?= html($img) ?>" alt="<?= html((string)$row['product_name']) ?>" style="width:54px;height:54px;object-fit:contain;background:#111;border-radius:14px;border:1px solid var(--line)">
                <div style="font-weight:900">
                  <?= html((string)$row['product_name'] ?? '') ?>
                </div>
            </td>
            <td><?= html((string)($row['min_order_qty'] ?? '')) ?></td>
            <td><?= html('KES ' . number_format($price, 2)) ?></td>
            <td style="min-width:160px">
              <form method="POST" action="<?= html(BASE_URL) ?>/cart/updatebulk.php" style="display:flex;gap:10px;align-items:center">
                <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                <input type="hidden" name="product_id" value="<?= html((string)$product_id) ?>">
                <input type="number" name="quantity" min="1" value="<?= html((string)$qty) ?>" style="flex:1">
                <button class="btn" type="submit" style="padding:10px 14px">Update</button>
              </form>
            </td>
            <td><?= html('KES ' . number_format($subtotal, 2)) ?></td>
            <td style="min-width:120px">
              <form method="POST" action="<?= html(BASE_URL) ?>/cart/removefrombulk.php" onsubmit="return confirm('Remove this item?')">
                <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                <input type="hidden" name="product_id" value="<?= html((string)$product_id) ?>">
                <button class="btn" type="submit" style="padding:10px 14px;border-color:rgba(255,90,90,0.45);color:var(--error)">Remove</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>

      <div style="display:flex;justify-content:flex-end;gap:12px;flex-wrap:wrap;margin-top:14px;align-items:center">
        <div class="badge" style="border-radius:18px;padding:10px 14px">
          Total: <span style="color:var(--gold);font-weight:900;margin-left:8px"><?= html('KES ' . number_format($total, 2)) ?></span>
        </div>
        <a class="btn btn-primary" href="<?= html(BASE_URL) ?>/cart/checkoutbulk.php">Checkout</a>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>

