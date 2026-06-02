<?php
/**
 * Product Requests - Request products not in catalog
 */
require_once 'include/db_connect.php';
require_once 'config.php';
require_once 'include/helpers.php'; // Added to use current_user_id()

$conn = get_db_connection();
$user_id = current_user_id();

// product_requests may not exist in older DBs
$hasProductRequests = false;
$chk = $conn->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='product_requests' LIMIT 1");
$chk->execute();
$chk->bind_result($d);
$hasProductRequests = (bool)$chk->fetch();
$chk->close();

$message = null;
$my_requests = [];

// Handle new request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($hasProductRequests) {
        $product_name = isset($_POST['product_name']) ? trim($_POST['product_name']) : '';
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';
        $target_price = isset($_POST['target_price']) ? floatval($_POST['target_price']) : null;
        $quantity_needed = isset($_POST['quantity_needed']) ? intval($_POST['quantity_needed']) : 0;

        if ($product_name && $quantity_needed) {
            $stmt = $conn->prepare("INSERT INTO product_requests (user_id, product_name, description, target_price, quantity_needed) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issdi", $user_id, $product_name, $description, $target_price, $quantity_needed);
            $stmt->execute();
            $stmt->close();
            $message = "Request submitted successfully!";
        }
    } else {
        $message = "Requests are not available yet (missing product_requests table).";
    }
}

// Get user's requests
if ($hasProductRequests) {
    $stmt = $conn->prepare("SELECT * FROM product_requests WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $my_requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Product Requests - B2B Wholesale Platform</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .hero { 
            background: linear-gradient(135deg, #6f42c1 0%, #8b5cf6 100%); 
            color: white; text-align: center; padding: 60px 20px; 
        }
        .hero h1 { font-size: 2.5em; margin-bottom: 10px; }
        .hero p { font-size: 1.2em; opacity: 0.9; }
        
        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin: 30px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .form-title {
            font-size: 1.5em;
            color: #1e3a5f;
            margin-bottom: 20px;
        }
        
        .form-group { margin-bottom: 20px; }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
        }
        .form-control:focus {
            outline: none;
            border-color: #8b5cf6;
        }
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        
        .btn-submit {
            width: 100%;
            padding: 15px;
            background: #8b5cf6;
            color: white;
            border: none;
            border-radius: 25px;
            font-size: 1.1em;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-submit:hover {
            background: #7c3aed;
            transform: translateY(-2px);
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .requests-list {
            margin-top: 40px;
        }
        
        .section-title {
            font-size: 1.5em;
            color: #1e3a5f;
            margin-bottom: 20px;
        }
        
        .request-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .request-name {
            font-weight: 700;
            font-size: 1.2em;
            color: #333;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85em;
            font-weight: 600;
        }
        .status-Open { background: #cce5ff; color: #004085; }
        .status-Quoted { background: #fff3cd; color: #856404; }
        .status-Ordered { background: #d4edda; color: #155724; }
        .status-Fulfilled { background: #d4edda; color: #28a745; }
        .status-Rejected { background: #f8d7da; color: #721c24; }
        
        .request-details {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            font-size: 0.95em;
            color: #666;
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
        <h1><i class="fa-solid fa-pen-to-square"></i> Product Requests</h1>
        <p>Request products you need but can't find in the catalog</p>
    </div>
    
    <div class="container">
        <?php if (isset($message)): ?>
            <div class="success-message">✓ <?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="form-card">
            <h2 class="form-title">Submit New Request</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Product Name *</label>
                    <input type="text" name="product_name" class="form-control" placeholder="e.g., Black Polo Shirts Size L" required>
                </div>
                
                <div class="form-group">
                    <label>Description / Specifications</label>
                    <textarea name="description" class="form-control" placeholder="Describe the product details, colors, sizes, material, etc."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Target Price (KES per unit)</label>
                    <input type="number" name="target_price" class="form-control" placeholder="e.g., 300">
                </div>
                
                <div class="form-group">
                    <label>Quantity Needed *</label>
                    <input type="number" name="quantity_needed" class="form-control" placeholder="Minimum 50" min="50" value="50" required>
                </div>
                
                <button type="submit" class="btn-submit">Submit Request</button>
            </form>
        </div>
        
        <div class="requests-list">
            <h2 class="section-title">My Requests (<?php echo count($my_requests); ?>)</h2>
            
            <?php if (empty($my_requests)): ?>
                <div class="empty-state">
                    <p>No requests yet. Submit your first request above!</p>
                </div>
            <?php else: ?>
                <?php foreach ($my_requests as $req): ?>
                    <div class="request-card">
                        <div class="request-header">
                            <span class="request-name"><?php echo htmlspecialchars($req['product_name']); ?></span>
                            <span class="status-badge status-<?php echo $req['status']; ?>"><?php echo $req['status']; ?></span>
                        </div>
                        
                        <div class="request-details">
                            <span><i class="fa-solid fa-box"></i> Qty: <?php echo number_format($req['quantity_needed']); ?></span>
                            <?php if ($req['target_price']): ?>
                                <span><i class="fa-solid fa-money-bill"></i> Target: KES <?php echo number_format($req['target_price']); ?></span>
                            <?php endif; ?>
                            <span><i class="fa-solid fa-calendar"></i> <?php echo date('M d, Y', strtotime($req['created_at'])); ?></span>
                        </div>
                        
                        <?php if ($req['description']): ?>
                            <p style="margin-top:10px;color:#666;"><?php echo htmlspecialchars($req['description']); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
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
        <button class="nav-btn" onclick="window.location.href='<?= BASE_URL ?>/cart/bulk.php'">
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
        .nav-btn:hover {
            background: #2563eb;
            transform: scale(1.08) translateY(-2px);
        }
        .nav-btn.active { background: #1d4ed8; }
    </style>
</body>
</html>
