<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/authcheck.php';

if (current_role() !== 'retailer') redirect(BASE_URL . '/index.php');

$pid = (int)($_POST['product_id'] ?? 0);
$qty = (int)($_POST['quantity'] ?? 0);
if ($pid <= 0 || $qty <= 0) redirect(BASE_URL . '/products.php');

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (!isset($_SESSION['cart'][$pid])) {
    $_SESSION['cart'][$pid] = 0;
}

$_SESSION['cart'][$pid] += $qty;
redirect(BASE_URL . '/cart/cart.php');

