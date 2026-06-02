<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('supplier');

$pdo         = get_pdo();
$page_title  = 'Orders';
$supplier_id = current_user_id();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$filter  = (string)($_GET['status'] ?? 'all');
$allowed = ['all','pending','confirmed','shipped','delivered','cancelled'];
if (!in_array($filter, $allowed, true)) $filter = 'all';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf     = (string)($_POST['csrf_token'] ?? '');
    $action   = (string)($_POST['action'] ?? '');
    $order_id = (int)($_POST['order_id'] ?? 0);

    if (!empty($_SESSION['csrf_token']) && hash_equals((string)$_SESSION['csrf_token'], $csrf) && $order_id > 0) {

        if ($action === 'approve') {
            $pdo->prepare("UPDATE orders SET status='confirmed' WHERE id=? AND supplier_id=? LIMIT 1")->execute([$order_id, $supplier_id]);
            $rRow = $pdo->prepare('SELECT retailer_id FROM orders WHERE id=? LIMIT 1'); $rRow->execute([$order_id]); $r = $rRow->fetch();
            if ($r) {
                try { $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)')->execute([(int)$r['retailer_id'], 'Order Confirmed <i class="fa-solid fa-circle-check" style="color:#10b981"></i>', 'Your order #' . $order_id . ' has been confirmed by the supplier and is being prepared.']); } catch (Throwable $e) {}
            }
            set_flash('success', 'Order #' . $order_id . ' approved.');
        }

        elseif ($action === 'ship') {
            $delivery_person  = trim((string)($_POST['delivery_person'] ?? ''));
            $delivery_phone   = trim((string)($_POST['delivery_phone'] ?? ''));
            $pickup_location  = trim((string)($_POST['pickup_location'] ?? ''));
            $tracking_notes   = trim((string)($_POST['tracking_notes'] ?? ''));

            if ($delivery_person === '') {
                set_flash('error', 'Delivery person name is required.');
                redirect(BASE_URL . '/supplier/orders.php?status=' . rawurlencode($filter));
            }

            $pdo->prepare("UPDATE orders SET status='shipped' WHERE id=? AND supplier_id=? LIMIT 1")->execute([$order_id, $supplier_id]);

            try {
                $pdo->prepare(
                    "INSERT INTO delivery_tracking (order_id, status, delivery_person, delivery_phone, pickup_location, tracking_notes, updated_at)
                     VALUES (?, 'shipped', ?, ?, ?, ?, NOW())
                     ON DUPLICATE KEY UPDATE
                       status='shipped', delivery_person=VALUES(delivery_person), delivery_phone=VALUES(delivery_phone),
                       pickup_location=VALUES(pickup_location), tracking_notes=VALUES(tracking_notes), updated_at=NOW()"
                )->execute([$order_id, $delivery_person, $delivery_phone, $pickup_location, $tracking_notes]);
            } catch (Throwable $e) {}

            // Notify retailer with full delivery details
            $rRow = $pdo->prepare('SELECT retailer_id FROM orders WHERE id=? LIMIT 1'); $rRow->execute([$order_id]); $r = $rRow->fetch();
            if ($r) {
                $msg = 'Your order #' . $order_id . ' has been shipped! <i class="fa-solid fa-truck"></i>';
                if ($delivery_person) $msg .= ' Delivery by: ' . $delivery_person;
                if ($delivery_phone)  $msg .= ' (' . $delivery_phone . ')';
                if ($pickup_location) $msg .= '. Pickup at: ' . $pickup_location;
                try { $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)')->execute([(int)$r['retailer_id'], 'Order Shipped <i class="fa-solid fa-truck"></i>', $msg]); } catch (Throwable $e) {}
            }
            set_flash('success', 'Order #' . $order_id . ' marked as shipped.');
        }

        elseif ($action === 'deliver') {
            // Only mark delivered if retailer has confirmed receipt
            $pdo->prepare("UPDATE orders SET status='delivered', payment_status='paid' WHERE id=? AND supplier_id=? LIMIT 1")->execute([$order_id, $supplier_id]);
            try { $pdo->prepare("UPDATE payments SET status='completed' WHERE order_id=? LIMIT 1")->execute([$order_id]); } catch (Throwable $e) {}
            try { $pdo->prepare("INSERT INTO delivery_tracking (order_id, status, updated_at) VALUES (?,'delivered',NOW()) ON DUPLICATE KEY UPDATE status='delivered', updated_at=NOW()")->execute([$order_id]); } catch (Throwable $e) {}
            $rRow = $pdo->prepare('SELECT retailer_id FROM orders WHERE id=? LIMIT 1'); $rRow->execute([$order_id]); $r = $rRow->fetch();
            if ($r) {
                try { $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)')->execute([(int)$r['retailer_id'], 'Order Delivered <i class="fa-solid fa-circle-check" style="color:#10b981"></i>', 'Your order #' . $order_id . ' has been delivered. Please confirm receipt on your orders page.']); } catch (Throwable $e) {}
            }
            set_flash('success', 'Order #' . $order_id . ' marked as delivered.');
        }

        elseif ($action === 'cancel') {
            $pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND supplier_id=? AND status='pending' LIMIT 1")->execute([$order_id, $supplier_id]);
            set_flash('error', 'Order #' . $order_id . ' cancelled.');
        }
    }

    redirect(BASE_URL . '/supplier/orders.php?status=' . rawurlencode($filter));
}

$where  = 'o.supplier_id = ?';
$params = [$supplier_id];
if ($filter !== 'all') { $where .= ' AND o.status = ?'; $params[] = $filter; }

$stmt = $pdo->prepare(
    "SELECT o.id, o.created_at, o.total_amount, o.status, o.payment_status, o.retailer_id,
            o.delivery_address,
            r.name AS retailer_name, r.phone AS retailer_phone, r.county AS retailer_county,
            rp.address AS retailer_delivery_address, rp.town AS retailer_town
     FROM orders o
     JOIN users r ON r.id = o.retailer_id
     LEFT JOIN retailer_profiles rp ON rp.user_id = o.retailer_id
     WHERE {$where}
     ORDER BY o.created_at DESC LIMIT 200"
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Fetch delivery tracking for all orders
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
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Orders</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Approve, ship and deliver retailer orders</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/supplier/dashboard.php">Dashboard</a>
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
            <option value="<?= html($s) ?>" <?= $filter===$s?'selected':'' ?>><?= html(ucfirst($s)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn btn-primary" type="submit">Apply</button>
    </form>
  </div>

  <!-- Orders -->
  <div style="margin-top:14px;display:grid;gap:12px">
    <?php if (empty($orders)): ?>
      <div class="card" style="text-align:center;padding:30px;color:var(--muted);font-weight:900">No orders found.</div>
    <?php else: ?>
      <?php foreach ($orders as $o):
        $oid    = (int)$o['id'];
        $status = (string)$o['status'];
        $track  = $trackingMap[$oid] ?? null;
        $retailerAddress = !empty($o['retailer_delivery_address'])
            ? $o['retailer_delivery_address'] . (!empty($o['retailer_town']) ? ', ' . $o['retailer_town'] : '') . (!empty($o['retailer_county']) ? ', ' . $o['retailer_county'] : '')
            : (!empty($o['delivery_address']) ? $o['delivery_address'] : null);
      ?>
      <div class="card">
        <!-- Order header -->
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
          <div>
            <div style="font-weight:900;font-size:1.1rem">Order #<?= html((string)$oid) ?></div>
            <div style="margin-top:4px;color:var(--muted);font-weight:900">
              <i class="fa-solid fa-user"></i> <?= html((string)$o['retailer_name']) ?>
              <?php if (!empty($o['retailer_phone'])): ?>
                · <i class="fa-solid fa-phone"></i> <a href="tel:<?= html((string)$o['retailer_phone']) ?>" style="color:var(--gold)"><?= html((string)$o['retailer_phone']) ?></a>
              <?php endif; ?>
            </div>
            <?php if ($retailerAddress): ?>
              <div style="margin-top:4px;color:var(--muted);font-weight:900;font-size:13px"><i class="fa-solid fa-location-dot"></i> Deliver to: <?= html($retailerAddress) ?></div>
            <?php endif; ?>
            <div style="margin-top:4px;color:var(--muted);font-weight:900;font-size:12px"><?= html((string)$o['created_at']) ?></div>
          </div>
          <div style="text-align:right">
            <div style="font-size:1.3rem;font-weight:900;color:var(--gold)">KES <?= html(number_format((float)$o['total_amount'],2)) ?></div>
            <div style="margin-top:4px"><span class="badge <?= html($status) ?>"><?= html(ucfirst($status)) ?></span></div>
          </div>
        </div>

        <!-- Retailer confirmed receipt indicator -->
        <?php if (!empty($track['retailer_confirmed'])): ?>
          <div style="margin-top:10px;padding:8px 14px;border-radius:12px;background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);font-size:13px;font-weight:900;color:#4ade80">
            <i class="fa-solid fa-circle-check" style="color:#10b981"></i> Retailer confirmed receipt <?= !empty($track['confirmed_at']) ? '— ' . html(date('d M Y', strtotime((string)$track['confirmed_at']))) : '' ?>
          </div>
        <?php endif; ?>

        <!-- Actions -->
        <div style="margin-top:12px;display:flex;gap:10px;flex-wrap:wrap">

          <?php if ($status === 'pending'): ?>
            <form method="POST" style="display:inline">
              <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="approve">
              <input type="hidden" name="order_id" value="<?= html((string)$oid) ?>">
              <button class="btn btn-primary" type="submit">✓ Approve Order</button>
            </form>
            <form method="POST" style="display:inline" onsubmit="return confirm('Cancel this order?')">
              <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="cancel">
              <input type="hidden" name="order_id" value="<?= html((string)$oid) ?>">
              <button class="btn" type="submit" style="border-color:rgba(255,80,80,.5);color:rgba(255,80,80,.9)">Cancel</button>
            </form>

          <?php elseif ($status === 'confirmed'): ?>
            <details style="width:100%">
              <summary class="btn" style="cursor:pointer;list-style:none;display:inline-flex"><i class="fa-solid fa-box"></i> Ship This Order</summary>
              <form method="POST" style="margin-top:12px;display:grid;gap:10px;padding:14px;border:1px solid var(--line);border-radius:14px">
                <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="ship">
                <input type="hidden" name="order_id" value="<?= html((string)$oid) ?>">
                <div class="form-row">
                  <div>
                    <label>Delivery Person Name *</label>
                    <input type="text" name="delivery_person" placeholder="e.g. John Kamau" required value="<?= html((string)($track['delivery_person']??'')) ?>">
                  </div>
                  <div>
                    <label>Delivery Person Phone *</label>
                    <input type="text" name="delivery_phone" placeholder="e.g. 0712345678" required value="<?= html((string)($track['delivery_phone']??'')) ?>">
                  </div>
                </div>
                <div>
                  <label>Pickup Location (if retailer collects)</label>
                  <input type="text" name="pickup_location" placeholder="e.g. Nairobi CBD, Pick-up Point A" value="<?= html((string)($track['pickup_location']??'')) ?>">
                </div>
                <div>
                  <label>Tracking / Courier Notes</label>
                  <textarea name="tracking_notes" rows="2" placeholder="e.g. Dispatched via G4S — tracking #12345"><?= html((string)($track['tracking_notes']??'')) ?></textarea>
                </div>
                <?php if ($retailerAddress): ?>
                  <div style="padding:10px 14px;background:rgba(255,153,0,.08);border:1px solid rgba(255,153,0,.3);border-radius:10px;font-size:13px;font-weight:900">
                    <i class="fa-solid fa-location-dot"></i> Retailer delivery address: <?= html($retailerAddress) ?>
                  </div>
                <?php endif; ?>
                <button class="btn btn-primary" type="submit" style="justify-content:center"><i class="fa-solid fa-truck"></i> Confirm Shipment</button>
              </form>
            </details>

          <?php elseif ($status === 'shipped'): ?>
            <?php if (!empty($track)): ?>
              <div style="padding:12px 14px;border:1px solid var(--line);border-radius:14px;width:100%;font-size:13px">
                <div style="font-weight:900;color:var(--gold);margin-bottom:6px"><i class="fa-solid fa-truck"></i> Shipment Details</div>
                <?php if (!empty($track['delivery_person'])): ?><div style="font-weight:900;margin-bottom:3px"><i class="fa-solid fa-user"></i> <?= html((string)$track['delivery_person']) ?><?= !empty($track['delivery_phone'])?' · <i class="fa-solid fa-phone"></i> <a href="tel:'.html((string)$track['delivery_phone']).'" style="color:var(--gold)">'.html((string)$track['delivery_phone']).'</a>':'' ?></div><?php endif; ?>
                <?php if (!empty($track['pickup_location'])): ?><div style="font-weight:900;margin-bottom:3px"><i class="fa-solid fa-location-dot"></i> <?= html((string)$track['pickup_location']) ?></div><?php endif; ?>
                <?php if (!empty($track['tracking_notes'])): ?><div style="color:var(--muted);font-weight:900"><?= html((string)$track['tracking_notes']) ?></div><?php endif; ?>
              </div>
            <?php endif; ?>
            <?php if (!empty($track['retailer_confirmed'])): ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="deliver">
                <input type="hidden" name="order_id" value="<?= html((string)$oid) ?>">
                <button class="btn btn-primary" type="submit">✓ Mark as Delivered</button>
              </form>
            <?php else: ?>
              <div style="padding:8px 14px;border-radius:12px;background:rgba(255,153,0,.08);border:1px solid rgba(255,153,0,.3);font-size:13px;font-weight:900;color:var(--muted)">
                <i class="fa-solid fa-hourglass-half"></i> Waiting for retailer to confirm receipt...
              </div>
            <?php endif; ?>

          <?php else: ?>
            <span style="color:var(--muted);font-weight:900;font-size:13px">No actions available</span>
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
