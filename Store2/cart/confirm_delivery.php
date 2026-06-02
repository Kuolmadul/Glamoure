<?php
/**
 * Confirm Delivery - Customer confirms order received
 */
require_once '../include/db_connect.php';

$conn = get_db_connection();
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
require_once '../include/helpers.php'; // Added to use current_user_id()
$user_id = current_user_id();

if ($order_id <= 0) {
    header('Location: ../saved_orders.php?error=invalid');
    exit;
}

// Verify order belongs to user and is in Shipped status
$stmt = $conn->prepare("SELECT id, status FROM bulk_orders WHERE id = ? AND user_id = ? AND status = 'Shipped'");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();
$stmt->close();

if (!$order) {
    header('Location: order_detail.php?order_id=' . $order_id . '&error=not_shipped');
    exit;
}

// Update status to Delivered
$stmt = $conn->prepare("UPDATE bulk_orders SET status = 'Delivered', updated_at = NOW() WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$stmt->close();
$conn->close();

header('Location: order_detail.php?order_id=' . $order_id . '&success=delivered');
exit;
?>
