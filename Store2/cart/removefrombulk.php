<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/authcheck.php';
require_once __DIR__ . '/../include/rolecheck.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('retailer');
$pdo = get_pdo();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/cart/bulk.php');
}

$csrf = (string)($_POST['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    exit('Invalid request.');
}

$product_id = (int)($_POST['product_id'] ?? 0);
if ($product_id <= 0) {
    flash('error', 'Invalid request.');
    redirect(BASE_URL . '/cart/bulk.php');
}

$retailer_id = current_user_id();

try {
    // Remove by product_id (supplier_id is derived from row set).
    $stmt = $pdo->prepare('DELETE FROM bulk_cart WHERE retailer_id = ? AND product_id = ?');
    $stmt->execute([$retailer_id, $product_id]);
    flash('success', 'Item removed.');
} catch (Throwable $e) {
    flash('error', 'Could not remove item.');
}

redirect(BASE_URL . '/cart/bulk.php');

