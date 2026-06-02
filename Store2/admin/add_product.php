<?php
require_once '../include/db_connect.php';
require_once '../include/helpers.php';
require_once '../config.php';

// Ensure only admins can access this page
require_role('admin');


$message = '';
$categories = [];

// Fetch categories
$result = $conn->query("SELECT id, name FROM categories ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

if ($_POST) {
    verify_csrf();

    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $category_id = intval($_POST['category_id']);

    if (empty($name) || $price <= 0 || $stock < 0 || empty($category_id)) {
        flash('error', 'Please fill all fields correctly.');
    } else {
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $upload_dir = '../assets/images/products/';
            $image_name = time() . '_' . sanitize_filename(basename($_FILES['image']['name']));
            $target_file = $upload_dir . $image_name;

            if (!is_dir($upload_dir)) {
                // Attempt to create the directory if it doesn't exist
                // This is a good practice for robustness
                // Ensure the web server has write permissions to ../assets/images/
                mkdir($upload_dir, 0777, true);
            }

            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_path = 'assets/images/products/' . $image_name; // DB path
            } else {
                flash('error', 'Image upload failed.');
            }
        }

        if (!has_flash('error')) { // Only proceed if no image upload error
            $stmt = $conn->prepare("INSERT INTO products (category_id, name, description, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issdis", $category_id, $name, $description, $price, $stock, $image_path);
            if ($stmt->execute()) {
                flash('success', "Product '{$name}' added successfully!");
                header('Location: ' . BASE_URL . '/admin/manage-products.php');
                exit;
            } else {
                flash('error', 'Error adding product: ' . $conn->error);
            }
            $stmt->close();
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
    <title>Add Product - Admin</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="page-hero" style="background: #1e3a5f; border-radius: 15px;">
            <h1><i class="fa-solid fa-plus"></i> Add New Product</h1>
            <p>Add a new hoodie to the GlumourStore catalog.</p>
        </div>

        <?= get_flash() ?>

        <div class="card" style="max-width: 700px; margin: 0 auto;">
            <form method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="4"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Price (KES)</label>
                    <input type="number" name="price" step="0.01" value="<?= htmlspecialchars($_POST['price'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Stock</label>
                    <input type="number" name="stock" min="0" value="<?= htmlspecialchars($_POST['stock'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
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
                    <label>Image</label>
                    <input type="file" name="image" id="imageInput" accept="image/*">
                    <div id="imagePreviewContainer" style="margin-top: 15px; display: none; position: relative; width: fit-content;">
                        <img id="imagePreview" src="#" alt="Preview" style="max-width: 180px; border-radius: 12px; border: 2px solid #1e3a5f; display: block; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                        <button type="button" id="removeImage" style="position: absolute; top: -10px; right: -10px; background: #dc3545; color: white; border: none; border-radius: 50%; width: 25px; height: 25px; cursor: pointer; font-weight: bold; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">×</button>
                    </div>
                </div>
                <div style="margin-top: 20px; display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-success" style="flex: 2;">Add Product</button>
                    <a href="<?= BASE_URL ?>/admin/manage-products.php" class="btn btn-outline" style="flex: 1; text-align: center;">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const imageInput = document.getElementById('imageInput');
        const previewContainer = document.getElementById('imagePreviewContainer');
        const previewImg = document.getElementById('imagePreview');
        const removeBtn = document.getElementById('removeImage');

        imageInput.onchange = function (evt) {
            const file = this.files[0];
            if (file) {
                // Revoke old URL if it exists to free memory
                if (previewImg.src && previewImg.src.startsWith('blob:')) {
                    URL.revokeObjectURL(previewImg.src);
                }
                previewImg.src = URL.createObjectURL(file);
                previewContainer.style.display = 'block';
                previewContainer.style.opacity = '0';
                setTimeout(() => { previewContainer.style.transition = 'opacity 0.3s'; previewContainer.style.opacity = '1'; }, 10);
            }
        };

        removeBtn.onclick = function() {
            imageInput.value = '';
            previewContainer.style.display = 'none';
            if (previewImg.src.startsWith('blob:')) {
                URL.revokeObjectURL(previewImg.src);
            }
        };
    </script>
</body>
</html>
