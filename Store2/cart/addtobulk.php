<?php
require_once '../include/helpers.php';
require_once '../include/dbconnect.php';

// Must be logged in as retailer
if (!is_logged_in() || current_role() !== 'retailer') {
    redirect(BASE_URL . '/auth/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/products.php');
}

// CSRF check
$csrf = (string)($_POST['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    exit('Invalid request.');
}

$pdo        = get_pdo();
$retailer_id = current_user_id();
$product_id  = (int)($_POST['product_id']  ?? 0);
$supplier_id = (int)($_POST['supplier_id'] ?? 0);
$quantity    = (int)($_POST['quantity']    ?? 0);

if ($product_id <= 0 || $supplier_id <= 0 || $quantity <= 0) {
    redirect(BASE_URL . '/products.php?error=invalid');
}

// Validate product exists, belongs to supplier, and is active
$stmt = $pdo->prepare('SELECT id, min_order_qty, stock_qty, status FROM products WHERE id = ? AND supplier_id = ? LIMIT 1');
$stmt->execute([$product_id, $supplier_id]);
$product = $stmt->fetch();

if (!$product) {
    redirect(BASE_URL . '/products.php?error=notavailable');
}

if ($product['status'] !== 'active') {
    redirect(BASE_URL . '/products.php?error=outofstock');
}

$min_qty   = (int)$product['min_order_qty'];
$stock_qty = (int)$product['stock_qty'];

// Enforce minimum order quantity
if ($quantity < $min_qty) {
    $quantity = $min_qty;
}

// Don't exceed stock
if ($stock_qty > 0 && $quantity > $stock_qty) {
    $quantity = $stock_qty;
}

// Check if already in bulk cart
$check = $pdo->prepare('SELECT id, quantity FROM bulk_cart WHERE retailer_id = ? AND product_id = ? AND supplier_id = ? LIMIT 1');
$check->execute([$retailer_id, $product_id, $supplier_id]);
$existing = $check->fetch();

if ($existing) {
    $new_qty = $existing['quantity'] + $quantity;
    if ($stock_qty > 0 && $new_qty > $stock_qty) $new_qty = $stock_qty;
    $pdo->prepare('UPDATE bulk_cart SET quantity = ? WHERE id = ? LIMIT 1')
        ->execute([$new_qty, (int)$existing['id']]);
} else {
    $pdo->prepare('INSERT INTO bulk_cart (retailer_id, product_id, supplier_id, quantity) VALUES (?, ?, ?, ?)')
        ->execute([$retailer_id, $product_id, $supplier_id, $quantity]);
}

redirect(BASE_URL . '/cart/bulk.php?success=added');
