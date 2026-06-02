<?php
require_once __DIR__ . '/include/helpers.php';

// Suppliers and admins can update products
if (!is_logged_in() || (current_role() !== 'supplier' && current_role() !== 'admin')) {
    redirect(BASE_URL . '/auth/login.php');
}

$pdo = get_pdo();

$supplierId = (int)($_POST['supplier_id'] ?? 0);

if (current_role() === 'supplier') {
    // supplier can only update their own products
    $supUserStmt = $pdo->prepare('SELECT id FROM users WHERE id = ? AND role = "supplier" LIMIT 1');
    $supUserStmt->execute([current_user_id()]);
    $supplierId = current_user_id();
}

$productId = (int)($_POST['product_id'] ?? 0);
$price = (string)($_POST['price'] ?? '');
$stock = (string)($_POST['stock_qty'] ?? '');

$error = '';
$success = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $productId > 0) {
    $priceF = (float)$price;
    $stockI = (int)$stock;

    if ($priceF <= 0) $error = 'Price must be greater than 0.';
    else if ($stockI < 0) $error = 'Stock must be 0 or greater.';
    else {
        if (current_role() === 'supplier') {
            $stmt = $pdo->prepare('UPDATE products SET price = ?, stock_qty = ? WHERE id = ? AND supplier_id = ?');
            $stmt->execute([$priceF, $stockI, $productId, $supplierId]);
        } else {
            $stmt = $pdo->prepare('UPDATE products SET price = ?, stock_qty = ? WHERE id = ?');
            $stmt->execute([$priceF, $stockI, $productId]);
        }
        $success = 'Product updated.';
    }
}

$page_title = 'Update Products';
require_once __DIR__ . '/include/header.php';
?>
<section class="page">
  <div style="padding-top:18px">
    <h1 style="font-size:clamp(1.6rem,3vw,2rem);font-weight:900;margin-bottom:12px">Quick Product Update</h1>

    <?php if ($error !== ''): ?><div class="alert alert-error"><?= html($error) ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="alert alert-success"><?= html($success) ?></div><?php endif; ?>

    <form method="POST" class="card" style="max-width:640px;margin:0 auto;display:grid;gap:12px">
      <div>
        <label>Product ID</label>
        <input type="number" name="product_id" min="1" required value="<?= html((string)($_POST['product_id'] ?? '')) ?>">
      </div>
      <div class="form-row">
        <div>
          <label>New Price (KES)</label>
          <input type="number" name="price" step="0.01" min="0" required value="<?= html((string)($_POST['price'] ?? '')) ?>">
        </div>
        <div>
          <label>New Stock Qty</label>
          <input type="number" name="stock_qty" min="0" required value="<?= html((string)($_POST['stock_qty'] ?? '')) ?>">
        </div>
      </div>
      <?php if (current_role() === 'admin'): ?>
        <div>
          <label>Supplier ID (optional)</label>
          <input type="number" name="supplier_id" min="1" value="<?= html((string)($_POST['supplier_id'] ?? '')) ?>">
        </div>
      <?php endif; ?>
      <button class="btn btn-primary" type="submit">Update</button>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body></html>

