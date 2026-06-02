<?php
require_once __DIR__ . '/helpers.php';

function get_bulk_cart(PDO $pdo, int $retailer_id): array {
    $stmt = $pdo->prepare('SELECT bc.id, bc.product_id, bc.quantity, bc.supplier_id,
        p.name, p.image_path, p.price, p.min_order_qty, p.stock_qty,
        s.name AS supplier_name
      FROM bulk_cart bc
      JOIN products p ON p.id = bc.product_id
      JOIN users s ON s.id = bc.supplier_id
      WHERE bc.retailer_id = ?');
    $stmt->execute([$retailer_id]);
    return $stmt->fetchAll();
}

function get_bulk_cart_total(PDO $pdo, int $retailer_id): float {
    $stmt = $pdo->prepare('SELECT SUM(bc.quantity * p.price) AS total
        FROM bulk_cart bc
        JOIN products p ON p.id = bc.product_id
        WHERE bc.retailer_id = ?');
    $stmt->execute([$retailer_id]);
    $row = $stmt->fetch();
    return (float)($row['total'] ?? 0);
}

function get_bulk_cart_count(PDO $pdo, int $retailer_id): int {
    $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM bulk_cart WHERE retailer_id = ?');
    $stmt->execute([$retailer_id]);
    $row = $stmt->fetch();
    return (int)($row['c'] ?? 0);
}

function clear_bulk_cart(PDO $pdo, int $retailer_id): void {
    $stmt = $pdo->prepare('DELETE FROM bulk_cart WHERE retailer_id = ?');
    $stmt->execute([$retailer_id]);
}

