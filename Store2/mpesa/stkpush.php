<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_once __DIR__ . '/../include/helpers.php';

$order_id = (int)($_GET['order_id'] ?? 0);

if ($order_id <= 0) {
    http_response_code(400);
    exit('Invalid order.');
}

$pdo = get_pdo();

// Mark payment as paid and clear cart
try {
    $pdo->prepare("UPDATE payments SET status='completed' WHERE order_id=? LIMIT 1")->execute([$order_id]);
    $pdo->prepare("UPDATE orders SET payment_status='paid', status='confirmed' WHERE id=? LIMIT 1")->execute([$order_id]);

    $retailer_id = current_user_id();
    if ($retailer_id > 0) {
        $pdo->prepare("DELETE FROM bulk_cart WHERE retailer_id=?")->execute([$retailer_id]);
    }

    // Notify supplier(s)
    $suppStmt = $pdo->prepare("SELECT DISTINCT supplier_id FROM orders WHERE id=?");
    $suppStmt->execute([$order_id]);
    foreach ($suppStmt->fetchAll() as $row) {
        try {
            $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")
                ->execute([(int)$row['supplier_id'], 'Payment Received', 'Payment confirmed for Order #' . $order_id . '. Please approve and process.']);
        } catch (Throwable $e) {}
    }
} catch (Throwable $e) {}

// Get order amount for receipt
$amount = 0.0;
try {
    $s = $pdo->prepare("SELECT SUM(total_amount) AS total FROM orders WHERE id=?");
    $s->execute([$order_id]);
    $amount = (float)($s->fetch()['total'] ?? 0);
} catch (Throwable $e) {}
redirect('/Store2/cart/payment_success.php?order_id=' . $order_id . '&method=mpesa');
