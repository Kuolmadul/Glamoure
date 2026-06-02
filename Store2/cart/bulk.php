<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_once __DIR__ . '/../include/bulkcarthelpers.php';

require_role('retailer');

$pdo        = get_pdo();
$page_title = 'Bulk Cart';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$retailer_id = current_user_id();
$cart_items  = [];
$bySupplier  = [];
$subtotal    = 0.0;

try {
    $cart_items = get_bulk_cart($pdo, $retailer_id);
} catch (Throwable $e) {
    $cart_items = [];
}

foreach ($cart_items as $it) {
    $sid = (int)($it['supplier_id'] ?? 0);
    if ($sid <= 0) continue;
    if (!isset($bySupplier[$sid])) {
        $bySupplier[$sid] = ['supplier_name' => (string)($it['supplier_name'] ?? ''), 'items' => []];
    }
    $bySupplier[$sid]['items'][] = $it;
    $subtotal += (int)($it['quantity'] ?? 0) * (float)($it['price'] ?? 0);
}

$delivery_fee = round($subtotal * 0.12, 2);
$platform_fee = round($subtotal * 0.05, 2);
$grand_total  = round($subtotal + $delivery_fee + $platform_fee, 2);

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Bulk Cart</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900;font-size:12px;text-transform:uppercase;letter-spacing:.08em">Review items then checkout</div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <a class="btn" href="/Store2/products.php">Browse Products</a>
      <?php if (!empty($bySupplier)): ?>
        <a class="btn btn-primary" href="/Store2/cart/checkoutbulk.php">Checkout</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (empty($bySupplier)): ?>
    <div class="card" style="margin-top:18px;text-align:center;padding:40px 20px">
      <div style="font-size:2.5rem"><i class="fa-solid fa-box"></i></div>
      <div style="margin-top:12px;font-weight:900;font-size:1.2rem">Your cart is empty</div>
      <div style="margin-top:8px;color:var(--muted);font-weight:900">Browse products and add items to get started.</div>
      <div style="margin-top:16px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
        <a class="btn btn-primary" href="/Store2/suppliers.php">Discover Suppliers</a>
        <a class="btn" href="/Store2/products.php">Browse Catalogue</a>
      </div>
    </div>
  <?php else: ?>
    <div style="margin-top:18px;display:grid;gap:14px">
      <?php foreach ($bySupplier as $sid => $bundle): ?>
        <div class="card">
          <div style="font-weight:900;font-size:12px;color:var(--gold);margin-bottom:12px;text-transform:uppercase;letter-spacing:.06em">
            Supplier: <?= html($bundle['supplier_name']) ?>
          </div>
          <div style="display:grid;gap:10px">
            <?php foreach ($bundle['items'] as $it): ?>
              <?php
                $pid      = (int)($it['product_id'] ?? 0);
                $qty      = (int)($it['quantity'] ?? 0);
                $price    = (float)($it['price'] ?? 0);
                $stock    = (int)($it['stock_qty'] ?? 0);
                $minQty   = (int)($it['min_order_qty'] ?? 1);
                $imgPath  = ltrim((string)($it['image_path'] ?? ''), '/');
                $imgUrl   = $imgPath !== '' ? '/Store2/' . $imgPath : '/Store2/assets/placeholder.png';
                $lineTotal = $qty * $price;
              ?>
              <div style="display:flex;gap:12px;align-items:center;border:1px solid var(--line);border-radius:16px;padding:12px">
                <img src="<?= html($imgUrl) ?>" alt="<?= html((string)($it['name'] ?? '')) ?>"
                     style="width:56px;height:56px;border-radius:12px;object-fit:contain;background:#111;flex-shrink:0"
                     onerror="this.src='/Store2/assets/placeholder.png'">
                <div style="flex:1;min-width:0">
                  <div style="font-weight:900"><?= html((string)($it['name'] ?? '')) ?></div>
                  <div style="margin-top:4px;color:var(--muted);font-weight:900;font-size:12px">KES <?= html(number_format($price,2)) ?> each • Stock: <?= html((string)$stock) ?></div>
                  <div style="margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                    <form method="POST" action="/Store2/cart/updatebulk.php">
                      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="product_id" value="<?= html((string)$pid) ?>">
                      <input type="hidden" name="quantity" value="<?= html((string)max($minQty, $qty-1)) ?>">
                      <button class="btn" type="submit" style="padding:6px 12px">−</button>
                    </form>
                    <span style="font-weight:900"><?= html((string)$qty) ?></span>
                    <form method="POST" action="/Store2/cart/updatebulk.php">
                      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="product_id" value="<?= html((string)$pid) ?>">
                      <input type="hidden" name="quantity" value="<?= html((string)min($stock, $qty+1)) ?>">
                      <button class="btn" type="submit" style="padding:6px 12px">+</button>
                    </form>
                    <form method="POST" action="/Store2/cart/removefrombulk.php">
                      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="product_id" value="<?= html((string)$pid) ?>">
                      <button class="btn" type="submit" style="padding:6px 12px;border-color:rgba(255,80,80,.6);color:rgba(255,80,80,.9)">Remove</button>
                    </form>
                  </div>
                </div>
                <div style="font-weight:900;color:var(--gold);white-space:nowrap">KES <?= html(number_format($lineTotal,2)) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card" style="margin-top:14px">
      <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:14px">Order Summary</h3>
      <div style="display:grid;gap:10px">
        <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Subtotal</span><span style="font-weight:900">KES <?= html(number_format($subtotal,2)) ?></span></div>
        <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Delivery fee (12%)</span><span style="font-weight:900">KES <?= html(number_format($delivery_fee,2)) ?></span></div>
        <div style="display:flex;justify-content:space-between"><span style="color:var(--muted);font-weight:900">Platform fee (5%)</span><span style="font-weight:900">KES <?= html(number_format($platform_fee,2)) ?></span></div>
        <div style="border-top:1px solid var(--line);padding-top:10px;display:flex;justify-content:space-between">
          <span style="font-weight:900;font-size:1.1rem">Total</span>
          <span style="font-weight:900;font-size:1.4rem;color:var(--gold)">KES <?= html(number_format($grand_total,2)) ?></span>
        </div>
      </div>
      <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;justify-content:space-between">
        <a class="btn" href="/Store2/cart/savebulkorder.php">Save for Later</a>
        <a class="btn btn-primary" href="/Store2/cart/checkoutbulk.php" style="padding:14px 28px">Proceed to Checkout — KES <?= html(number_format($grand_total,2)) ?></a>
      </div>
    </div>
  <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>

