<?php
require_once '../include/helpers.php';
require_once '../config.php';
require_once '../include/db_connect.php';

$user_id = current_user_id();
$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

if ($product_id <= 0) {
    header('Location: ' . BASE_URL . '/index.php?error=no_product');
    exit;
}

$conn = get_db_connection();

// Check if exists, update or insert
$stmt = $conn->prepare("SELECT id FROM cart WHERE user_id = ? AND product_id = ?");
$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update quantity +1
    $stmt = $conn->prepare("UPDATE cart SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
} else {
    // Insert new
    $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
}
$stmt->close();
$conn->close();

header('Location: ' . BASE_URL . '/cart/cart.php?success=added');
exit;
?>
