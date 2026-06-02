<?php
require_once '../include/helpers.php';
require_once '../config.php';

// Ensure only admins can access this page
require_role('admin');

$conn = get_db_connection();
$page_title = 'Manage Products';

// Handle Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    verify_csrf();
    $pid = intval($_POST['product_id'] ?? 0);

    if ($pid > 0) {
        // Fetch image path to delete file from disk
        $img_stmt = $conn->prepare("SELECT image FROM products WHERE id = ?");
        $img_stmt->bind_param("i", $pid);
        $img_stmt->execute();
        $img_res = $img_stmt->get_result()->fetch_assoc();
        if ($img_res && !empty($img_res['image'])) {
            $full_path = '../' . $img_res['image'];
            if (file_exists($full_path) && strpos($img_res['image'], 'placeholder') === false) {
                @unlink($full_path);
            }
        }
        $img_stmt->close();

        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $pid);
        if ($stmt->execute()) {
            flash('success', 'Product deleted successfully.');
        } else {
            flash('error', 'Could not delete product. It might be linked to existing orders.');
        }
        $stmt->close();
    }
    header('Location: ' . BASE_URL . '/admin/manage-products.php');
    exit;
}

// Fetch products with category names (schema-tolerant)
$hasCategoryColumn = false;
$checkStmt = $conn->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'Store_db' AND TABLE_NAME = 'products' AND COLUMN_NAME = 'category' LIMIT 1");
$checkStmt->execute();
$checkStmt->bind_result($dummy);
$hasCategoryColumn = (bool)$checkStmt->fetch();
$checkStmt->close();

$catExpr = $hasCategoryColumn ? "p.category" : "c.name";

$sql = "SELECT p.*, $catExpr as category_name 
        FROM products p";
$join_clause = " LEFT JOIN categories c ON p.category_id = c.id";
$where_clause = "";
$params = [];
$types = "";

// Add search filter
$search_query = trim($_GET['search'] ?? '');
if (!empty($search_query)) {
    $where_clause .= " WHERE p.name LIKE ?";
    $params[] = '%' . $search_query . '%';
    $types .= "s";
}

$sql .= $join_clause . $where_clause . " ORDER BY p.created_at DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $products = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

include '../include/header.php';
?>

<div class="container">
    <div class="page-hero" style="background: #131921; border-radius: 15px;">
        <h1><i class="fa-solid fa-box"></i> Catalog Management</h1>
        <p>Maintain the global product list, prices, and inventory levels.</p>
    </div>

    <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
        <a href="<?= BASE_URL ?>/admin/add_product.php" class="btn btn-success"><i class="fa-solid fa-plus"></i> Add New Product</a>
        <form method="GET" style="display: flex; gap: 10px;">
            <input type="text" name="search" placeholder="Search products by name..." value="<?= htmlspecialchars($search_query) ?>" style="flex: 1; padding: 8px 12px; border: 1px solid #ccc; border-radius: 8px;">
            <button type="submit" class="btn btn-primary" style="padding: 8px 15px;">Search</button>
            <?php if (!empty($search_query)): ?>
                <a href="<?= BASE_URL ?>/admin/manage-products.php" class="btn btn-outline" style="padding: 8px 15px;">Clear</a>
            <?php endif; ?>
        </form>
        <span style="font-weight: 600; color: #555;">Displaying <?= count($products) ?> item<?= count($products) === 1 ? '' : 's' ?></span>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Wholesale Price</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td>#<?= $p['id'] ?></td>
                    <td>
                        <img src="<?= BASE_URL ?>/<?= htmlspecialchars($p['image'] ?: 'assets/images/products/placeholder.jpg') ?>" 
                             style="width:50px; height:50px; object-fit:contain;background:#111; border-radius:8px; background:#f9f9f9; border:1px solid #eee;">
                    </td>
                    <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                    <td><span class="badge badge-info"><?= htmlspecialchars($p['category_name'] ?: 'Uncategorized') ?></span></td>
                    <td><span style="color:#28a745; font-weight:700;"><?= kes((float)$p['price']) ?></span></td>
                    <td>
                        <span class="badge <?= $p['stock'] < 10 ? 'badge-danger' : 'badge-success' ?>">
                            <?= $p['stock'] ?> units
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; gap:10px;">
                            <a href="<?= BASE_URL ?>/admin/editproduct.php?id=<?= $p['id'] ?>" class="btn btn-outline" style="padding: 6px 14px; font-size: 13px;">Edit</a>

                            <form id="deleteProductForm<?= $p['id'] ?>" method="POST" onsubmit="return showCustomConfirm('Are you sure you want to permanently remove product &quot;<?= htmlspecialchars($p['name']) ?>&quot; from the catalog? This action cannot be undone.', 'deleteProductForm<?= $p['id'] ?>');" style="display:inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <button type="submit" class="btn btn-danger" style="padding: 6px 14px; font-size: 13px; background:#dc3545; color:#fff; border:none; border-radius:8px; cursor:pointer;">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php $conn->close(); ?>
</body>
</html>
