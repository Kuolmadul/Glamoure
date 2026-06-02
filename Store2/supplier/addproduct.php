<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('supplier');

$pdo = get_pdo();
$page_title = 'Add Product';
$supplier_id = current_user_id();

$fallback_categories = ['Dresses','Tops','Bottoms','Outerwear','Accessories','Footwear','Bags','Swimwear'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$hasCategories = false;
$categories = [];

try {
    $chk = $pdo->prepare("SELECT 1 FROM information_schema.TABLES WHERE table_schema='glamourstore' AND table_name='categories' LIMIT 1");
    $chk->execute();
    $hasCategories = (bool)($chk->fetch()['1'] ?? $chk->fetchColumn());

    if ($hasCategories) {
        $stmt = $pdo->prepare("SELECT id, name FROM categories ORDER BY name ASC");
        $stmt->execute();
        $categories = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    $hasCategories = false;
    $categories = [];
}

$flash = null;
if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $category_id = (int)($_POST['category_id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $price = (float)($_POST['price'] ?? 0);
    $min_order_qty = (int)($_POST['min_order_qty'] ?? 1);
    $stock_qty = (int)($_POST['stock_qty'] ?? 0);

    $error = '';

    if (!$hasCategories) {
        $error = 'Categories are not installed yet. Run /admin/setupdatabase.php first.';
    } elseif ($category_id <= 0) {
        $error = 'Please select a category.';
    } elseif ($name === '') {
        $error = 'Product name is required.';
    } elseif ($price <= 0) {
        $error = 'Price must be greater than 0.';
    } elseif ($min_order_qty < 1) {
        $error = 'Min order qty must be >= 1.';
    } elseif ($stock_qty < 0) {
        $error = 'Stock cannot be negative.';
    } else {
        $catChk = $pdo->prepare("SELECT 1 FROM categories WHERE id = ? LIMIT 1");
        $catChk->execute([$category_id]);
        if (!$catChk->fetch()) {
            $error = 'Selected category is invalid.';
        }
    }

    $image_path = null;

    if ($error === '') {
        if (empty($_FILES['image']) || !is_array($_FILES['image']) || (int)($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $error = 'Image upload is required.';
        } else {
            $tmp = (string)$_FILES['image']['tmp_name'];
            $size = (int)($_FILES['image']['size'] ?? 0);

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $realMime = (string)$finfo->file($tmp);

            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

            if ($size > 5 * 1024 * 1024) {
                $error = 'Image must be <= 5MB.';
            } elseif (!array_key_exists($realMime, $allowed)) {
                $error = 'Invalid image type. Only JPEG/PNG allowed.';
            } else {
                $ext = $allowed[$realMime];

                $filename = 'product_' . $supplier_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dir = __DIR__ . '/../assets/images/products';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }

                $target = $dir . '/' . $filename;
                if (!@move_uploaded_file($tmp, $target)) {
                    $error = 'Failed to save image.';
                } else {
                    $image_path = 'assets/images/products/' . $filename;
                }
            }
        }
    }

    if ($error === '') {
        $stmt = $pdo->prepare(
            'INSERT INTO products (supplier_id, category_id, name, description, price, min_order_qty, stock_qty, image_path, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, "pending")'
        );
        $stmt->execute([
            $supplier_id,
            $category_id,
            $name,
            $description,
            $price,
            $min_order_qty,
            $stock_qty,
            $image_path
        ]);

        $new_product_id = (int)$pdo->lastInsertId();

        // Notify all supplier followers about the new product
    // Notify followers
try {
    $followers_stmt = $pdo->prepare('SELECT retailer_id FROM supplier_followers WHERE supplier_id = ?');
    $followers_stmt->execute([$supplier_id]);
    $followers = $followers_stmt->fetchAll();
    $notify = $pdo->prepare('INSERT IGNORE INTO notifications (user_id, product_id, title, message) VALUES (?, ?, ?, ?)');
    foreach ($followers as $follower) {
        $notify->execute([(int)$follower['retailer_id'], $new_product_id, 'New product from supplier', 'A supplier you follow added: ' . $name]);
    }
} catch (Throwable $e) {}

        set_flash('success', 'Product submitted for admin approval.');
        redirect(BASE_URL . '/supplier/products.php');
    }

    set_flash('error', $error);
    redirect(BASE_URL . '/supplier/addproduct.php');
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Add Product</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Submit a new item for admin approval</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/supplier/products.php">Back to Products</a>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= html((((string)($flash['type'] ?? '')) === 'success') ? 'alert-success' : 'alert-error') ?>" style="margin-top:16px">
      <?= html((string)($flash['message'] ?? '')) ?>
    </div>
  <?php endif; ?>

  <div class="card" style="margin-top:16px">
    <form method="POST" enctype="multipart/form-data" style="display:grid;gap:14px">
      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">

      <div class="form-row">
        <div>
          <label>Category</label>
          <select name="category_id" required <?= $hasCategories ? '' : 'disabled' ?>>
            <?php if ($hasCategories): ?>
              <option value="">-- Select category --</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= html((string)$c['id']) ?>" <?= ((string)($_POST['category_id'] ?? '') === (string)$c['id']) ? 'selected' : '' ?> >
                  <?= html((string)$c['name']) ?>
                </option>
              <?php endforeach; ?>
            <?php else: ?>
              <option value="">-- Categories not installed yet --</option>
              <?php foreach ($fallback_categories as $cat): ?>
                <option value="0"><?= html($cat) ?></option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
          <?php if (!$hasCategories): ?>
            <div style="margin-top:8px;color:var(--muted);font-weight:900;font-size:12px;line-height:1.5">
              Run <a href="<?= html(BASE_URL) ?>/admin/setupdatabase.php" style="color:var(--gold);text-decoration:none">/admin/setupdatabase.php</a> to install categories.
            </div>
          <?php endif; ?>
        </div>

        <div>
          <label>Stock Qty</label>
          <input type="number" name="stock_qty" min="0" required value="<?= html((string)($_POST['stock_qty'] ?? '0')) ?>">
        </div>
      </div>

      <div class="form-row">
        <div>
          <label>Name</label>
          <input type="text" name="name" required maxlength="200" value="<?= html((string)($_POST['name'] ?? '')) ?>">
        </div>
        <div>
          <label>Min Order Qty</label>
          <input type="number" name="min_order_qty" min="1" required value="<?= html((string)($_POST['min_order_qty'] ?? '1')) ?>">
        </div>
      </div>

      <div>
        <label>Description</label>
        <textarea name="description" rows="4" style="resize:vertical" maxlength="2000"><?= html((string)($_POST['description'] ?? '')) ?></textarea>
      </div>

      <div class="form-row">
        <div>
          <label>Price (KES)</label>
          <input type="number" name="price" step="0.01" min="0" required value="<?= html((string)($_POST['price'] ?? '0')) ?>">
        </div>
        <div>
          <label>Product Image (JPEG/PNG, max 5MB)</label>
          <input type="file" name="image" accept="image/jpeg,image/png" required>
        </div>
      </div>

      <div style="display:flex;gap:12px;flex-wrap:wrap">
        <button class="btn btn-primary" type="submit" style="flex:1;min-width:220px;justify-content:center">Submit for Approval</button>
      </div>
    </form>
  </div>
</section>

<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>

