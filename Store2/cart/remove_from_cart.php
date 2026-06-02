<?php
require_once '../include/helpers.php';
require_once '../config.php';
require_once '../include/db_connect.php';

if (!isset($_GET['cart_id']) || !is_numeric($_GET['cart_id'])) {
    header('Location: ' . BASE_URL . '/cart/cart.php?error=invalid');
    exit;
}

$cart_id = intval($_GET['cart_id']);
$user_id = current_user_id();
$conn = get_db_connection();

$stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $cart_id, $user_id);

if ($stmt->execute()) {
    header('Location: ' . BASE_URL . '/cart/cart.php?success=removed');
} else {
    header('Location: ' . BASE_URL . '/cart/cart.php?error=notfound');
}
$stmt->close();
$conn->close();
exit;
?>
