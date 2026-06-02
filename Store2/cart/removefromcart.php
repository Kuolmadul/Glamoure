<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/authcheck.php';

if (current_role() !== 'retailer') redirect(BASE_URL . '/index.php');

$pid = (int)($_POST['product_id'] ?? 0);
if ($pid > 0 && isset($_SESSION['cart'][$pid])) {
    unset($_SESSION['cart'][$pid]);
}
redirect(BASE_URL . '/cart/cart.php');

