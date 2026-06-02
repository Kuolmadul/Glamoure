<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/authcheck.php';
require_once __DIR__ . '/../include/rolecheck.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('retailer');

$pdo = get_pdo();
$page_title = 'Delete Order';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/retailer/orders.php');
}

$csrf = (string)($_POST['csrf_token'] ?? '');
$order_id = (int)($_POST['order_id'] ?? 0);

if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    exit('Invalid request.');
}

if ($order_id <= 0) {
    flash('error', 'Invalid order.');
    redirect(BASE_URL . '/retailer/orders.php');
}

$retailer_id = current_user_id();

try {
    // Only delete if status is pending and belongs to this retailer.
    $stmt = $pdo->prepare(
        'DELETE FROM orders WHERE id = ? AND retailer_id = ? AND status = "pending"'
    );
    $stmt->execute([$order_id, $retailer_id]);

    if ($stmt->rowCount() > 0) {
        flash('success', 'Order deleted.');
    } else {
        flash('error', 'Order cannot be deleted (only pending orders owned by you).');
    }
} catch (Throwable $e) {
    flash('error', 'Could not delete order.');
}

redirect(BASE_URL . '/retailer/orders.php');

