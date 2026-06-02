<?php
/**
 * Shared helpers for bulk cart/order flows.
 * Kept schema-tolerant to avoid breaking different DB versions.
 */

// helpers.php manages session startup (lifetime settings must be set before session_start)
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db_connect.php';

function get_current_user_id(): int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
}

function bulk_cart_tables_exist(mysqli $conn): bool {
    $hasBulkCart = false;
    $chk = $conn->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='bulk_cart' LIMIT 1");
    $chk->execute();
    $chk->bind_result($dummy);
    $hasBulkCart = (bool)$chk->fetch();
    $chk->close();

    $hasSupplierProducts = false;
    $chk2 = $conn->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='supplier_products' LIMIT 1");
    $chk2->execute();
    $chk2->bind_result($dummy2);
    $hasSupplierProducts = (bool)$chk2->fetch();
    $chk2->close();

    return $hasBulkCart && $hasSupplierProducts;
}

function products_category_expression(mysqli $conn): string {
    $checkCat = $conn->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='category' LIMIT 1");
    $checkCat->execute();
    $checkCat->bind_result($cd);
    $hasCategory = (bool)$checkCat->fetch();
    $checkCat->close();

    if ($hasCategory) {
        return 'p.category AS category';
    }

    return "CASE WHEN p.category_id IS NOT NULL THEN CONCAT('Category ', p.category_id) ELSE 'Uncategorized' END AS category";
}

function bulk_cart_load_items(mysqli $conn, int $user_id): array {
    if ($user_id <= 0) return ['cart_items' => [], 'bySupplier' => [], 'total_items' => 0, 'total_amount' => 0];
    if (!bulk_cart_tables_exist($conn)) {
        return ['cart_items' => [], 'bySupplier' => [], 'total_items' => 0, 'total_amount' => 0];
    }

    $catExpr = products_category_expression($conn);

    $sql = "
        SELECT bc.id, bc.product_id, bc.quantity, bc.supplier_id,
               p.name, p.image, {$catExpr},
               sp.wholesale_price, sp.moq,
               s.company_name
        FROM bulk_cart bc
        JOIN products p ON bc.product_id = p.id
        JOIN supplier_products sp ON bc.product_id = sp.product_id AND bc.supplier_id = sp.supplier_id
        JOIN suppliers s ON bc.supplier_id = s.id
        WHERE bc.user_id = ?
        ORDER BY bc.supplier_id
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $bySupplier = [];
    foreach ($cart_items as $item) {
        $sid = (int)$item['supplier_id'];
        if (!isset($bySupplier[$sid])) {
            $bySupplier[$sid] = ['supplier_name' => $item['company_name'], 'items' => []];
        }
        $bySupplier[$sid]['items'][] = $item;
    }

    $total_items = 0;
    $total_amount = 0.0;
    foreach ($cart_items as $item) {
        $total_items += (int)$item['quantity'];
        $total_amount += (int)$item['quantity'] * (float)$item['wholesale_price'];
    }

    return ['cart_items' => $cart_items, 'bySupplier' => $bySupplier, 'total_items' => $total_items, 'total_amount' => $total_amount];
}

function bulk_cart_clear(mysqli $conn, int $user_id): void {
    if ($user_id <= 0) return;
    $stmt = $conn->prepare("DELETE FROM bulk_cart WHERE user_id = ?");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $stmt->close();
}

function bulk_orders_create_from_cart(mysqli $conn, int $user_id, string $status, float $delivery_fee = 0.0): int {
    // returns created bulk_orders.id
    if ($user_id <= 0) return 0;
    if (!bulk_cart_tables_exist($conn)) return 0;

    $sql = "
        SELECT bc.product_id, bc.quantity, bc.supplier_id, p.name,
               sp.wholesale_price
        FROM bulk_cart bc
        JOIN products p ON bc.product_id = p.id
        JOIN supplier_products sp ON bc.product_id = sp.product_id AND bc.supplier_id = sp.supplier_id
        WHERE bc.user_id = ?
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (empty($items)) return 0;

    $total = 0.0;
    foreach ($items as $it) {
        $total += (int)$it['quantity'] * (float)$it['wholesale_price'];
    }
    $total += (float)$delivery_fee;

    $supplier_id = (int)$items[0]['supplier_id'];

    $conn->begin_transaction();
    try {
        $ins = $conn->prepare("INSERT INTO bulk_orders (user_id, supplier_id, total_amount, status) VALUES (?, ?, ?, ?)");
        $ins->bind_param('iids', $user_id, $supplier_id, $total, $status);
        $ins->execute();
        $order_id = (int)$ins->insert_id;
        $ins->close();

        $insItem = $conn->prepare("INSERT INTO bulk_order_items (bulk_order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
        foreach ($items as $it) {
            $insItem->bind_param('iiid', $order_id, (int)$it['product_id'], (int)$it['quantity'], (float)$it['wholesale_price']);
            $insItem->execute();
        }
        $insItem->close();

        // Clear cart only when caller successfully creates order
        bulk_cart_clear($conn, $user_id);

        $conn->commit();
        return $order_id;
    } catch (Throwable $e) {
        $conn->rollback();
        return 0;
    }
}
