<?php
require_once '../include/helpers.php';
require_once '../config.php';

// Ensure only suppliers (or admins) can access this page
require_role('supplier');

$user_id = current_user_id();
$conn = get_db_connection();

// Get supplier ID for the current user
$stmt = $conn->prepare("SELECT id FROM suppliers WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$supplier = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$supplier) {
    flash('error', 'You do not have a supplier profile. Please contact support.');
    header('Location: ' . BASE_URL . '/supplier/dashboard.php');
    exit;
}
$supplier_id = $supplier['id'];

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $product_name = trim($_POST['product_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $retail_price = floatval($_POST['retail_price'] ?? 0);
    $wholesale_price = floatval($_POST['wholesale_price'] ?? 0);
    $moq = intval($_POST['moq'] ?? 1);
    $stock = intval($_POST['stock'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $quality_tier = trim($_POST['quality_tier'] ?? 'Standard');

    if (empty($product_name) || $retail_price <= 0 || $wholesale_price <= 0 || $moq <= 0 || $stock < 0 || $category_id <= 0) {
        flash('error', 'Please fill all required fields correctly.');
    } else {
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $upload_dir = '../assets/images/products/';
            $image_name = time() . '_' . sanitize_filename(basename($_FILES['image']['name']));
            $target_file = $upload_dir . $image_name;

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_path = 'assets/images/products/' . $image_name;
            } else {
                flash('error', 'Image upload failed.');
            }
        }

        if (!has_flash('error')) {
            $conn->begin_transaction();
            try {
                // Insert into products table
                $stmt_product = $conn->prepare("INSERT INTO products (category_id, name, description, price, image, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                $stmt_product->bind_param("issds", $category_id, $product_name, $description, $retail_price, $image_path);
                $stmt_product->execute();
                $new_product_id = $conn->insert_id;
                $stmt_product->close();

                // Insert into supplier_products table
                $stmt_supplier_product = $conn->prepare("INSERT INTO supplier_products (supplier_id, product_id, wholesale_price, moq, stock, quality_tier, in_stock, last_updated) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                $in_stock = ($stock > 0) ? 1 : 0;
                $stmt_supplier_product->bind_param("iiidisss", $supplier_id, $new_product_id, $wholesale_price, $moq, $stock, $quality_tier, $in_stock);
                $stmt_supplier_product->execute();
                $stmt_supplier_product->close();

                $conn->commit();
                flash('success', "Product '{$product_name}' added successfully!");
                header('Location: ' . BASE_URL . '/supplier/products.php');
                exit;
            } catch (Throwable $e) {
                $conn->rollback();
                flash('error', 'Error adding product: ' . $e->getMessage());
            }
        }
    }
}

$conn->close();
include '../include/header.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Supplier</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="page-hero" style="background: linear-gradient(135deg,#0f4c35 0%,#1D9E75 100%); border-radius: 15px;">
            <h1><i class="fa-solid fa-plus"></i> Add Your Product</h1>
            <p>List a new hoodie for wholesale on GlumourStore.</p>
        </div>

        <?= get_flash() ?>

        <div class="card" style="max-width: 700px; margin: 0 auto;">
            <form method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label>Product Name *</label>
                    <input type="text" name="product_name" value="<?= htmlspecialchars($_POST['product_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="4"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Retail Price (KES) *</label>
                        <input type="number" name="retail_price" step="0.01" value="<?= htmlspecialchars($_POST['retail_price'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Wholesale Price (KES) *</label>
                        <input type="number" name="wholesale_price" step="0.01" value="<?= htmlspecialchars($_POST['wholesale_price'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Minimum Order Quantity (MOQ) *</label>
                        <input type="number" name="moq" min="1" value="<?= htmlspecialchars($_POST['moq'] ?? '1') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Stock Quantity *</label>
                        <input type="number" name="stock" min="0" value="<?= htmlspecialchars($_POST['stock'] ?? '0') ?>" required>
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category_id" required>
                            <option value="">Select...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?= (($_POST['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quality Tier *</label>
                        <select name="quality_tier" required>
                            <?php $tiers = ['Budget', 'Standard', 'Premium', 'Luxury']; ?>
                            <?php foreach ($tiers as $tier): ?>
                                <option value="<?= $tier ?>" <?= (($_POST['quality_tier'] ?? 'Standard') == $tier) ? 'selected' : '' ?>>
                                    <?= $tier ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Product Image</label>
                    <input type="file" name="image" id="supplierImageInput" accept="image/*">
                    <div id="supplierPreviewContainer" style="margin-top: 15px; display: none; position: relative; width: fit-content;">
                        <img id="supplierImagePreview" src="#" alt="Preview" style="max-width: 180px; border-radius: 12px; border: 2px solid #1D9E75; display: block; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                        <button type="button" id="removeSupplierImage" style="position: absolute; top: -10px; right: -10px; background: #dc3545; color: white; border: none; border-radius: 50%; width: 25px; height: 25px; cursor: pointer; font-weight: bold; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">×</button>
                    </div>
                </div>
                <div style="margin-top: 20px; display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-success" style="flex: 2;">Add Product</button>
                    <a href="<?php echo BASE_URL ?>/supplier/products.php" class="btn btn-outline" style="flex: 1; text-align: center;">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const supplierImageInput = document.getElementById('supplierImageInput');
        const supplierPreviewContainer = document.getElementById('supplierPreviewContainer');
        const supplierPreviewImg = document.getElementById('supplierImagePreview');
        const removeSupplierBtn = document.getElementById('removeSupplierImage');

        supplierImageInput.onchange = function (evt) {
            const file = this.files[0];
            if (file) {
                // Revoke old URL if it exists
                if (supplierPreviewImg.src && supplierPreviewImg.src.startsWith('blob:')) {
                    URL.revokeObjectURL(supplierPreviewImg.src);
                }
                supplierPreviewImg.src = URL.createObjectURL(file);
                supplierPreviewContainer.style.display = 'block';
                supplierPreviewContainer.style.opacity = '0';
                setTimeout(() => { supplierPreviewContainer.style.transition = 'opacity 0.3s'; supplierPreviewContainer.style.opacity = '1'; }, 10);
            }
        };

        removeSupplierBtn.onclick = function() {
            supplierImageInput.value = '';
            supplierPreviewContainer.style.display = 'none';
            if (supplierPreviewImg.src.startsWith('blob:')) {
                URL.revokeObjectURL(supplierPreviewImg.src);
            }
        };
    </script>
</body>
</html>