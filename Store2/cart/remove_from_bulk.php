<?php
/**
 * Remove item from Bulk Cart
 */
require_once '../include/db_connect.php';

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

$stmt = $conn->prepare("DELETE FROM bulk_cart WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $user_id);

if ($stmt->execute()) {
    header('Location: bulk.php?success=removed');
} else {
    header('Location: bulk.php?error=notfound');
}
$stmt->close();
$conn->close();
exit;
?>
