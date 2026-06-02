<?php
/**
 * Saved Orders - Quick reordering for B2B
 */
require_once 'include/db_connect.php';
require_once 'config.php';
require_once 'include/helpers.php'; // Added to use current_user_id()

$conn = get_db_connection();
$user_id = current_user_id();

// Get saved orders (schema tolerant: bulk_orders may not exist)
$bulkOrdersExists = false;
$checkStmt = $conn->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'Store_db' AND TABLE_NAME = 'bulk_orders' LIMIT 1");
$checkStmt->execute();
$checkStmt->bind_result($dummy);
$bulkOrdersExists = (bool)$checkStmt->fetch();
$checkStmt->close();

if ($bulkOrdersExists) {
    $stmt = $conn->prepare("
        SELECT bo.*, s.company_name,
            COUNT(boi.id) as item_count
        FROM bulk_orders bo
        JOIN suppliers s ON bo.supplier_id = s.id
        LEFT JOIN bulk_order_items boi ON bo.id = boi.bulk_order_id
        WHERE bo.user_id = ?
        GROUP BY bo.id
        ORDER BY bo.created_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $saved_orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $saved_orders = [];
}

$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Saved Orders - B2B Wholesale Platform</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
    <style>
        .hero { 
            background: linear-gradient(135deg, #1e3a5f 0%, #2d5a87 100%); 
            color: white; text-align: center; padding: 60px 20px; 
        }
        .hero h1 { font-size: 2.5em; margin-bottom: 10px; }
        .hero p { font-size: 1.2em; opacity: 0.9; }
        
        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin: 30px 0;
        }
        
        .order-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
.order-name {
            font-size: 1.3em;
            font-weight: 700;
            color: #1e3a5f;
            margin: 0;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85em;
            font-weight: 600;
        }
        .status-badge.Pending { background: #fff3cd; color: #856404; }
        .status-badge.Confirmed { background: #d1ecf1; color: #0c5460; }
        .status-badge.Processing { background: #cce5ff; color: #004085; }
        .status-badge.Shipped { background: #d4edda; color: #155724; }
        .status-badge.Delivered { background: #d4edda; color: #28a745; }
        .status-badge.Cancelled { background: #f8d7da; color: #721c24; }
        
        .order-date {
            font-size: 0.85em;
            color: #666;
        }
        
        .supplier-name {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 15px 0;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .order-stats {
            display: flex;
            justify-content: space-between;
            margin: 15px 0;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .stat-item { text-align: center; }
        .stat-value { font-size: 1.3em; font-weight: 700; color: #1e3a5f; }
        .stat-label { font-size: 0.8em; color: #666; }
        
        .order-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn {
            flex: 1;
            padding: 12px 20px;
            border-radius: 25px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: #28a745;
            color: white;
        }
        .btn-primary:hover {
            background: #218838;
        }
        
        .btn-outline {
            border: 2px solid #dc3545;
            color: #dc3545;
        }
        .btn-outline:hover {
            background: #dc3545;
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
    </style>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="hero">
        <h1><i class="fa-solid fa-floppy-disk"></i> Saved Orders</h1>
        <p>Quick reordering - save orders and reorder with one click</p>
    </div>
    
    <div class="container">
        <?php if (empty($saved_orders)): ?>
            <div class="empty-state">
                <div style="font-size: 4em; margin-bottom: 20px;"><i class="fa-solid fa-floppy-disk"></i></div>
                <h2>No saved orders yet</h2>
                <p>Save your bulk orders from the cart to reorder quickly later</p>
                    <a href="<?= BASE_URL ?>/suppliers.php" class="btn btn-primary" style="display:inline-block; margin-top:20px;">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="orders-grid">
                <?php foreach ($saved_orders as $order): ?>
                    <div class="order-card">
<div class="order-header">
                            <h3 class="order-name">Order #<?php echo $order['id']; ?></h3>
                            <span class="status-badge"><?php echo htmlspecialchars($order['status']); ?></span>
                        </div>
                        
                        <div class="supplier-name">
                            <i class="fa-solid fa-industry"></i> <?php echo htmlspecialchars($order['company_name']); ?>
                        </div>
                        
                        <div class="order-date">
                            <i class="fa-solid fa-calendar"></i> Saved on: <?php echo date('M d, Y', strtotime($order['created_at'])); ?>
                        </div>
                        
                        <div class="order-stats">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $order['item_count']; ?></div>
                                <div class="stat-label">Items</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value">KES <?php echo number_format($order['total_amount']); ?></div>
                                <div class="stat-label">Total</div>
                            </div>
                        </div>
                        
<div class="order-actions">
                            <a href="<?= BASE_URL ?>/cart/order_detail.php?order_id=<?php echo $order['id']; ?>" class="btn btn-outline">View Details</a>
                            <a href="<?= BASE_URL ?>/cart/reorder.php?order_id=<?php echo $order['id']; ?>" class="btn btn-primary">Reorder</a>
                            <?php if ($order['status'] === 'Delivered'): ?>
                            <a href="<?= BASE_URL ?>/rate_supplier.php?order_id=<?php echo $order['id']; ?>" class="btn btn-outline" style="color:#FF9900;border-color:#FF9900"><i class="fa-solid fa-star" style="color:#f59e0b"></i> Rate</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

<!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <button class="nav-btn" onclick="window.history.back()">
            <span class="icon"><i class="fa-solid fa-arrow-left"></i></span>
            <span>Back</span>
        </button>
        <button class="nav-btn" onclick="window.location.href='<?= BASE_URL ?>/index.php'">
            <span class="icon"><i class="fa-solid fa-house"></i></span>
            <span>Home</span>
        </button>
        <button class="nav-btn" onclick="window.location.href='<?= BASE_URL ?>/suppliers.php'">
            <span class="icon"><i class="fa-solid fa-industry"></i></span>
            <span>Suppliers</span>
        </button>
        <button class="nav-btn active" onclick="window.location.href='<?= BASE_URL ?>/saved_orders.php'">
            <span class="icon"><i class="fa-solid fa-floppy-disk"></i></span>
            <span>Orders</span>
        </button>
    </nav>
    
    <style>
        body { padding-bottom: 90px; }
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #1f2937;
            padding: 12px 8px;
            z-index: 1001;
            display: flex;
            justify-content: space-around;
            align-items: center;
            box-shadow: 0 -4px 20px rgba(0,0,0,0.4);
        }
.nav-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            color: white;
            padding: 8px 12px;
            border-radius: 16px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            min-width: 65px;
            transition: all 0.3s ease;
            background: #3b82f6;
            border: none;
            cursor: pointer;
        }
        .nav-btn .icon { font-size: 20px; }
        .nav-btn:hover {
            background: #2563eb;
            transform: scale(1.08) translateY(-2px);
        }
        .nav-btn.active { background: #1d4ed8; }
    </style>
</body>
</html>
