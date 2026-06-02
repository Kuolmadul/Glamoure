-- ============================================================
-- B2B Clothing Platform - Complete Database Schema
-- Store_db | Run once after existing create_database.sql
-- ============================================================

USE glamourstore;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- USERS & AUTH
-- ============================================================
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('retailer','supplier','admin') DEFAULT 'retailer',
    is_verified BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    county VARCHAR(100) DEFAULT NULL,
    profile_photo VARCHAR(255) DEFAULT NULL,
    reset_token VARCHAR(100) DEFAULT NULL,
    reset_token_expires DATETIME DEFAULT NULL,
    last_login DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Insert demo users
INSERT INTO users (name, email, phone, password_hash, role, is_verified, is_active, county) VALUES
('Demo Admin', 'admin@store.co.ke', '0700000000', '$2y$12$examplehashadmin', 'admin', TRUE, TRUE, 'Nairobi'),
('Demo Supplier', 'supplier@store.co.ke', '0700000001', '$2y$12$examplehashsupp', 'supplier', TRUE, TRUE, 'Nairobi'),
('Demo Retailer', 'retailer@store.co.ke', '0700000002', '$2y$12$examplehashret', 'retailer', TRUE, TRUE, 'Nairobi');

-- ============================================================
-- SUPPLIERS (extended profile)
-- ============================================================
DROP TABLE IF EXISTS supplier_profiles;
CREATE TABLE supplier_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    company_name VARCHAR(200) NOT NULL,
    business_reg_no VARCHAR(100) DEFAULT NULL,
    kra_pin VARCHAR(50) DEFAULT NULL,
    address TEXT,
    county VARCHAR(100),
    description TEXT,
    logo VARCHAR(255) DEFAULT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(20),
    email VARCHAR(150),
    whatsapp VARCHAR(20),
    rating DECIMAL(3,2) DEFAULT 0.00,
    total_reviews INT DEFAULT 0,
    min_order_value DECIMAL(10,2) DEFAULT 0,
    is_verified BOOLEAN DEFAULT FALSE,
    verification_doc VARCHAR(255) DEFAULT NULL,
    tier ENUM('bronze','silver','gold','platinum') DEFAULT 'bronze',
    fulfilment_rate DECIMAL(5,2) DEFAULT 100.00,
    avg_response_hours INT DEFAULT 24,
    bank_name VARCHAR(100) DEFAULT NULL,
    bank_account VARCHAR(50) DEFAULT NULL,
    mpesa_till VARCHAR(20) DEFAULT NULL,
    mpesa_paybill VARCHAR(20) DEFAULT NULL,
    platform_commission DECIMAL(4,2) DEFAULT 5.00,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- RETAILER PROFILES
-- ============================================================
DROP TABLE IF EXISTS retailer_profiles;
CREATE TABLE retailer_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    shop_name VARCHAR(200) DEFAULT NULL,
    shop_type VARCHAR(100) DEFAULT NULL,
    county VARCHAR(100),
    town VARCHAR(100),
    address TEXT,
    kra_pin VARCHAR(50) DEFAULT NULL,
    credit_limit DECIMAL(10,2) DEFAULT 0,
    credit_score INT DEFAULT 50,
    loyalty_points INT DEFAULT 0,
    total_spent DECIMAL(12,2) DEFAULT 0,
    order_count INT DEFAULT 0,
    preferred_categories TEXT DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- PRODUCT VARIANTS (size/colour/material per SKU)
-- ============================================================
DROP TABLE IF EXISTS product_variants;
CREATE TABLE product_variants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    size VARCHAR(20) DEFAULT NULL,
    colour VARCHAR(50) DEFAULT NULL,
    material VARCHAR(100) DEFAULT NULL,
    sku VARCHAR(100) DEFAULT NULL,
    stock INT DEFAULT 0,
    price_adjustment DECIMAL(8,2) DEFAULT 0,
    image VARCHAR(255) DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TIERED PRICING
-- ============================================================
DROP TABLE IF EXISTS price_tiers;
CREATE TABLE price_tiers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    supplier_id INT NOT NULL,
    min_qty INT NOT NULL,
    max_qty INT DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- FLASH SALES / PROMOTIONS
-- ============================================================
DROP TABLE IF EXISTS promotions;
CREATE TABLE promotions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    product_id INT DEFAULT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    discount_type ENUM('percent','fixed') DEFAULT 'percent',
    discount_value DECIMAL(8,2) NOT NULL,
    min_order_qty INT DEFAULT 1,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- RFQ - REQUEST FOR QUOTE
-- ============================================================
DROP TABLE IF EXISTS rfq_requests;
CREATE TABLE rfq_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    retailer_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(100) DEFAULT NULL,
    quantity_needed INT NOT NULL,
    target_price DECIMAL(10,2) DEFAULT NULL,
    deadline DATE DEFAULT NULL,
    status ENUM('open','responded','closed','cancelled') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

DROP TABLE IF EXISTS rfq_responses;
CREATE TABLE rfq_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rfq_id INT NOT NULL,
    supplier_id INT NOT NULL,
    product_id INT DEFAULT NULL,
    quoted_price DECIMAL(10,2) NOT NULL,
    available_qty INT NOT NULL,
    lead_time_days INT DEFAULT 1,
    notes TEXT,
    status ENUM('pending','accepted','rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rfq_id) REFERENCES rfq_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (supplier_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- GROUP BUYING
-- ============================================================
DROP TABLE IF EXISTS group_buys;
CREATE TABLE group_buys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    supplier_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    target_qty INT NOT NULL,
    current_qty INT DEFAULT 0,
    group_price DECIMAL(10,2) NOT NULL,
    regular_price DECIMAL(10,2) NOT NULL,
    deadline DATETIME NOT NULL,
    status ENUM('open','successful','failed','cancelled') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

DROP TABLE IF EXISTS group_buy_members;
CREATE TABLE group_buy_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_buy_id INT NOT NULL,
    retailer_id INT NOT NULL,
    quantity INT NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_member (group_buy_id, retailer_id),
    FOREIGN KEY (group_buy_id) REFERENCES group_buys(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- ORDERS (extended)
-- ============================================================
DROP TABLE IF EXISTS order_items;
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    variant_id INT DEFAULT NULL,
    supplier_id INT DEFAULT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- BULK ORDERS (supplier-specific orders)
-- ============================================================
DROP TABLE IF EXISTS bulk_orders;
CREATE TABLE IF NOT EXISTS bulk_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    supplier_id INT NOT NULL,
    status ENUM('draft','pending','confirmed','dispatched','delivered','cancelled','disputed') DEFAULT 'draft',
    total DECIMAL(10,2) DEFAULT 0,
    delivery_fee DECIMAL(8,2) DEFAULT 0,
    delivery_zone VARCHAR(100) DEFAULT NULL,
    delivery_county VARCHAR(100) DEFAULT NULL,
    delivery_address TEXT DEFAULT NULL,
    mpesa_receipt VARCHAR(50) DEFAULT NULL,
    payment_status ENUM('unpaid','partial','paid','refunded') DEFAULT 'unpaid',
    payment_method ENUM('mpesa','bank','cod','bnpl') DEFAULT 'mpesa',
    notes TEXT DEFAULT NULL,
    escrow_released BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

DROP TABLE IF EXISTS bulk_order_items;
CREATE TABLE IF NOT EXISTS bulk_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bulk_order_id INT NOT NULL,
    product_id INT NOT NULL,
    variant_id INT DEFAULT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (bulk_order_id) REFERENCES bulk_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- ESCROW
-- ============================================================
DROP TABLE IF EXISTS escrow_transactions;
CREATE TABLE escrow_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    order_type ENUM('regular','bulk') DEFAULT 'bulk',
    retailer_id INT NOT NULL,
    supplier_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('held','released','refunded','disputed') DEFAULT 'held',
    mpesa_receipt VARCHAR(50) DEFAULT NULL,
    held_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    released_at DATETIME DEFAULT NULL,
    release_reason VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- ============================================================
-- DISPUTES
-- ============================================================
DROP TABLE IF EXISTS disputes;
CREATE TABLE disputes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    order_type ENUM('regular','bulk') DEFAULT 'bulk',
    raised_by INT NOT NULL,
    against_user INT NOT NULL,
    reason ENUM('not_delivered','wrong_items','damaged','quality_issue','other') NOT NULL,
    description TEXT NOT NULL,
    evidence_photo VARCHAR(255) DEFAULT NULL,
    status ENUM('open','under_review','resolved_retailer','resolved_supplier','closed') DEFAULT 'open',
    admin_notes TEXT DEFAULT NULL,
    resolved_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (raised_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ============================================================
-- REVIEWS & RATINGS
-- ============================================================
DROP TABLE IF EXISTS reviews;
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    retailer_id INT NOT NULL,
    order_id INT DEFAULT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    title VARCHAR(200) DEFAULT NULL,
    body TEXT,
    supplier_reply TEXT DEFAULT NULL,
    is_verified_purchase BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_review (supplier_id, retailer_id, order_id)
) ENGINE=InnoDB;

-- ============================================================
-- MESSAGING
-- ============================================================
DROP TABLE IF EXISTS conversations;
CREATE TABLE conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    retailer_id INT NOT NULL,
    supplier_id INT NOT NULL,
    last_message TEXT DEFAULT NULL,
    last_message_at DATETIME DEFAULT NULL,
    retailer_unread INT DEFAULT 0,
    supplier_unread INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_conversation (retailer_id, supplier_id)
) ENGINE=InnoDB;

DROP TABLE IF EXISTS messages;
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    sender_id INT NOT NULL,
    body TEXT NOT NULL,
    attachment VARCHAR(255) DEFAULT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- NOTIFICATIONS
-- ============================================================
DROP TABLE IF EXISTS notifications;
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(100) NOT NULL,
    title VARCHAR(200) NOT NULL,
    body TEXT,
    link VARCHAR(255) DEFAULT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- BUY LISTS (wishlists - named lists)
-- ============================================================
DROP TABLE IF EXISTS buy_lists;
CREATE TABLE IF NOT EXISTS buy_lists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    budget DECIMAL(10,2) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    is_shared BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

DROP TABLE IF EXISTS buy_list_items;
CREATE TABLE IF NOT EXISTS buy_list_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    buy_list_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    target_price DECIMAL(10,2) DEFAULT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_list_product (buy_list_id, product_id),
    FOREIGN KEY (buy_list_id) REFERENCES buy_lists(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- PRICE WATCH ALERTS
-- ============================================================
DROP TABLE IF EXISTS price_alerts;
CREATE TABLE price_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    target_price DECIMAL(10,2) NOT NULL,
    is_triggered BOOLEAN DEFAULT FALSE,
    triggered_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- SCHEDULED ORDERS
-- ============================================================
DROP TABLE IF EXISTS scheduled_orders;
CREATE TABLE scheduled_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    supplier_id INT NOT NULL,
    frequency ENUM('weekly','biweekly','monthly') NOT NULL,
    next_run DATE NOT NULL,
    last_run DATE DEFAULT NULL,
    items_json TEXT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- LOYALTY POINTS
-- ============================================================
DROP TABLE IF EXISTS loyalty_transactions;
CREATE TABLE loyalty_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    points INT NOT NULL,
    type ENUM('earned','redeemed','bonus','expired') DEFAULT 'earned',
    reference VARCHAR(100) DEFAULT NULL,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- DELIVERY ZONES
-- ============================================================
DROP TABLE IF EXISTS delivery_zones;
CREATE TABLE delivery_zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    county VARCHAR(100) NOT NULL,
    delivery_fee DECIMAL(8,2) NOT NULL,
    lead_time_days INT DEFAULT 1,
    courier_partner VARCHAR(100) DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- ============================================================
-- SUPPLIER FOLLOWERS
-- ============================================================
DROP TABLE IF EXISTS supplier_followers;
CREATE TABLE supplier_followers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    retailer_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_follow (supplier_id, retailer_id)
) ENGINE=InnoDB;

-- ============================================================
-- PAYOUTS (supplier earnings)
-- ============================================================
DROP TABLE IF EXISTS payout_requests;
CREATE TABLE payout_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    method ENUM('mpesa','bank') DEFAULT 'mpesa',
    account_ref VARCHAR(100) NOT NULL,
    status ENUM('pending','processing','paid','failed') DEFAULT 'pending',
    admin_notes TEXT DEFAULT NULL,
    processed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- PRODUCT REQUESTS (retailers request unlisted products)
-- ============================================================
DROP TABLE IF EXISTS product_requests;
CREATE TABLE IF NOT EXISTS product_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    description TEXT,
    target_price DECIMAL(10,2) DEFAULT NULL,
    quantity_needed INT DEFAULT 0,
    status ENUM('open','fulfilled','closed') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- bulk_cart table defined below with retailer_id column


-- ============================================================
-- WISHLIST (simple per-product wishlist for retailers)
-- ============================================================
CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    retailer_id INT NOT NULL,
    product_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist (retailer_id, product_id),
    FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- BULK CART with retailer_id column (app uses retailer_id not user_id)
-- ============================================================
CREATE TABLE IF NOT EXISTS bulk_cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    retailer_id INT NOT NULL,
    product_id INT NOT NULL,
    supplier_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_bulk_cart_r (retailer_id, product_id, supplier_id)
) ENGINE=InnoDB;


-- ============================================================
-- SUPPLIER RATINGS (for rate_supplier feature)
-- ============================================================
CREATE TABLE IF NOT EXISTS supplier_ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    retailer_id INT NOT NULL,
    order_id INT DEFAULT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    review_text TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_supplier_rating (supplier_id, retailer_id, order_id),
    FOREIGN KEY (supplier_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
SELECT 'Complete schema installed successfully' AS status;

-- ============================================================
-- REPORTS (user complaints, lawsuits, delivery issues)
-- ============================================================
CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT NOT NULL,
    reported_id INT DEFAULT NULL,
    report_type ENUM('sue','delivery','account','product','other') NOT NULL DEFAULT 'other',
    subject VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    status ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- ACCOUNT DELETION REQUESTS
-- ============================================================
CREATE TABLE IF NOT EXISTS account_deletion_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reason TEXT DEFAULT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- DELIVERY TRACKING (ensure exists with correct columns)
-- ============================================================
CREATE TABLE IF NOT EXISTS delivery_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    status VARCHAR(50) NOT NULL DEFAULT 'pending',
    delivery_person VARCHAR(150) DEFAULT NULL,
    pickup_location VARCHAR(255) DEFAULT NULL,
    tracking_notes TEXT DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;


-- ============================================================
-- NOTIFICATIONS - ensure is_read column exists
-- ============================================================
ALTER TABLE notifications ADD COLUMN IF NOT EXISTS is_read TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE notifications ADD COLUMN IF NOT EXISTS product_id INT DEFAULT NULL;
ALTER TABLE notifications ADD COLUMN IF NOT EXISTS title VARCHAR(255) DEFAULT NULL;

-- ============================================================
-- SUPPLIER PROFILES - ensure exists
-- ============================================================
CREATE TABLE IF NOT EXISTS supplier_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    company_name VARCHAR(200) NOT NULL DEFAULT '',
    business_reg_no VARCHAR(100) DEFAULT NULL,
    kra_pin VARCHAR(50) DEFAULT NULL,
    address TEXT,
    county VARCHAR(100) DEFAULT NULL,
    description TEXT,
    phone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    whatsapp VARCHAR(20) DEFAULT NULL,
    min_order_value DECIMAL(10,2) DEFAULT 0.00,
    is_verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- RETAILER PROFILES - ensure exists
-- ============================================================
CREATE TABLE IF NOT EXISTS retailer_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    shop_name VARCHAR(200) DEFAULT NULL,
    shop_type VARCHAR(100) DEFAULT NULL,
    county VARCHAR(100) DEFAULT NULL,
    town VARCHAR(100) DEFAULT NULL,
    address TEXT,
    kra_pin VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- USERS - ensure extra columns exist
-- ============================================================
ALTER TABLE users ADD COLUMN IF NOT EXISTS county VARCHAR(100) DEFAULT NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login DATETIME DEFAULT NULL;


-- ============================================================
-- RFQ responses - ensure delivery_days column exists
-- ============================================================
CREATE TABLE IF NOT EXISTS rfq_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rfq_id INT NOT NULL,
    supplier_id INT NOT NULL,
    quoted_price DECIMAL(10,2) NOT NULL,
    notes TEXT DEFAULT NULL,
    delivery_days INT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_rfq_supplier (rfq_id, supplier_id),
    FOREIGN KEY (rfq_id) REFERENCES rfq_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (supplier_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- RFQ requests - ensure all columns exist
-- ============================================================
CREATE TABLE IF NOT EXISTS rfq_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    retailer_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(100) DEFAULT NULL,
    quantity_needed INT DEFAULT 0,
    budget_per_unit DECIMAL(10,2) DEFAULT NULL,
    deadline DATE DEFAULT NULL,
    status ENUM('open','closed','fulfilled') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SUPPLIER PROFILES tier column
-- ============================================================
ALTER TABLE supplier_profiles ADD COLUMN IF NOT EXISTS tier ENUM('bronze','silver','gold','platinum') DEFAULT 'bronze';

-- ============================================================
-- PAYMENTS table ensure exists
-- ============================================================
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    mpesa_code VARCHAR(100) DEFAULT NULL,
    phone_number VARCHAR(25) DEFAULT NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('initiated','completed','failed') NOT NULL DEFAULT 'initiated',
    callback_data TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Add delivery person phone and retailer delivery address to delivery_tracking
ALTER TABLE delivery_tracking ADD COLUMN IF NOT EXISTS delivery_phone VARCHAR(25) DEFAULT NULL;
ALTER TABLE delivery_tracking ADD COLUMN IF NOT EXISTS retailer_confirmed TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE delivery_tracking ADD COLUMN IF NOT EXISTS confirmed_at TIMESTAMP NULL DEFAULT NULL;

-- Add delivery_address to orders table
ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_address TEXT DEFAULT NULL;
