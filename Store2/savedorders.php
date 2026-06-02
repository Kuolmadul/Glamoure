<?php
require_once __DIR__ . '/include/helpers.php';
require_role('retailer');

$pdo = get_pdo();
$rid = current_user_id();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $saveOrderId = (int)($_POST['saved_order_id'] ?? 0);
    if ($saveOrderId > 0) {
        $stmt = $pdo->prepare('SELECT items_json, total_amount, order_name FROM saved_orders WHERE id = ? AND retailer_id = ? LIMIT 1');
        $stmt->execute([$saveOrderId, $rid]);
        $row = $stmt->fetch();
        if ($row) {
            $items = json_decode((string)$row['items_json'], true);
            if (is_array($items)) {
                $pdo->beginTransaction();
                try {
                    $clear = $pdo->prepare('DELETE FROM bulk_cart WHERE retailer_id = ?');
                    $clear->execute([$rid]);

                    $ins = $pdo->prepare('INSERT INTO bulk_cart (retailer_id, product_id, supplier_id, quantity) VALUES (?, ?, ?, ?)');
                    foreach ($items as $it) {
                        $pid = (int)($it['product_id'] ?? 0);
                        $sid = (int)($it['supplier_id'] ?? 0);
                        $qty = (int)($it['quantity'] ?? 0);
                        if ($pid > 0 && $sid > 0 && $qty > 0) {
                            $ins->execute([$rid, $pid, $sid, $qty]);
                        }
                    }

                    $pdo->commit();
                    redirect(BASE_URL . '/cart/bulk.php');
                } catch (Throwable $e) {
                    $pdo->rollBack();
                }
            }
        }
    }
}

$saved = [];
try {
    $chk = $pdo->prepare("SELECT 1 FROM information_schema.TABLES WHERE table_schema='glamourstore' AND table_name='saved_orders' LIMIT 1");
    $chk->execute();
    $hasSaved = (bool)($chk->fetch()['1'] ?? $chk->fetchColumn());

    if ($hasSaved) {
        $stmt = $pdo->prepare('SELECT id, order_name, total_amount, created_at FROM saved_orders WHERE retailer_id = ? ORDER BY created_at DESC LIMIT 50');
        $stmt->execute([$rid]);
        $saved = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    $saved = [];
}


$page_title = 'Saved Orders';
require_once __DIR__ . '/include/header.php';
?>
<section class="page">
  <div style="padding-top:18px">
    <h1 style="font-size:clamp(1.6rem,3vw,2rem);font-weight:900;margin-bottom:12px">Saved Bulk Orders</h1>

    <?php if (!$saved): ?>
      <div class="alert alert-error">No saved orders yet.</div>
      <a class="btn btn-primary" href="<?= html(BASE_URL) ?>/cart/bulk.php">Go to Bulk Cart</a>
    <?php else: ?>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Order name</th><th>Total</th><th>Saved</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($saved as $o): ?>
            <tr>
              <td><?= html((string)$o['order_name']) ?></td>
              <td>KES <?= html(number_format((float)$o['total_amount'],2)) ?></td>
              <td><?= html((string)$o['created_at']) ?></td>
              <td>
                <form method="POST">
                  <input type="hidden" name="saved_order_id" value="<?= html((string)$o['id']) ?>">
                  <button class="btn" type="submit">Load Order</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body></html>

