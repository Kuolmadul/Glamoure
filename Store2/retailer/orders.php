<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('retailer');

$pdo         = get_pdo();
$page_title  = 'My Orders';
$retailer_id = current_user_id();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$filter_status = (string)($_GET['status'] ?? 'all');
$allowed = ['all','pending','confirmed','shipped','delivered','cancelled'];
if (!in_array($filter_status, $allowed, true)) $filter_status = 'all';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf     = (string)($_POST['csrf_token'] ?? '');
    $action   = (string)($_POST['action'] ?? '');
    $order_id = (int)($_POST['order_id'] ?? 0);

    if (!empty($_SESSION['csrf_token']) && hash_equals((string)$_SESSION['csrf_token'], $csrf) && $order_id > 0) {
        if ($action === 'confirm_receipt') {
            $chk = $pdo->prepare("SELECT id FROM orders WHERE id=? AND retailer_id=? AND status='shipped' LIMIT 1");
            $chk->execute([$order_id, $retailer_id]);
            if ($chk->fetch()) {
                try {
                    $pdo->prepare(
                        "INSERT INTO delivery_tracking (order_id, status, retailer_confirmed, confirmed_at, updated_at)
                         VALUES (?, 'shipped', 1, NOW(), NOW())
                         ON DUPLICATE KEY UPDATE retailer_confirmed=1, confirmed_at=NOW(), updated_at=NOW()"
                    )->execute([$order_id]);
                } catch (Throwable $e) {}

                $sup = $pdo->prepare("SELECT supplier_id FROM orders WHERE id=? LIMIT 1");
                $sup->execute([$order_id]);
                $supRow = $sup->fetch();
                if ($supRow) {
                    try {
                        $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")
                            ->execute([(int)$supRow['supplier_id'], 'Retailer Confirmed Receipt <i class="fa-solid fa-circle-check" style="color:#10b981"></i>', 'Retailer confirmed receipt of order #' . $order_id . '. You can now mark it as delivered.']);
                    } catch (Throwable $e) {}
                }
                set_flash('success', 'Receipt confirmed! The supplier will now close the order.');
            }
        }
    }
    redirect(BASE_URL . '/retailer/orders.php?status=' . rawurlencode($filter_status));
}

$where  = 'o.retailer_id = ?';
$params = [$retailer_id];
if ($filter_status !== 'all') { $where .= ' AND o.status = ?'; $params[] = $filter_status; }

$stmt = $pdo->prepare(
    "SELECT o.id, o.created_at, o.total_amount, o.status, o.payment_status, o.supplier_id,
            s.name AS supplier_name, s.phone AS supplier_phone
     FROM orders o
     JOIN users s ON s.id = o.supplier_id
     WHERE {$where}
     ORDER BY o.created_at DESC LIMIT 200"
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$orderIds    = array_column($orders, 'id');
$trackingMap = [];
if (!empty($orderIds)) {
    try {
        $in  = implode(',', array_fill(0, count($orderIds), '?'));
        $trk = $pdo->prepare("SELECT * FROM delivery_tracking WHERE order_id IN ({$in})");
        $trk->execute($orderIds);
        foreach ($trk->fetchAll() as $t) $trackingMap[(int)$t['order_id']] = $t;
    } catch (Throwable $e) {}
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">My Orders</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Track your orders from purchase to delivery</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn" href="<?= html(BASE_URL) ?>/retailer/dashboard.php">Dashboard</a>
      <a class="btn btn-primary" href="<?= html(BASE_URL) ?>/products.php">Shop More</a>
    </div>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type']==='success'?'alert-success':'alert-error' ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <!-- Filter -->
  <div class="card" style="margin-top:16px">
    <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
      <div style="flex:1;min-width:160px">
        <label>Filter by Status</label>
        <select name="status">
          <?php foreach ($allowed as $s): ?>
            <option value="<?= html($s) ?>" <?= $filter_status===$s?'selected':'' ?>><?= html(ucfirst($s)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Apply</button>
    </form>
  </div>

  <!-- Orders list -->
  <div style="margin-top:14px;display:grid;gap:12px">
    <?php if (empty($orders)): ?>
      <div class="card" style="text-align:center;padding:40px">
        <div style="font-size:2.5rem;margin-bottom:12px"><i class="fa-solid fa-box"></i></div>
        <div style="font-weight:900;font-size:1.1rem">No orders yet</div>
        <div style="color:var(--muted);font-weight:900;margin-top:6px">Start shopping to place your first bulk order.</div>
        <a class="btn btn-primary" href="/Store2/products.php" style="margin-top:16px;display:inline-flex">Browse Products</a>
      </div>
    <?php else: ?>
      <?php foreach ($orders as $o):
        $oid     = (int)$o['id'];
        $status  = (string)$o['status'];
        $payment = (string)$o['payment_status'];
        $track   = $trackingMap[$oid] ?? null;

        $statusColors = ['pending'=>'#f59e0b','confirmed'=>'#3b82f6','shipped'=>'#8b5cf6','delivered'=>'#10b981','cancelled'=>'#ef4444'];
        $statusColor  = $statusColors[$status] ?? '#888';

        $alreadyConfirmed = !empty($track['retailer_confirmed']);
      ?>
      <div class="card">
        <!-- Header -->
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
          <div>
            <div style="font-weight:900;font-size:1.1rem">Order #<?= html((string)$oid) ?></div>
            <div style="margin-top:4px;color:var(--muted);font-weight:900">
              <i class="fa-solid fa-industry"></i> <?= html((string)$o['supplier_name']) ?>
              <?php if (!empty($o['supplier_phone'])): ?>
                · <a href="tel:<?= html((string)$o['supplier_phone']) ?>" style="color:var(--gold)"><i class="fa-solid fa-phone"></i> <?= html((string)$o['supplier_phone']) ?></a>
              <?php endif; ?>
            </div>
            <div style="margin-top:4px;font-size:12px;color:var(--muted);font-weight:900"><?= html(date('d M Y, H:i', strtotime((string)$o['created_at']))) ?></div>
          </div>
          <div style="text-align:right">
            <div style="font-size:1.3rem;font-weight:900;color:var(--gold)">KES <?= html(number_format((float)$o['total_amount'],2)) ?></div>
            <div style="margin-top:6px;display:flex;gap:8px;align-items:center;justify-content:flex-end;flex-wrap:wrap">
              <span style="padding:4px 12px;border-radius:999px;font-weight:900;font-size:12px;background:<?= html($statusColor) ?>22;color:<?= html($statusColor) ?>;border:1px solid <?= html($statusColor) ?>44"><?= html(ucfirst($status)) ?></span>
              <span style="font-size:12px;color:var(--muted);font-weight:900"><?= html(ucfirst($payment)) ?></span>
            </div>
          </div>
        </div>

        <!-- Progress Timeline -->
        <div style="margin-top:14px;display:flex;align-items:center;overflow-x:auto;padding-bottom:4px">
          <?php
            $steps      = ['pending','confirmed','shipped','delivered'];
            $currentIdx = array_search($status, $steps);
            if ($currentIdx === false) $currentIdx = -1;
          ?>
          <?php foreach ($steps as $i => $step): ?>
            <div style="display:flex;align-items:center;flex:1;min-width:60px">
              <div style="display:flex;flex-direction:column;align-items:center;flex-shrink:0">
                <div style="width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:900;flex-shrink:0;
                  <?= $i<=$currentIdx ? 'background:var(--gold);color:#000' : 'background:var(--line);color:var(--muted)' ?>">
                  <?= $i<=$currentIdx ? '✓' : ($i+1) ?>
                </div>
                <div style="margin-top:4px;font-size:10px;font-weight:900;text-align:center;white-space:nowrap;color:<?= $i<=$currentIdx?'var(--gold)':'var(--muted)' ?>;text-transform:uppercase;letter-spacing:.04em"><?= html(ucfirst($step)) ?></div>
              </div>
              <?php if ($i < count($steps)-1): ?>
                <div style="flex:1;height:2px;margin:0 4px;margin-bottom:18px;<?= $i<$currentIdx?'background:var(--gold)':'background:var(--line)' ?>"></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Status messages -->
        <?php if ($status === 'pending'): ?>
          <div style="margin-top:12px;padding:10px 14px;border-radius:12px;background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.3);font-size:13px;font-weight:900;color:#f59e0b">
            <i class="fa-solid fa-hourglass-half"></i> Waiting for supplier to approve your order...
          </div>

        <?php elseif ($status === 'confirmed'): ?>
          <div style="margin-top:12px;padding:10px 14px;border-radius:12px;background:rgba(59,130,246,.08);border:1px solid rgba(59,130,246,.3);font-size:13px;font-weight:900;color:#7eb3ff">
            <i class="fa-solid fa-circle-check" style="color:#10b981"></i> Order confirmed! Supplier is preparing your goods for shipment.
          </div>

        <?php elseif ($status === 'shipped'): ?>
          <div style="margin-top:12px;padding:14px;border:1px solid rgba(139,92,246,.4);border-radius:14px;background:rgba(139,92,246,.06)">
            <div style="font-weight:900;font-size:13px;color:#c084fc;margin-bottom:10px"><i class="fa-solid fa-truck"></i> Your Order is On the Way!</div>
            <?php if (!empty($track['delivery_person'])): ?>
              <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;flex-wrap:wrap">
                <div style="font-size:1.5rem"><i class="fa-solid fa-user"></i></div>
                <div>
                  <div style="font-weight:900">Delivery Person: <?= html((string)$track['delivery_person']) ?></div>
                  <?php if (!empty($track['delivery_phone'])): ?>
                    <a href="tel:<?= html((string)$track['delivery_phone']) ?>" style="color:var(--gold);font-weight:900;font-size:13px"><i class="fa-solid fa-phone"></i> Call: <?= html((string)$track['delivery_phone']) ?></a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>
            <?php if (!empty($track['pickup_location'])): ?>
              <div style="font-weight:900;margin-bottom:6px"><i class="fa-solid fa-location-dot"></i> Pickup at: <?= html((string)$track['pickup_location']) ?></div>
            <?php endif; ?>
            <?php if (!empty($track['tracking_notes'])): ?>
              <div style="color:var(--muted);font-weight:900;font-size:13px"><i class="fa-solid fa-circle-info"></i> <?= html((string)$track['tracking_notes']) ?></div>
            <?php endif; ?>
            <div style="font-size:12px;color:var(--muted);font-weight:900;margin-top:6px">Shipped: <?= html(date('d M Y', strtotime((string)($track['updated_at']??'now')))) ?></div>
          </div>

          <?php if (!$alreadyConfirmed): ?>
            <div style="margin-top:12px;padding:12px 14px;border-radius:12px;background:rgba(16,185,129,.06);border:1px solid rgba(16,185,129,.3)">
              <div style="font-weight:900;margin-bottom:8px;color:#4ade80">Have you received your goods?</div>
              <div style="color:var(--muted);font-weight:900;font-size:13px;margin-bottom:10px">Confirming receipt lets the supplier close the order and releases their payment.</div>
              <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="confirm_receipt">
                <input type="hidden" name="order_id" value="<?= html((string)$oid) ?>">
                <button class="btn btn-primary" type="submit" onclick="return confirm('Confirm that you have received all goods for Order #<?= $oid ?>?')" style="justify-content:center;width:100%;padding:13px">
                  <i class="fa-solid fa-circle-check" style="color:#10b981"></i> Yes, I Have Received My Goods
                </button>
              </form>
            </div>
          <?php else: ?>
            <div style="margin-top:12px;padding:10px 14px;border-radius:12px;background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.3);font-size:13px;font-weight:900;color:#4ade80">
              <i class="fa-solid fa-circle-check" style="color:#10b981"></i> You confirmed receipt on <?= html(date('d M Y', strtotime((string)($track['confirmed_at']??'now')))) ?>. The supplier is closing the order.
            </div>
          <?php endif; ?>

        <?php elseif ($status === 'delivered'): ?>
          <div style="margin-top:12px;padding:10px 14px;border-radius:12px;background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.3);font-size:13px;font-weight:900;color:#4ade80">
            <i class="fa-solid fa-champagne-glasses"></i> Order completed successfully! Thank you for shopping on GlamourStore.
          </div>
        <?php elseif ($status === 'cancelled'): ?>
          <div style="margin-top:12px;padding:10px 14px;border-radius:12px;background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.3);font-size:13px;font-weight:900;color:#f87171">
            <i class="fa-solid fa-circle-xmark" style="color:#dc3545"></i> This order was cancelled.
          </div>
        <?php endif; ?>

        <!-- Action buttons -->
        <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
          <?php if ($status === 'delivered'): ?>
            <a class="btn btn-primary" href="<?= html(BASE_URL) ?>/ratesupplier.php?supplier_id=<?= html((string)$o['supplier_id']) ?>&order_id=<?= html((string)$oid) ?>" style="padding:10px 14px;font-size:13px"><i class="fa-solid fa-star" style="color:#f59e0b"></i> Rate Supplier</a>
          <?php endif; ?>
          <?php if (in_array($status, ['delivered','cancelled'])): ?>
            <a class="btn" href="<?= html(BASE_URL) ?>/cart/reorder.php?id=<?= html((string)$oid) ?>" style="padding:10px 14px;font-size:13px" onclick="return confirm('Add these items back to your bulk cart?')"><i class="fa-solid fa-rotate"></i> Reorder</a>
          <?php endif; ?>
          <?php if ($status === 'shipped' && !$alreadyConfirmed && !empty($track['delivery_phone'])): ?>
            <a class="btn" href="tel:<?= html((string)$track['delivery_phone']) ?>" style="padding:10px 14px;font-size:13px"><i class="fa-solid fa-phone"></i> Call Delivery</a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>