<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/authcheck.php';
require_once __DIR__ . '/../include/rolecheck.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('retailer');

$pdo = get_pdo();
$page_title = 'Reorder';

$past_order_id = (int)($_GET['id'] ?? 0);
if ($past_order_id <= 0) {
    flash('error', 'Invalid order.');
    redirect(BASE_URL . '/retailer/orders.php');
}

$retailer_id = current_user_id();

// Verify ownership
$ownStmt = $pdo->prepare('SELECT id FROM orders WHERE id = ? AND retailer_id = ? LIMIT 1');
$ownStmt->execute([$past_order_id, $retailer_id]);
if (!$ownStmt->fetch()) {
    flash('error', 'Order not found.');
    redirect(BASE_URL . '/retailer/orders.php');
}

// Clear current bulk cart (optional; to keep simple and predictable, replace cart)
try {
    $pdo->beginTransaction();

    $pdo->prepare('DELETE FROM bulk_cart WHERE retailer_id = ?')->execute([$retailer_id]);

    $itemsStmt = $pdo->prepare(
        "SELECT oi.product_id, oi.quantity, oi.unit_price, oi.total_price, o.supplier_id
           FROM order_items oi
           JOIN orders o ON o.id = oi.order_id
          WHERE oi.order_id = ?"
    );
    $itemsStmt->execute([$past_order_id]);
    $items = $itemsStmt->fetchAll();

    if (!empty($items)) {
        $up = $pdo->prepare(
            'INSERT INTO bulk_cart (retailer_id, product_id, supplier_id, quantity)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), supplier_id = VALUES(supplier_id)'
        );

        foreach ($items as $it) {
            $pid = (int)($it['product_id'] ?? 0);
            $qty = (int)($it['quantity'] ?? 0);
            $sid = (int)($it['supplier_id'] ?? 0);
            if ($pid <= 0 || $qty <= 0 || $sid <= 0) continue;

            // Validate product availability
            $pstmt = $pdo->prepare('SELECT id, stock_qty, min_order_qty, status FROM products WHERE id = ? AND status = ? LIMIT 1');
            $pstmt->execute([$pid, 'active']);
            $p = $pstmt->fetch();
            if (!$p) continue;

            $minQty = (int)($p['min_order_qty'] ?? 1);
            $stock = (int)($p['stock_qty'] ?? 0);
            $finalQty = $qty;
            if ($finalQty < $minQty) $finalQty = $minQty;
            if ($finalQty > $stock) $finalQty = $stock;
            if ($finalQty <= 0) continue;

            $up->execute([$retailer_id, $pid, $sid, $finalQty]);
        }
    }

    $pdo->commit();
    flash('success', 'Items copied to your bulk cart.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', 'Could not reorder.');
}

redirect(BASE_URL . '/cart/bulk.php');

