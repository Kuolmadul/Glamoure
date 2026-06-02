<?php
/**
 * Bulk Order - Redirect to supplier/products.php
 * This file handles the "Order Now" link from suppliers.php
 */
$supplier_id = isset($_GET['supplier_id']) ? intval($_GET['supplier_id']) : 0;

if ($supplier_id > 0) {
    // Redirect to supplier/products.php with the supplier_id
    header("Location: supplier/products.php?supplier_id=$supplier_id");
    exit;
} else {
    // Invalid supplier_id, redirect to suppliers list
    header('Location: suppliers.php?error=invalid');
    exit;
}
?>
