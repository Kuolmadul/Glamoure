<?php
require_once '../include/helpers.php';
require_once '../config.php';

// Ensure only admins can access this page
require_role('admin');

$conn = get_db_connection();
$page_title = 'Manage Bulk Orders';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    verify_csrf();
    $order_id = intval($_POST['order_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';

    $allowed_statuses = ['Pending', 'Paid', 'Confirmed', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

    if ($order_id > 0 && in_array($new_status, $allowed_statuses)) {
        $stmt = $conn->prepare("UPDATE bulk_orders SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $order_id);
        if ($stmt->execute()) {
            flash('success', "Order #$order_id status updated to $new_status.");
        } else {
            flash('error', "Failed to update order status.");
        }
        $stmt->close();
    }
    header('Location: ' . BASE_URL . '/admin/manage-orders.php');
    exit;
}

// Fetch all orders with retailer and supplier details
$sql = "SELECT bo.*, u.name as customer_name, s.company_name as supplier_name 
        FROM bulk_orders bo
        JOIN users u ON bo.user_id = u.id
        JOIN suppliers s ON bo.supplier_id = s.id
        ORDER BY bo.created_at DESC";
$orders = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

include '../include/header.php';
?>

<div class="container">
    <div class="page-hero" style="background: #131921; border-radius: 15px;">
        <h1><i class="fa-solid fa-file-lines"></i> Order Management</h1>
        <p>Monitor and update status for all wholesale transactions.</p>
    </div>

    <?= get_flash() ?>

    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h3>Bulk Orders (<?= count($orders) ?>)</h3>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Date</th>
                    <th>Retailer</th>
                    <th>Supplier</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="8" style="text-align:center; padding:40px;">No bulk orders found in the system.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?= $o['id'] ?></td>
                        <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                        <td><?= htmlspecialchars($o['customer_name']) ?></td>
                        <td><?= htmlspecialchars($o['supplier_name']) ?></td>
                        <td><strong><?= kes((float)$o['total_amount']) ?></strong></td>
                        <td>
                            <form method="POST" style="display:flex; gap:5px; align-items:center;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <select name="status" onchange="this.form.submit()" style="padding:4px; font-size:12px; width:auto; border-radius:4px;">
                                    <?php 
                                    $statuses = ['Pending', 'Paid', 'Confirmed', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
                                    foreach ($statuses as $st): ?>
                                        <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td>
                            <span class="badge <?= ($o['payment_status'] ?? '') === 'paid' || $o['status'] === 'Paid' || $o['status'] === 'Delivered' ? 'badge-success' : 'badge-warning' ?>">
                                <?= ($o['payment_status'] ?? '') === 'paid' || $o['status'] === 'Paid' || $o['status'] === 'Delivered' ? 'Paid' : 'Unpaid' ?>
                            </span>
                            <?php if (!empty($o['mpesa_receipt'])): ?>
                                <div style="font-size:10px; color:#666; margin-top:3px; font-family:monospace;"><?= $o['mpesa_receipt'] ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= BASE_URL ?>/cart/order_detail.php?order_id=<?= $o['id'] ?>" class="btn btn-outline" style="padding: 5px 10px; font-size: 12px; border-width:1px;">Details</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php $conn->close(); ?>
</body>
</html>