<?php
/**
 * Add to Bulk Cart for B2B Orders
 */

require_once '../include/db_connect.php';

$conn = get_db_connection();
require_once '../include/bulk_cart_helpers.php';

$user_id = get_current_user_id();

if ($user_id <= 0) {
    header('Location: ../auth/login.php');
    exit;
}

$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$supplier_id = isset($_POST['supplier_id']) ? intval($_POST['supplier_id']) : 0;
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;

if (!$product_id || !$supplier_id || !$quantity) {
    header('Location: ../suppliers.php?error=invalid');
    exit;
}

// Get MOQ for this product from this supplier
$stmt = $conn->prepare("SELECT moq FROM supplier_products WHERE product_id = ? AND supplier_id = ?");
$stmt->bind_param("ii", $product_id, $supplier_id);
$stmt->execute();
$result = $stmt->get_result();
$sp = $result->fetch_assoc();
$stmt->close();

if (!$sp) {
    header('Location: ../suppliers.php?error=notavailable');
    exit;
}

$moq = $sp['moq'];
// Allow any quantity from 1 to MOQ (MOQ = max stock available)
if ($quantity < 1 || $quantity > $moq) {
    header("Location: ../supplier/products.php?supplier_id=$supplier_id&error=moq&min=1&max=$moq");
    exit;
}

// Check if already in cart for same supplier
$stmt = $conn->prepare("SELECT id, quantity FROM bulk_cart WHERE user_id = ? AND product_id = ? AND supplier_id = ?");
$stmt->bind_param("iii", $user_id, $product_id, $supplier_id);
$stmt->execute();
$result = $stmt->get_result();
$existing = $result->fetch_assoc();
$stmt->close();

if ($existing) {
    // Update quantity
    $new_qty = $existing['quantity'] + $quantity;
    $stmt = $conn->prepare("UPDATE bulk_cart SET quantity = ? WHERE id = ?");
    $stmt->bind_param("ii", $new_qty, $existing['id']);
    $stmt->execute();
    $stmt->close();
} else {
    // Insert new
    $stmt = $conn->prepare("INSERT INTO bulk_cart (user_id, product_id, supplier_id, quantity) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiii", $user_id, $product_id, $supplier_id, $quantity);
    $stmt->execute();
    $stmt->close();
}

$conn->close();

header("Location: bulk.php?success=added");
exit;
?>
