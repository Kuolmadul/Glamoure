-- GlamourStore database schema (glamourstore)
-- Uses MySQL 8.x
-- MATCHES the PHP code: uses `status` ENUM, not `is_active`

CREATE DATABASE IF NOT EXISTS glamourstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE glamourstore;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS delivery_tracking;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS supplier_ratings;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS wishlist;
DROP TABLE IF EXISTS product_requests;
DROP TABLE IF EXISTS saved_orders;
DROP TABLE IF EXISTS bulk_cart;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. users
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','supplier','retailer') NOT NULL,
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  phone VARCHAR(25) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. categories
CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  description TEXT DEFAULT NULL
) ENGINE=InnoDB;

-- 3. products
CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  supplier_id INT NOT NULL,
  category_id INT NOT NULL,
  name VARCHAR(200) NOT NULL,
  description TEXT DEFAULT NULL,
  price DECIMAL(10,2) NOT NULL,
  min_order_qty INT NOT NULL DEFAULT 1,
  stock_qty INT NOT NULL DEFAULT 0,
  image_path VARCHAR(255) DEFAULT NULL,
  status ENUM('active','pending','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_supplier FOREIGN KEY (supplier_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
  INDEX idx_products_supplier_status (supplier_id, status)
) ENGINE=InnoDB;

-- 4. orders
CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  retailer_id INT NOT NULL,
  supplier_id INT NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('pending','confirmed','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  payment_status ENUM('unpaid','paid','failed') NOT NULL DEFAULT 'unpaid',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_retailer FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_orders_supplier FOREIGN KEY (supplier_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_orders_retailer_supplier (retailer_id, supplier_id)
) ENGINE=InnoDB;

-- 5. order_items
CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. bulk_cart
CREATE TABLE IF NOT EXISTS bulk_cart (
  id INT AUTO_INCREMENT PRIMARY KEY,
  retailer_id INT NOT NULL,
  product_id INT NOT NULL,
  supplier_id INT NOT NULL,
  quantity INT NOT NULL,
  added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bulk_cart_retailer FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_bulk_cart_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_bulk_cart_supplier FOREIGN KEY (supplier_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uniq_bulk_cart (retailer_id, product_id)
) ENGINE=InnoDB;

-- 7. payments
CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  mpesa_code VARCHAR(100) DEFAULT NULL,
  phone_number VARCHAR(25) DEFAULT NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('initiated','success','failed') NOT NULL DEFAULT 'initiated',
  callback_data JSON DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  INDEX idx_payments_order (order_id)
) ENGINE=InnoDB;

-- 8. supplier_ratings
CREATE TABLE IF NOT EXISTS supplier_ratings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  supplier_id INT NOT NULL,
  retailer_id INT NOT NULL,
  order_id INT DEFAULT NULL,
  rating INT NOT NULL,
  review_text TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ratings_supplier FOREIGN KEY (supplier_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ratings_retailer FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ratings_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
  INDEX idx_supplier_ratings_supplier (supplier_id)
) ENGINE=InnoDB;

-- 9. messages
CREATE TABLE IF NOT EXISTS messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sender_id INT NOT NULL,
  recipient_id INT NOT NULL,
  subject VARCHAR(200) DEFAULT NULL,
  body TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_recipient FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_messages_recipient_read (recipient_id, is_read)
) ENGINE=InnoDB;

-- 10. notifications
CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type VARCHAR(100) NOT NULL,
  message VARCHAR(255) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notifications_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- 11. saved_orders
CREATE TABLE IF NOT EXISTS saved_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  retailer_id INT NOT NULL,
  order_name VARCHAR(200) NOT NULL,
  items_json JSON NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_saved_orders_retailer FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 12. delivery_tracking
CREATE TABLE IF NOT EXISTS delivery_tracking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  status ENUM('pending','in_transit','delivered') NOT NULL DEFAULT 'pending',
  tracking_notes TEXT DEFAULT NULL,
  confirmed_at TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT fk_delivery_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  INDEX idx_delivery_order (order_id)
) ENGINE=InnoDB;

-- 13. wishlist
CREATE TABLE IF NOT EXISTS wishlist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  retailer_id INT NOT NULL,
  product_id INT NOT NULL,
  added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wishlist_retailer FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_wishlist_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uniq_wishlist (retailer_id, product_id)
) ENGINE=InnoDB;

-- 14. product_requests
CREATE TABLE IF NOT EXISTS product_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  retailer_id INT NOT NULL,
  product_name VARCHAR(200) NOT NULL,
  description TEXT DEFAULT NULL,
  status ENUM('open','fulfilled','closed') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_requests_retailer FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Sample categories
INSERT INTO categories (name, description) VALUES
  ('Dresses','Bulk dresses for wholesale orders'),
  ('Tops','Tops for wholesale fashion'),
  ('Bottoms','Wholesale bottoms and pants'),
  ('Outerwear','Jackets and outerwear'),
  ('Accessories','Fashion accessories'),
  ('Footwear','Wholesale footwear'),
  ('Bags','Wholesale bags'),
  ('Swimwear','Wholesale swimwear')
ON DUPLICATE KEY UPDATE name=name;

-- Default admin user (password: Admin@1234)
INSERT INTO users (name, email, password_hash, role, status, phone)
SELECT 'GlamourStore Admin','admin@glamourstore.com',
       '$2y$12$9p9k1Xq7ZyFqXrEwCwqTqO5rQ6G6wKcV4eGgX3h5YdWn5m8h5kzQO',
       'admin','active','0700000000'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email='admin@glamourstore.com');

SET FOREIGN_KEY_CHECKS = 1;
