<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('admin');

$pdo = get_pdo();
$page_title = 'Edit Product';

$product_id = (int)($_GET['id'] ?? 0);
if ($product_id <= 0) {
    redirect(BASE_URL . '/admin/manageproducts.php');
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
$suppliers = $pdo->query("SELECT id, name FROM users WHERE role='supplier' ORDER BY name ASC")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $supplier_id = (int)($_POST['supplier_id'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $price = (float)($_POST['price'] ?? 0);
    $min_order_qty = (int)($_POST['min_order_qty'] ?? 1);
    $stock_qty = (int)($_POST['stock_qty'] ?? 0);
    $status = (string)($_POST['status'] ?? 'pending');

    $allowed_status = ['active','pending','rejected'];
    if (!in_array($status, $allowed_status, true)) {
        $status = 'pending';
    }

    if ($supplier_id <= 0) $errors[] = 'Invalid supplier.';
    if ($category_id <= 0) $errors[] = 'Invalid category.';
    if ($name === '') $errors[] = 'Product name is required.';
    if ($price <= 0) $errors[] = 'Price must be > 0.';
    if ($min_order_qty <= 0) $errors[] = 'Min order qty must be >= 1.';
    if ($stock_qty < 0) $errors[] = 'Stock cannot be negative.';

    $image_path = null;

    // Handle image if provided
    if (isset($_FILES['image']) && is_array($_FILES['image']) && (int)($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $tmp = (string)$_FILES['image']['tmp_name'];
        $size = (int)($_FILES['image']['size'] ?? 0);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($tmp);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

        if ($size > 5 * 1024 * 1024) {
            $errors[] = 'Image must be <= 5MB.';
        } elseif (!array_key_exists($realMime, $allowed)) {
            $errors[] = 'Invalid image type. Only JPEG/PNG allowed.';
        } else {
            $ext = $allowed[$realMime];
            $filename = 'product_' . $supplier_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dir = __DIR__ . '/../../assets/image/products';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $target = $dir . '/' . $filename;
            if (!@move_uploaded_file($tmp, $target)) {
                $errors[] = 'Failed to move uploaded image.';
            } else {
                $image_path = 'assets/image/products/' . $filename;
            }
        }
    }

    if (empty($errors)) {
        if ($image_path !== null) {
            $stmt = $pdo->prepare('UPDATE products SET supplier_id=?, category_id=?, name=?, description=?, price=?, min_order_qty=?, stock_qty=?, image_path=?, status=? WHERE id=? LIMIT 1');
            $stmt->execute([$supplier_id, $category_id, $name, $description, $price, $min_order_qty, $stock_qty, $image_path, $status, $product_id]);
        } else {
            $stmt = $pdo->prepare('UPDATE products SET supplier_id=?, category_id=?, name=?, description=?, price=?, min_order_qty=?, stock_qty=?, status=? WHERE id=? LIMIT 1');
            $stmt->execute([$supplier_id, $category_id, $name, $description, $price, $min_order_qty, $stock_qty, $status, $product_id]);
        }
        flash('success', 'Product updated.');
        redirect(BASE_URL . '/admin/manageproducts.php');
    }

    flash('error', implode(' ', $errors));
    redirect(BASE_URL . '/admin/editproduct.php?id=' . urlencode((string)$product_id));
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$product_id]);
$product = $stmt->fetch();
if (!$product) {
    redirect(BASE_URL . '/admin/manageproducts.php');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Edit Product</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Update fields and optionally replace image</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/admin/manageproducts.php">Back</a>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= html($flash['type'] === 'success' ? 'alert-success' : 'alert-error') ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <div class="card" style="margin-top:16px;max-width:860px">
    <form method="POST" enctype="multipart/form-data" style="display:grid;gap:12px">
      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
      <input type="hidden" name="id" value="<?= html((string)$product_id) ?>">

      <div class="form-row">
        <div>
          <label>Supplier</label>
          <select name="supplier_id" required>
            <?php foreach ($suppliers as $s): ?>
              <option value="<?= html((string)$s['id']) ?>" <?= ((int)($product['supplier_id'] ?? 0) === (int)$s['id']) ? 'selected' : '' ?>><?= html((string)$s['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Category</label>
          <select name="category_id" required>
            <?php foreach ($categories as $c): ?>
              <option value="<?= html((string)$c['id']) ?>" <?= ((int)($product['category_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>><?= html((string)$c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div>
        <label>Name</label>
        <input type="text" name="name" required value="<?= html((string)($product['name'] ?? '')) ?>">
      </div>

      <div>
        <label>Description</label>
        <textarea name="description" rows="4" style="resize:vertical"><?= html((string)($product['description'] ?? '')) ?></textarea>
      </div>

      <div class="form-row">
        <div>
          <label>Price</label>
          <input type="number" name="price" step="0.01" min="0" required value="<?= html((string)($product['price'] ?? '0')) ?>">
        </div>
        <div>
          <label>Min Order Qty</label>
          <input type="number" name="min_order_qty" min="1" required value="<?= html((string)($product['min_order_qty'] ?? '1')) ?>">
        </div>
      </div>

      <div class="form-row">
        <div>
          <label>Stock Qty</label>
          <input type="number" name="stock_qty" min="0" required value="<?= html((string)($product['stock_qty'] ?? '0')) ?>">
        </div>
        <div>
          <label>Status</label>
          <select name="status" required>
            <?php foreach (['active','pending','rejected'] as $st): ?>
              <option value="<?= html((string)$st) ?>" <?= ((string)($product['status'] ?? '') === $st) ? 'selected' : '' ?>><?= html((string)$st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div>
        <label>Current image</label>
        <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-top:8px">
          <?php $img = (string)($product['image_path'] ?? ''); ?>
          <?php if ($img !== ''): ?>
            <img src="<?= html(BASE_URL . '/' . ltrim($img,'/')) ?>" alt="" style="width:120px;height:80px;object-fit:contain;background:#111;border-radius:12px;border:1px solid var(--line);">
          <?php endif; ?>
        </div>
      </div>

      <div>
        <label>Replace image (JPEG/PNG, <=5MB)</label>
        <input type="file" name="image" accept="image/jpeg,image/png">
      </div>

      <button type="submit" class="btn btn-primary" style="padding:14px 18px">Save Changes</button>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>


