<?php
/**
 * Save Order - Save bulk cart items for later
 */
require_once '../include/db_connect.php';

require_once '../include/bulk_cart_helpers.php';

$user_id = get_current_user_id();

if ($user_id <= 0) {
    header('Location: ../auth/login.php');
    exit;
}

// Get all items from bulk cart
$conn = get_db_connection();
$stmt = $conn->prepare("
    SELECT bc.id, bc.product_id, bc.quantity, bc.supplier_id, p.name, sp.wholesale_price
    FROM bulk_cart bc
    JOIN products p ON bc.product_id = p.id
    JOIN supplier_products sp ON bc.product_id = sp.product_id AND bc.supplier_id = sp.supplier_id
    WHERE bc.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (empty($items)) {
    header('Location: bulk.php?error=empty');
    exit;
}

// Insert into bulk_orders table (saved status)
$total = 0;
foreach ($items as $item) {
    $total += $item['quantity'] * $item['wholesale_price'];
}

$status = 'Pending';
$supplier_id = $items[0]['supplier_id']; // Primary supplier
$stmt = $conn->prepare("INSERT INTO bulk_orders (user_id, supplier_id, total_amount, status) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iids", $user_id, $supplier_id, $total, $status);
$stmt->execute();
$order_id = $stmt->insert_id;
$stmt->close();

// Insert bulk order items
foreach ($items as $item) {
    $stmt = $conn->prepare("INSERT INTO bulk_order_items (bulk_order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['wholesale_price']);
    $stmt->execute();
    $stmt->close();
}

// Clear bulk cart
$stmt = $conn->prepare("DELETE FROM bulk_cart WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

$conn->close();

header('Location: ../saved_orders.php?success=saved');
exit;
?>
