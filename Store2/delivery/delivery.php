<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/authcheck.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_once __DIR__ . '/../include/rolecheck.php';

$pdo = get_pdo();
$page_title = 'Delivery Tracking';
$user_id = current_user_id();
$role = current_role();

// Update delivery confirmation (retailer confirms delivered)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    $action = (string)($_POST['action'] ?? '');
    $order_id = (int)($_POST['order_id'] ?? 0);

    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403);
        exit('Invalid request.');
    }

    if ($action === 'confirm_delivery' && $order_id > 0) {
        if ($role === 'retailer') {
            $stmt = $pdo->prepare('SELECT id FROM orders WHERE id = ? AND retailer_id = ? LIMIT 1');
            $stmt->execute([$order_id, $user_id]);
            if ($stmt->fetch()) {
                $stmt2 = $pdo->prepare('UPDATE delivery_tracking SET status = ?, confirmed_at = NOW() WHERE order_id = ?');
                $stmt2->execute(['delivered', $order_id]);

                $stmt3 = $pdo->prepare("UPDATE orders SET status = 'delivered' WHERE id = ? LIMIT 1");
                $stmt3->execute([$order_id]);

                flash('success', 'Delivery confirmed.');
            } else {
                flash('error', 'Order not found.');
            }
        } else {
            flash('error', 'Only retailers can confirm delivery.');
        }
    }

    redirect(BASE_URL . '/delivery/delivery.php');
}

$csrf_token = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

// Fetch orders depending on role
if ($role === 'supplier') {
    $stmt = $pdo->prepare("SELECT o.id, o.retailer_id, o.supplier_id, o.total_amount, o.status, o.payment_status, dt.status AS delivery_status,
        dt.confirmed_at
        FROM orders o
        LEFT JOIN delivery_tracking dt ON dt.order_id = o.id
        WHERE o.supplier_id = ? AND o.payment_status IN ('paid') AND o.status IN ('confirmed','shipped','pending')
        ORDER BY o.created_at DESC LIMIT 100");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT o.id, o.retailer_id, o.supplier_id, o.total_amount, o.status, o.payment_status, dt.status AS delivery_status,
        dt.confirmed_at
        FROM orders o
        LEFT JOIN delivery_tracking dt ON dt.order_id = o.id
        WHERE o.retailer_id = ? AND o.payment_status IN ('paid')
        ORDER BY o.created_at DESC LIMIT 100");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();
}

require_once __DIR__ . '/../include/header.php';
?>
<section style="padding-top:18px">
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
        <div>
            <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Delivery Tracking</h2>
            <div style="margin-top:6px;color:var(--muted);font-weight:900">Role: <?= html($role) ?></div>
        </div>
    </div>

    <div style="margin-top:16px" class="card">
        <div class="table-wrap"><table class="table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Delivery</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="5" style="text-align:center;color:var(--muted);font-weight:900">No orders found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($orders as $o): ?>
                    <?php
                        $oid = (int)($o['id'] ?? 0);
                        $total = (float)($o['total_amount'] ?? 0);
                        $status = (string)($o['status'] ?? '');
                        $delivery_status = (string)($o['delivery_status'] ?? ($o['delivery_status'] ?? 'pending'));
                    ?>
                    <tr>
                        <td><?= html((string)$oid) ?></td>
                        <td><?= html('KES ' . number_format($total, 2)) ?></td>
                        <td><?= html($status) ?></td>
                        <td><?= html($delivery_status ?: 'pending') ?></td>
                        <td>
                            <?php if ($role === 'retailer' && $delivery_status !== 'delivered' && $oid > 0): ?>
                                <form method="POST" style="margin:0">
                                    <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="confirm_delivery">
                                    <input type="hidden" name="order_id" value="<?= html((string)$oid) ?>">
                                    <button type="submit" class="btn btn-primary" style="padding:10px 14px">Confirm Delivery</button>
                                </form>
                            <?php else: ?>
                                <span style="color:var(--muted);font-weight:900;font-size:12px">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table></div>
    </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>

