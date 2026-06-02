<?php
/**
 * Checkout Bulk - Place bulk order with M-Pesa payment
 */
require_once '../include/db_connect.php';

require_once '../config.php';
require_once '../include/bulk_cart_helpers.php';

$user_id = get_current_user_id();

if ($user_id <= 0) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}
$message = '';
$error = '';

// Get all items from bulk cart
$conn = get_db_connection();
$stmt = $conn->prepare("
    SELECT bc.id, bc.product_id, bc.quantity, bc.supplier_id, p.name, sp.wholesale_price
    FROM bulk_cart bc
    JOIN products p ON bc.product_id = p.id
    JOIN supplier_products sp ON bc.product_id = sp.product_id AND bc.supplier_id = sp.supplier_id
    WHERE bc.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (empty($items)) {
    header('Location: ' . BASE_URL . '/cart/bulk.php?error=empty');
    exit;
}

$total = 0;
foreach ($items as $item) {
    $total += $item['quantity'] * $item['wholesale_price'];
}

$delivery_fee = 50;
$grand_total = $total + $delivery_fee;

// Handle M-Pesa payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';

    if (!$phone) {
        $error = 'Please enter phone number';
    } else {
        // SECURITY/STABILITY: do NOT create the final order or clear cart here.
        // We create an internal payment request row (best-effort) tied to the user,
        // and only after mpesa/callback.php confirms success will we create/confirm orders.

        // Ensure payments table exists (schema-safe)
        $conn->query("CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            order_reference VARCHAR(100) NOT NULL,
            mpesa_transaction_id VARCHAR(100) DEFAULT NULL,
            phone VARCHAR(50) DEFAULT NULL,
            amount DECIMAL(10,2) NOT NULL DEFAULT 0,
            payment_status VARCHAR(30) NOT NULL DEFAULT 'initiated',
            provider VARCHAR(30) DEFAULT 'mpesa',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_mpesa_tx (mpesa_transaction_id)
        ) ENGINE=InnoDB");

        $order_reference = 'bulk_' . $user_id . '_' . time();

        $insPay = $conn->prepare("INSERT INTO payments (user_id, order_reference, mpesa_transaction_id, phone, amount, order_total, delivery_fee, cart_type, payment_status) VALUES (?, ?, NULL, ?, ?, ?, ?, 'bulk', 'initiated')");
        $insPay->bind_param("issddd", $user_id, $order_reference, $phone, $grand_total, $total, $delivery_fee);
        $insPay->execute();
        $payment_id = (int)$conn->insert_id;
        $insPay->close();

        // Call M-Pesa STK Push
        $ch = curl_init('http://localhost:8888/Store2/mpesa/stkpush.php');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'phone' => $phone,
                'amount' => $grand_total,
                'order_total' => $total,
                'delivery_fee' => $delivery_fee,
                'payment_reference' => $order_reference, // This is the order_reference for the payment, not the bulk_order ID yet
                'cart_type' => 'bulk', // Added cart_type
                'payment_id' => $payment_id
            ])
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);

        if (isset($data['success']) && $data['success']) {
            $message = 'STK Push sent! Check your phone and enter your M-Pesa PIN to complete payment.';
        } else {
            // Rollback payment initiated row to avoid orphan payments
            $conn->prepare("UPDATE payments SET payment_status='failed' WHERE id=?")->bind_param('i', $payment_id);
            $error = $data['error'] ?? 'Payment failed';
        }
    }
}


$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bulk Checkout - B2B Store</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .hero { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 50px 20px; text-align: center; }
        .hero h1 { font-size: 2em; margin-bottom: 10px; }
        .checkout-card { background: white; border-radius: 15px; padding: 30px; margin: 30px auto; max-width: 500px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .summary { background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px 0; }
        .summary-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee; }
        .summary-row.total { font-size: 1.3em; font-weight: bold; color: #28a745; border: none; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 8px; }
        .form-control { width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; font-size: 1em; }
        .form-control:focus { outline: none; border-color: #28a745; }
        .btn-submit { width: 100%; padding: 15px; background: #28a745; color: white; border: none; border-radius: 25px; font-size: 1.1em; font-weight: 700; cursor: pointer; }
        .btn-submit:hover { background: #218838; }
        .btn-back { display: block; text-align: center; margin-top: 15px; color: #666; text-decoration: none; }
        .alert-error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
    </style>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="hero">
        <h1><i class="fa-solid fa-box"></i> Bulk Order Checkout</h1>
        <p>Complete your wholesale order</p>
    </div>
    
    <div class="container">
        <div class="checkout-card">
            <?php if ($error): ?>
                <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($message): ?>
                <div class="alert-success"><?php echo htmlspecialchars($message); ?></div>
                <p><a href="../saved_orders.php">View your orders</a></p>
            <?php else: ?>
                <div class="summary">
                    <div class="summary-row"><span>Items Total</span><span>KES <?php echo number_format($total); ?></span></div>
                    <div class="summary-row"><span>Delivery Fee</span><span>KES <?php echo number_format($delivery_fee); ?></span></div>
                    <div class="summary-row total"><span>Grand Total</span><span>KES <?php echo number_format($grand_total); ?></span></div>
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label>M-Pesa Phone Number</label>
                        <input type="tel" name="phone" class="form-control" placeholder="07XXXXXXXX or 2547XXXXXXXX" required>
                    </div>
                    
                    <button type="submit" class="btn-submit">Pay with M-Pesa</button>
                </form>
                
                <a href="<?= BASE_URL ?>/cart/bulk.php" class="btn-back">← Back to Cart</a>
            <?php endif; ?>
        </div>
    </div>
    
<!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <button class="nav-btn" onclick="window.history.back()">
            <span class="icon"><i class="fa-solid fa-arrow-left"></i></span>
            <span>Back</span>
        </button>
        <a href="<?= BASE_URL ?>/index.php" class="nav-btn"><span class="icon"><i class="fa-solid fa-house"></i></span><span>Home</span></a>
        <a href="<?= BASE_URL ?>/cart/bulk.php" class="nav-btn active"><span class="icon"><i class="fa-solid fa-box"></i></span><span>Cart</span></a>
    </nav>
    
    <style>
        body { padding-bottom: 90px; }
        .bottom-nav { position: fixed; bottom: 0; left: 0; right: 0; background: #1f2937; padding: 12px 8px; z-index: 1001; display: flex; justify-content: space-around; }
        .nav-btn { display: flex; flex-direction: column; align-items: center; gap: 4px; color: white; padding: 8px 12px; border-radius: 16px; text-decoration: none; font-size: 11px; font-weight: 600; min-width: 65px; background: #3b82f6; }
        .nav-btn:hover { background: #2563eb; }
        .nav-btn.active { background: #1d4ed8; }
    </style>
</body>
</html>
