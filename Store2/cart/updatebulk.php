<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/authcheck.php';
require_once __DIR__ . '/../include/rolecheck.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_once __DIR__ . '/../include/bulkcarthelpers.php';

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
$quantity = (int)($_POST['quantity'] ?? 0);
if ($product_id <= 0 || $quantity <= 0) {
    flash('error', 'Invalid update.');
    redirect(BASE_URL . '/cart/bulk.php');
}

$retailer_id = current_user_id();

// Determine supplier_id and validate product
$stmt = $pdo->prepare('SELECT supplier_id, min_order_qty, stock_qty, status FROM products WHERE id = ? AND status = ? LIMIT 1');
$stmt->execute([$product_id, 'active']);
$p = $stmt->fetch();
if (!$p) {
    flash('error', 'Product not available.');
    redirect(BASE_URL . '/cart/bulk.php');
}

$supplier_id = (int)($p['supplier_id'] ?? 0);
$minQty = (int)($p['min_order_qty'] ?? 1);
$stock = (int)($p['stock_qty'] ?? 0);

$finalQty = max($minQty, $quantity);
if ($finalQty > $stock) $finalQty = $stock;
if ($finalQty <= 0) {
    flash('error', 'Not enough stock for requested quantity.');
    redirect(BASE_URL . '/cart/bulk.php');
}

try {
    $pdo->beginTransaction();
    $up = $pdo->prepare(
        'UPDATE bulk_cart SET quantity = ?
         WHERE retailer_id = ? AND product_id = ? AND supplier_id = ?'
    );
    $up->execute([$finalQty, $retailer_id, $product_id, $supplier_id]);
    $pdo->commit();
    flash('success', 'Cart updated.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', 'Could not update cart.');
}

redirect(BASE_URL . '/cart/bulk.php');

