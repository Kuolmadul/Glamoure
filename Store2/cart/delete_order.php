<?php
/**
 * Delete Order - Remove a bulk order
 */
require_once '../include/db_connect.php';

$conn = get_db_connection();
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
require_once '../include/helpers.php'; // Added to use current_user_id()
$user_id = current_user_id();

if ($order_id <= 0) {
    header('Location: ../saved_orders.php?error=invalid');
    exit;
}

// Delete order items first
$stmt = $conn->prepare("DELETE FROM bulk_order_items WHERE bulk_order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$stmt->close();

// Delete order
$stmt = $conn->prepare("DELETE FROM bulk_orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$stmt->close();
$conn->close();

header('Location: ../saved_orders.php?success=deleted');
exit;
?>
