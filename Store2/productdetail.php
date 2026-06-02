<?php
require_once __DIR__ . '/include/helpers.php';
$pdo = get_pdo();

$page_title = 'Product Details';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    require_once __DIR__ . '/include/header.php';
    echo '<div class="page"><div class="alert alert-error">Product not found.</div></div>';
    require_once __DIR__ . '/templates/bottom_bar.php';
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$stmt = $pdo->prepare(
    'SELECT p.id, p.supplier_id, p.category_id, p.name, p.description, p.price, p.min_order_qty, p.stock_qty, p.image_path, p.status,
            c.name AS category_name,
            u.name AS supplier_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.supplier_id
     WHERE p.id = ? AND p.status = "active"
     LIMIT 1'
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    require_once __DIR__ . '/include/header.php';
    echo '<div class="page"><div class="alert alert-error">Product not found or not available.</div></div>';
    require_once __DIR__ . '/templates/bottom_bar.php';
    exit;
}

// Ratings
$avgRating   = 0.0;
$ratingCount = 0;
try {
    $ratingStmt  = $pdo->prepare('SELECT COALESCE(AVG(rating),0) AS avg_rating, COUNT(*) AS cnt FROM supplier_ratings WHERE supplier_id = ?');
    $ratingStmt->execute([(int)$product['supplier_id']]);
    $ratingRow   = $ratingStmt->fetch();
    $avgRating   = (float)($ratingRow['avg_rating'] ?? 0);
    $ratingCount = (int)($ratingRow['cnt'] ?? 0);
} catch (Throwable $e) {}

// Handle Add to Bulk Cart
$addError = '';
if (is_logged_in() && current_role() === 'retailer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf     = (string)($_POST['csrf_token'] ?? '');
    $expected = (string)($_SESSION['csrf_token'] ?? '');
    if ($csrf === '' || !hash_equals($expected, $csrf)) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }

    $qty      = (int)($_POST['quantity'] ?? 0);
    $qty      = max($qty, (int)$product['min_order_qty']);
    $buy_now  = isset($_POST['buy_now']);

    if ($qty > (int)$product['stock_qty']) {
        $addError = 'Not enough stock.';
    } else {
        try {
            $ins = $pdo->prepare(
                'INSERT INTO bulk_cart (retailer_id, product_id, supplier_id, quantity)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)'
            );
            $ins->execute([current_user_id(), (int)$product['id'], (int)$product['supplier_id'], $qty]);

            if ($buy_now) {
                // Buy Now — go straight to checkout
                redirect(BASE_URL . '/cart/checkoutbulk.php');
            } else {
                set_flash('success', 'Added to bulk cart!');
                redirect(BASE_URL . '/cart/bulk.php');
            }
        } catch (Throwable $e) {
            $addError = 'Could not add to cart. Please try again.';
        }
    }
}

$image_path = trim((string)($product['image_path'] ?? ''));
$image_url  = $image_path !== ''
    ? '/Store2/' . ltrim($image_path, '/')
    : '/Store2/assets/placeholder.png';

$page_title = html((string)$product['name']) . ' — GlamourStore';
require_once __DIR__ . '/include/header.php';
?>
<section class="page" style="padding-top:18px">
  <a class="btn" href="/Store2/products.php" style="margin-bottom:16px;display:inline-flex">&larr; Back to Catalogue</a>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-top:16px" class="product-detail-grid">
    <div>
      <img
        src="<?= htmlspecialchars($image_url, ENT_QUOTES) ?>"
        alt="<?= html((string)$product['name']) ?>"
style="width:100%;border-radius:18px;border:1px solid var(--line);object-fit:contain;max-height:420px;background:#111"        onerror="this.src='/Store2/assets/placeholder.png'"
      >
    </div>

    <div>
      <div style="color:var(--muted);font-weight:900;font-size:12px;letter-spacing:.08em;text-transform:uppercase"><?= html((string)$product['category_name']) ?></div>
      <h1 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900;margin-top:8px"><?= html((string)$product['name']) ?></h1>
      <div style="margin-top:8px;color:var(--muted);font-weight:900">Supplier: <?= html((string)$product['supplier_name']) ?></div>

      <?php if ($ratingCount > 0): ?>
        <div style="margin-top:8px;font-weight:900;font-size:13px">
          <i class="fa-solid fa-star" style="color:#f59e0b"></i> <?= html(number_format($avgRating, 1)) ?>/5 (<?= html((string)$ratingCount) ?> reviews)
        </div>
      <?php endif; ?>

      <div style="margin-top:16px;font-size:2rem;font-weight:900;color:var(--gold)">KES <?= html(number_format((float)$product['price'], 2)) ?></div>
      <div style="margin-top:8px;color:var(--muted);font-weight:900">Minimum order: <?= html((string)$product['min_order_qty']) ?> units</div>
      <div style="margin-top:4px;color:var(--muted);font-weight:900">In stock: <?= html((string)$product['stock_qty']) ?> units</div>

      <?php if (!empty($product['description'])): ?>
        <div style="margin-top:16px;line-height:1.6;color:var(--muted)"><?= html((string)$product['description']) ?></div>
      <?php endif; ?>

      <?php if ($addError): ?>
        <div class="alert alert-error" style="margin-top:12px"><?= html($addError) ?></div>
      <?php endif; ?>

      <?php if (is_logged_in() && current_role() === 'retailer'): ?>
        <div style="margin-top:20px;display:flex;flex-direction:column;gap:12px">

          <!-- Quantity input -->
          <div>
            <label>Quantity (min <?= html((string)$product['min_order_qty']) ?>)</label>
            <input type="number" id="qty-input"
                   min="<?= html((string)$product['min_order_qty']) ?>"
                   max="<?= html((string)$product['stock_qty']) ?>"
                   value="<?= html((string)$product['min_order_qty']) ?>"
                   style="margin-top:6px">
          </div>

          <!-- Buttons row -->
          <div style="display:flex;gap:10px;flex-wrap:wrap">

            <!-- Buy Now -->
            <form method="POST" style="flex:1;min-width:120px" id="buy-now-form">
              <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
              <input type="hidden" name="buy_now" value="1">
              <input type="hidden" name="quantity" id="buy-now-qty" value="<?= html((string)$product['min_order_qty']) ?>">
              <button class="btn btn-primary" type="submit" style="width:100%;padding:12px 20px;justify-content:center">
                <i class="fa-solid fa-bolt"></i> Buy Now
              </button>
            </form>

            <!-- Add to Cart -->
            <form method="POST" style="flex:1;min-width:120px" id="add-cart-form">
              <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
              <input type="hidden" name="quantity" id="add-cart-qty" value="<?= html((string)$product['min_order_qty']) ?>">
              <button class="btn" type="submit" style="width:100%;padding:12px 20px;justify-content:center">
                <i class="fa-solid fa-cart-shopping"></i> Add to Cart
              </button>
            </form>

            <!-- Wishlist -->
            <form method="POST" action="/Store2/wishlist_add.php">
              <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
              <input type="hidden" name="product_id" value="<?= html((string)$product['id']) ?>">
              <input type="hidden" name="ref" value="/Store2/productdetail.php?id=<?= html((string)$product['id']) ?>">
              <button class="btn" type="submit" style="padding:12px 16px" title="Add to Wishlist"><i class="fa-regular fa-heart"></i> Wishlist</button>
            </form>

          </div>
        </div>

        <script>
          // Keep all hidden quantity inputs in sync with the single visible input
          const qtyInput = document.getElementById('qty-input');
          const buyNowQty  = document.getElementById('buy-now-qty');
          const addCartQty = document.getElementById('add-cart-qty');
          qtyInput.addEventListener('input', function () {
            buyNowQty.value  = this.value;
            addCartQty.value = this.value;
          });
        </script>

      <?php elseif (!is_logged_in()): ?>
        <div style="margin-top:20px">
          <a class="btn btn-primary" href="/Store2/auth/login.php">Login to Order</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body>
</html>