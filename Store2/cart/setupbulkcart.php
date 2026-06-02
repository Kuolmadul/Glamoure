<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/authcheck.php';
require_once __DIR__ . '/../include/rolecheck.php';
require_once __DIR__ . '/../include/dbconnect.php';

// Utility script. Spec: creates bulk_cart table if not exists.
// Protected: retailer login only (safe), but it’s just DDL.
require_role('retailer');

$pdo = get_pdo();

$sql = "
CREATE TABLE IF NOT EXISTS bulk_cart (
  id INT AUTO_INCREMENT PRIMARY KEY,
  retailer_id INT NOT NULL,
  product_id INT NOT NULL,
  supplier_id INT NOT NULL,
  quantity INT NOT NULL,
  added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_bulk_cart (retailer_id, product_id),
  CONSTRAINT fk_bulk_cart_retailer FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_bulk_cart_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_bulk_cart_supplier FOREIGN KEY (supplier_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB
";

$pdo->exec($sql);

flash('success', 'Bulk cart table is ready.');
redirect(BASE_URL . '/cart/bulk.php');

