<?php
/**
 * Update Bulk Cart - Increase/Decrease quantity
 */
require_once '../include/db_connect.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header('Location: bulk.php?error=invalid');
    exit;
}

$conn = get_db_connection();
require_once '../include/bulk_cart_helpers.php';

$user_id = get_current_user_id();

if ($user_id <= 0) {
    header('Location: ../auth/login.php');
    exit;
}

if ($action === 'increase') {
    $stmt = $conn->prepare("UPDATE bulk_cart SET quantity = quantity + 1 WHERE id = ? AND user_id = ?");
} elseif ($action === 'decrease') {
    $stmt = $conn->prepare("UPDATE bulk_cart SET quantity = quantity - 1 WHERE id = ? AND user_id = ? AND quantity > 1");
} else {
    header('Location: bulk.php?error=invalid_action');
    exit;
}

$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$stmt->close();
$conn->close();

header('Location: bulk.php?success=updated');
exit;
?>


