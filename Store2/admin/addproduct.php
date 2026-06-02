<?php
require_once __DIR__ . '/../include/helpers.php';

require_once __DIR__ . '/../include/dbconnect.php';


require_role('admin');

$pdo = get_pdo();
$page_title = 'Add Product';

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$success = null;
$error = null;

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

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

    if ($supplier_id <= 0) $error = 'Invalid supplier.';
    elseif ($category_id <= 0) $error = 'Invalid category.';
    elseif ($name === '') $error = 'Product name is required.';
    elseif ($price <= 0) $error = 'Price must be greater than 0.';
    elseif ($min_order_qty <= 0) $error = 'Minimum order quantity must be at least 1.';
    elseif ($stock_qty < 0) $error = 'Stock quantity cannot be negative.';
    else {
        $image_path = null;
        if (isset($_FILES['image']) && is_array($_FILES['image']) && (int)($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $tmp = (string)$_FILES['image']['tmp_name'];
            $size = (int)($_FILES['image']['size'] ?? 0);
            $mime = (string)($_FILES['image']['type'] ?? '');

            if ($size > 5 * 1024 * 1024) {
                $error = 'Image must be <= 5MB.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $realMime = $finfo->file($tmp);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
                if (!array_key_exists($realMime, $allowed)) {
                    $error = 'Invalid image type. Only JPEG or PNG allowed.';
                } else {
                    $ext = $allowed[$realMime];
                    $filename = 'product_' . $supplier_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $dir = __DIR__ . '/../../assets/image/products';
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0775, true);
                    }
                    $target = $dir . '/' . $filename;
                    if (!@move_uploaded_file($tmp, $target)) {
                        $error = 'Failed to save image.';
                    } else {
                        $image_path = 'assets/image/products/' . $filename;
                    }
                }
            }
        }

        if ($error === null) {
            $stmt = $pdo->prepare('INSERT INTO products (supplier_id, category_id, name, description, price, min_order_qty, stock_qty, image_path, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, "pending")');
            $stmt->execute([$supplier_id, $category_id, $name, $description, $price, $min_order_qty, $stock_qty, $image_path]);
            $success = 'Product added and submitted for admin approval.';
        }
    }

    flash($error === null ? 'success' : 'error', $error === null ? $success : $error);
    redirect(BASE_URL . '/admin/addproduct.php');
}

$withdrawSuppliers = $pdo->query("SELECT id, name FROM users WHERE role='supplier' AND is_active=1 ORDER BY name ASC")->fetchAll();

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900;margin-bottom:10px">Add Product (Admin)</h2>
  <div style="color:var(--muted);font-weight:900">Create a product on behalf of a supplier (status = pending)</div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= html($flash['type'] === 'success' ? 'alert-success' : 'alert-error') ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <div class="card" style="margin-top:16px;max-width:820px">
    <form method="POST" enctype="multipart/form-data" style="display:grid;gap:12px">
      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">

      <div class="form-row">
        <div>
          <label>Supplier</label>
          <select name="supplier_id" required>
            <option value="">Select supplier</option>
            <?php foreach ($withdrawSuppliers as $sup): ?>
              <option value="<?= html((string)$sup['id']) ?>"><?= html((string)$sup['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Category</label>
          <select name="category_id" required>
            <option value="">Select category</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= html((string)$cat['id']) ?>"><?= html((string)$cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div>
        <label>Product name</label>
        <input type="text" name="name" required value="<?= html((string)($_POST['name'] ?? '')) ?>">
      </div>

      <div>
        <label>Description</label>
        <textarea name="description" rows="3" style="resize:vertical"><?= html((string)($_POST['description'] ?? '')) ?></textarea>
      </div>

      <div class="form-row">
        <div>
          <label>Price</label>
          <input type="number" name="price" step="0.01" min="0" required value="<?= html((string)($_POST['price'] ?? '')) ?>">
        </div>
        <div>
          <label>Min Order Qty</label>
          <input type="number" name="min_order_qty" min="1" required value="<?= html((string)($_POST['min_order_qty'] ?? '1')) ?>">
        </div>
      </div>

      <div>
        <label>Stock quantity</label>
        <input type="number" name="stock_qty" min="0" required value="<?= html((string)($_POST['stock_qty'] ?? '0')) ?>">
      </div>

      <div>
        <label>Product image (JPEG/PNG, <=5MB)</label>
        <input type="file" name="image" accept="image/jpeg,image/png" required>
      </div>

      <button type="submit" class="btn btn-primary" style="padding:14px 18px">Submit Product</button>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>

