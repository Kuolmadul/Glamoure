<?php
require_once __DIR__ . '/include/helpers.php';
require_role('retailer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/wishlist.php');
}

$csrf = (string)($_POST['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    exit('Invalid request.');
}

$product_id = (int)($_POST['product_id'] ?? 0);
$retailer_id = current_user_id();

if ($product_id > 0) {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('DELETE FROM wishlist WHERE retailer_id = ? AND product_id = ?');
    $stmt->execute([$retailer_id, $product_id]);
    set_flash('success', 'Removed from wishlist.');
}

redirect(BASE_URL . '/wishlist.php');
