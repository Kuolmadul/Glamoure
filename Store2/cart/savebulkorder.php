<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/authcheck.php';
require_once __DIR__ . '/../include/rolecheck.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('retailer');

$pdo = get_pdo();
$page_title = 'Save Bulk Order';
$retailer_id = current_user_id();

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

$order_name = trim((string)($_POST['order_name'] ?? ''));
if ($order_name === '') {
    flash('error', 'Order name is required.');
    redirect(BASE_URL . '/cart/bulk.php');
}

$itemsStmt = $pdo->prepare(
    "SELECT bc.product_id, bc.supplier_id, bc.quantity,
            p.name, p.price, p.image_path
       FROM bulk_cart bc
       JOIN products p ON p.id = bc.product_id
      WHERE bc.retailer_id = ?
      ORDER BY bc.added_at DESC"
);
$itemsStmt->execute([$retailer_id]);
$items = $itemsStmt->fetchAll();

if (empty($items)) {
    flash('error', 'Your bulk cart is empty.');
    redirect(BASE_URL . '/cart/bulk.php');
}

$payload = [];
$total = 0.0;
foreach ($items as $it) {
    $qty = (int)($it['quantity'] ?? 0);
    $price = (float)($it['price'] ?? 0);
    $subtotal = $qty * $price;
    $total += $subtotal;

    $payload[] = [
        'product_id' => (int)($it['product_id'] ?? 0),
        'supplier_id' => (int)($it['supplier_id'] ?? 0),
        'quantity' => $qty,
        'name' => (string)($it['name'] ?? ''),
        'unit_price' => $price,
        'subtotal' => $subtotal,
        'image_path' => $it['image_path'] ? (string)$it['image_path'] : null,
    ];
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO saved_orders (retailer_id, order_name, items_json, total_amount) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$retailer_id, $order_name, json_encode($payload, JSON_UNESCAPED_SLASHES), $total]);
    flash('success', 'Bulk order saved for later.');
    redirect(BASE_URL . '/savedorders.php');
} catch (Throwable $e) {
    flash('error', 'Could not save order.');
    redirect(BASE_URL . '/cart/bulk.php');
}

