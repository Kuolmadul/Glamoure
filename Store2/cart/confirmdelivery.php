<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('retailer');

$pdo = get_pdo();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/retailer/orders.php');
}

$csrf     = (string)($_POST['csrf_token'] ?? '');
$order_id = (int)($_POST['order_id'] ?? 0);

if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    exit('Invalid request.');
}

$retailer_id = current_user_id();
if ($order_id <= 0) {
    flash('error', 'Invalid order.');
    redirect(BASE_URL . '/retailer/orders.php');
}

// Ensure retailer owns the order and it's shipped
$stmt = $pdo->prepare('SELECT id, status FROM orders WHERE id = ? AND retailer_id = ? LIMIT 1');
$stmt->execute([$order_id, $retailer_id]);
$row = $stmt->fetch();

if (!$row) {
    flash('error', 'Order not found.');
    redirect(BASE_URL . '/retailer/orders.php');
}

if ((string)$row['status'] !== 'shipped') {
    flash('error', 'You can only confirm delivery of a shipped order.');
    redirect(BASE_URL . '/retailer/orders.php');
}

try {
    $pdo->beginTransaction();

    // Mark order as delivered
    $pdo->prepare("UPDATE orders SET status = 'delivered' WHERE id = ? AND retailer_id = ? LIMIT 1")
        ->execute([$order_id, $retailer_id]);

    // Update delivery tracking — set retailer_confirmed flag
    $pdo->prepare(
        "INSERT INTO delivery_tracking (order_id, status, retailer_confirmed, confirmed_at, updated_at)
         VALUES (?, 'delivered', 1, NOW(), NOW())
         ON DUPLICATE KEY UPDATE 
           status = 'delivered', retailer_confirmed = 1, confirmed_at = NOW(), updated_at = NOW()"
    )->execute([$order_id]);

    // Notify supplier
    $supplierRow = $pdo->prepare('SELECT supplier_id FROM orders WHERE id = ? LIMIT 1');
    $supplierRow->execute([$order_id]);
    $supplier = $supplierRow->fetch();
    if ($supplier) {
        try {
            $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)')
                ->execute([(int)$supplier['supplier_id'], 'Delivery Confirmed <i class="fa-solid fa-circle-check" style="color:#10b981"></i>', 'Retailer has confirmed receipt of order #' . $order_id . '.']);
        } catch (Throwable $e) {}
    }

    $pdo->commit();
    flash('success', 'Delivery confirmed successfully!');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', 'Could not confirm delivery. Please try again.');
}

redirect(BASE_URL . '/retailer/orders.php');