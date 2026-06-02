<?php
/**
 * Order Detail - View and manage order status
 */
require_once '../include/db_connect.php';
require_once '../config.php';
require_once '../include/helpers.php'; // Added to use current_user_id()

$conn = get_db_connection();
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$user_id = current_user_id();

if ($order_id <= 0) {
    header('Location: ../saved_orders.php?error=invalid');
    exit;
}

// Get order details
$stmt = $conn->prepare("
    SELECT bo.*, s.company_name, s.phone as supplier_phone, s.address as supplier_address
    FROM bulk_orders bo
    JOIN suppliers s ON bo.supplier_id = s.id
    WHERE bo.id = ? AND bo.user_id = ?
");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    header('Location: ../saved_orders.php?error=notfound');
    exit;
}

// Get order items
$stmt = $conn->prepare("
    SELECT boi.*, p.name, p.image, p.category
    FROM bulk_order_items boi
    JOIN products p ON boi.product_id = p.id
    WHERE boi.bulk_order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

// Status progression: Pending → Confirmed → Processing → Shipped → Delivered
$status_flow = ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered'];
$current_index = array_search($order['status'], $status_flow);
if ($current_index === false) $current_index = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo $order_id; ?> - B2B Wholesale</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .hero { 
            background: linear-gradient(135deg, #1e3a5f 0%, #2d5a87 100%); 
            color: white; text-align: center; padding: 40px 20px; 
        }
        .hero h1 { font-size: 2em; margin-bottom: 10px; }
        
        .status-tracker {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin: 30px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .status-steps {
            display: flex;
            justify-content: space-between;
            position: relative;
        }
        
        .status-steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 10%;
            right: 10%;
            height: 4px;
            background: #e9ecef;
            z-index: 0;
        }
        
        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            z-index: 1;
            flex: 1;
        }
        
        .step-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2em;
            margin-bottom: 8px;
        }
        
        .step.active .step-icon {
            background: #28a745;
            color: white;
        }
        
        .step.completed .step-icon {
            background: #28a745;
            color: white;
        }
        
        .step-label {
            font-size: 0.8em;
            font-weight: 600;
            text-align: center;
            color: #666;
        }
        
        .step.active .step-label {
            color: #28a745;
        }
        
        .order-info {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin: 20px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        .info-row:last-child { border-bottom: none; }
        .info-label { font-weight: 600; color: #666; }
        .info-value { color: #333; }
        
        .items-list {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            margin: 20px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .item-row {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            gap: 15px;
        }
        .item-row:last-child { border-bottom: none; }
        
        .item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .item-details { flex: 1; }
        .item-name { font-weight: 600; color: #333; }
        .item-meta { font-size: 0.85em; color: #666; }
        
        .item-price {
            font-weight: 700;
            color: #28a745;
        }
        
        .total-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 15px;
            margin: 20px 0;
            display: flex;
            justify-content: space-between;
            font-size: 1.3em;
            font-weight: 700;
        }
        
        .btn-container {
            display: flex;
            gap: 15px;
            margin: 30px 0;
        }
        
        .btn {
            flex: 1;
            padding: 15px 30px;
            border-radius: 25px;
            text-decoration: none;
            text-align: center;
            font-weight: 700;
            font-size: 1.1em;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary {
            background: #28a745;
            color: white;
        }
        .btn-primary:hover {
            background: #218838;
            transform: translateY(-2px);
        }
        
        .btn-outline {
            border: 2px solid #1e3a5f;
            color: #1e3a5f;
            background: white;
        }
        .btn-outline:hover {
            background: #1e3a5f;
            color: white;
        }
        
        .status-actions {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin: 20px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .status-actions h3 {
            margin-top: 0;
            color: #1e3a5f;
        }
        
        .confirm-btn {
            background: #28a745;
            color: white;
            padding: 15px 30px;
            border-radius: 25px;
            font-size: 1.1em;
            font-weight: 700;
            border: none;
            cursor: pointer;
            width: 100%;
        }
        .confirm-btn:hover {
            background: #218838;
        }
        
        .confirm-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
    </style>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="hero">
        <h1><i class="fa-solid fa-box"></i> Order #<?php echo $order_id; ?></h1>
        <p><?php echo htmlspecialchars($order['company_name']); ?></p>
    </div>
    
    <div class="container">
        <!-- Status Tracker -->
        <div class="status-tracker">
            <h3 style="text-align:center; margin-top:0;"><i class="fa-solid fa-location-dot"></i> Order Status</h3>
            <div class="status-steps">
                <?php 
                $statuses = [
                    ['Pending', '<i class="fa-solid fa-pen-to-square"></i>'],
                    ['Confirmed', '<i class="fa-solid fa-circle-check" style="color:#10b981"></i>'],
                    ['Processing', '<i class="fa-solid fa-box"></i>'],
                    ['Shipped', '<i class="fa-solid fa-truck"></i>'],
                    ['Delivered', '<i class="fa-solid fa-champagne-glasses"></i>']
                ];
                foreach ($statuses as $i => $s): 
                    $status_class = '';
                    if ($i < $current_index) $status_class = 'completed';
                    elseif ($i == $current_index) $status_class = 'active';
                ?>
                    <div class="step <?php echo $status_class; ?>">
                        <div class="step-icon"><?php echo $s[1]; ?></div>
                        <div class="step-label"><?php echo $s[0]; ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Current Status Display -->
        <div class="order-info">
            <div class="info-row">
                <span class="info-label">Status</span>
                <span class="info-value">
                    <?php if ($order['status'] == 'Delivered'): ?>
                        <span style="background:#28a745; color:white; padding:5px 15px; border-radius:15px;"><i class="fa-solid fa-circle-check" style="color:#10b981"></i> Delivered</span>
                    <?php elseif ($order['status'] == 'Cancelled'): ?>
                        <span style="background:#dc3545; color:white; padding:5px 15px; border-radius:15px;"><i class="fa-solid fa-circle-xmark" style="color:#dc3545"></i> Cancelled</span>
                    <?php else: ?>
                        <span style="background:#ffc107; color:#333; padding:5px 15px; border-radius:15px;"><i class="fa-solid fa-hourglass-half"></i> <?php echo htmlspecialchars($order['status']); ?></span>
                    <?php endif; ?>
                </span>
            </div>
            <div class="info-row">
                <span class="info-label"><i class="fa-solid fa-calendar"></i> Order Date</span>
                <span class="info-value"><?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label"><i class="fa-solid fa-industry"></i> Supplier</span>
                <span class="info-value"><?php echo htmlspecialchars($order['company_name']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label"><i class="fa-solid fa-location-dot"></i> Location</span>
                <span class="info-value"><?php echo htmlspecialchars($order['supplier_address']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label"><i class="fa-solid fa-mobile"></i> Contact</span>
                <span class="info-value"><?php echo htmlspecialchars($order['supplier_phone']); ?></span>
            </div>
        </div>
        
        <!-- Order Items -->
        <div class="items-list">
            <h3 style="padding:20px; margin:0; border-bottom:1px solid #eee;"><i class="fa-solid fa-box"></i> Order Items (<?php echo count($items); ?>)</h3>
            <?php foreach ($items as $item): ?>
                <div class="item-row">
                    <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="item-image">
                    <div class="item-details">
                        <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                        <div class="item-meta"><?php echo htmlspecialchars($item['category']); ?> • Qty: <?php echo $item['quantity']; ?></div>
                    </div>
                    <div class="item-price">KES <?php echo number_format($item['quantity'] * $item['unit_price']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Total -->
        <div class="total-section">
            <span>Total Amount:</span>
            <span style="color:#28a745;">KES <?php echo number_format($order['total_amount']); ?></span>
        </div>
        
        <!-- Customer Actions -->
        <?php if ($order['status'] == 'Shipped'): ?>
            <div class="status-actions">
                <h3><i class="fa-solid fa-box"></i> Confirm Delivery</h3>
                <p>Have you received this order? Click below to confirm.</p>
                <form method="post" action="confirm_delivery.php">
                    <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                    <button type="submit" class="confirm-btn"><i class="fa-solid fa-circle-check" style="color:#10b981"></i> Confirm Order Received</button>
                </form>
            </div>
        <?php endif; ?>
        
<!-- Action Buttons -->
        <div class="btn-container">
            <a href="../saved_orders.php" class="btn btn-outline">← Back</a>
            <a href="#" class="btn btn-outline" onclick="return showCustomConfirm('Are you sure you want to permanently delete Order #<?php echo $order_id ?>? This action cannot be undone.', '<?php echo BASE_URL ?>/cart/delete_order.php?order_id=<?php echo $order_id ?>', false)" style="border-color:#dc3545; color:#dc3545;"><i class="fa-solid fa-trash"></i> Delete</a>
            <a href="reorder.php?order_id=<?php echo $order_id; ?>" class="btn btn-primary"><i class="fa-solid fa-rotate"></i> Reorder</a>php echo $order_id ?>? This action cannot be undone.', '<?php echo BASE_URL ?>/cart/delete_order.php?order_id=<?php echo $order_id ?>', false)" style="border-color:#dc3545; color:#dc3545;"><i class="fa-solid fa-trash"></i> Delete</a>
            <a href="reorder.php?order_id=<?php echo $order_id; ?>" class="btn btn-primary"><i class="fa-solid fa-rotate"></i> Reorder</a>
        </div>
    </div>
    
<!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <button class="nav-btn" onclick="window.history.back()">
            <span class="icon"><i class="fa-solid fa-arrow-left"></i></span>
            <span>Back</span>
        </button>
        <button class="nav-btn" onclick="window.location.href='../index.php'">
            <span class="icon"><i class="fa-solid fa-house"></i></span>
            <span>Home</span>
        </button>
        <button class="nav-btn" onclick="window.location.href='../suppliers.php'">
            <span class="icon"><i class="fa-solid fa-industry"></i></span>
            <span>Suppliers</span>
        </button>
        <button class="nav-btn" onclick="window.location.href='bulk.php'">
            <span class="icon"><i class="fa-solid fa-box"></i></span>
            <span>Bulk Cart</span>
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
        .nav-btn:hover { background: #2563eb; }
        .nav-btn.active { background: #1d4ed8; }
    </style>
</body>
</html>
