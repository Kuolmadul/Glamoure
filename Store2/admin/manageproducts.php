<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('admin');

$pdo        = get_pdo();
$page_title = 'Manage Products';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf       = (string)($_POST['csrf_token'] ?? '');
    $action     = (string)($_POST['action'] ?? '');
    $product_id = (int)($_POST['product_id'] ?? 0);

    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403); exit('Invalid request.');
    }

    if ($product_id > 0) {
        if ($action === 'approve') {
            $pdo->prepare("UPDATE products SET status='active' WHERE id=? LIMIT 1")->execute([$product_id]);
            set_flash('success', 'Product approved and is now live.');
        } elseif ($action === 'reject') {
            $pdo->prepare("UPDATE products SET status='rejected' WHERE id=? LIMIT 1")->execute([$product_id]);
            set_flash('success', 'Product rejected.');
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM products WHERE id=? LIMIT 1')->execute([$product_id]);
            set_flash('success', 'Product deleted.');
        }
    }
    redirect(BASE_URL . '/admin/manageproducts.php');
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$products = $pdo->query(
    "SELECT p.id, p.name, p.status, p.price, p.stock_qty, p.min_order_qty, p.image_path,
            s.name AS supplier_name, c.name AS category_name, p.created_at
     FROM products p
     JOIN users s ON s.id = p.supplier_id
     JOIN categories c ON c.id = p.category_id
     ORDER BY FIELD(p.status,'pending','active','rejected'), p.created_at DESC
     LIMIT 200"
)->fetchAll();

$statusColors = [
    'active'   => ['#10b981', 'Active'],
    'pending'  => ['#f59e0b', 'Pending'],
    'rejected' => ['#ef4444', 'Rejected'],
];

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Manage Products</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Approve, reject or delete supplier products</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/admin/dashboard.php">Back to Admin</a>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type']==='success'?'alert-success':'alert-error' ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <!-- Pending count alert -->
  <?php
    $pendingCount = count(array_filter($products, fn($p) => $p['status'] === 'pending'));
  ?>
  <?php if ($pendingCount > 0): ?>
    <div class="alert" style="margin-top:14px;border-color:rgba(245,158,11,.4);background:rgba(245,158,11,.08);color:#f59e0b">
      <i class="fa-solid fa-triangle-exclamation"></i> <?= $pendingCount ?> product<?= $pendingCount > 1 ? 's' : '' ?> awaiting approval
    </div>
  <?php endif; ?>

  <!-- Mobile cards -->
  <div id="mobileProducts" style="display:none;margin-top:14px">
    <?php if (empty($products)): ?>
      <div class="card" style="text-align:center;padding:30px;color:var(--muted);font-weight:900">No products yet.</div>
    <?php else: ?>
      <?php foreach ($products as $p):
        $pid    = (int)($p['id'] ?? 0);
        $status = (string)($p['status'] ?? 'pending');
        [$sc, $sl] = $statusColors[$status] ?? ['#888', ucfirst($status)];
        $imgPath = ltrim((string)($p['image_path'] ?? ''), '/');
        $imgUrl  = $imgPath !== '' ? '/Store2/' . $imgPath : '/Store2/assets/placeholder.png';
      ?>
      <div class="card" style="margin-bottom:10px">
        <div style="display:flex;gap:12px;align-items:flex-start">
          <img src="<?= html($imgUrl) ?>" alt="<?= html((string)$p['name']) ?>"
               style="width:60px;height:60px;border-radius:10px;object-fit:contain;background:#111;flex-shrink:0"
               onerror="this.src='/Store2/assets/placeholder.png'">
          <div style="flex:1;min-width:0">
            <div style="font-weight:900"><?= html((string)($p['name'] ?? '')) ?></div>
            <div style="font-size:12px;color:var(--muted);font-weight:900;margin-top:2px"><?= html((string)($p['supplier_name'] ?? '')) ?> · <?= html((string)($p['category_name'] ?? '')) ?></div>
            <div style="display:flex;gap:10px;align-items:center;margin-top:6px;flex-wrap:wrap">
              <span style="padding:2px 9px;border-radius:999px;font-size:11px;font-weight:900;background:<?= $sc ?>22;color:<?= $sc ?>;border:1px solid <?= $sc ?>44"><?= html($sl) ?></span>
              <span style="font-weight:900;color:var(--gold);font-size:13px">KES <?= html(number_format((float)($p['price']??0),2)) ?></span>
              <span style="color:var(--muted);font-weight:900;font-size:12px">Stock: <?= (int)($p['stock_qty']??0) ?></span>
            </div>
          </div>
        </div>
        <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap">
          <?php if ($status !== 'active'): ?>
            <form method="POST" style="flex:1">
              <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="approve">
              <input type="hidden" name="product_id" value="<?= html((string)$pid) ?>">
              <button class="btn btn-primary" type="submit" style="width:100%;padding:9px;font-size:13px">✓ Approve</button>
            </form>
          <?php endif; ?>
          <?php if ($status !== 'rejected'): ?>
            <form method="POST" style="flex:1">
              <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="reject">
              <input type="hidden" name="product_id" value="<?= html((string)$pid) ?>">
              <button class="btn" type="submit" style="width:100%;padding:9px;font-size:13px">Reject</button>
            </form>
          <?php endif; ?>
          <form method="POST" onsubmit="return confirm('Delete this product permanently?')">
            <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="product_id" value="<?= html((string)$pid) ?>">
            <button class="btn" type="submit" style="padding:9px 12px;font-size:13px;border-color:rgba(255,80,80,.5);color:rgba(255,80,80,.9)"><i class="fa-solid fa-trash"></i></button>
          </form>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Desktop table -->
  <div id="desktopProducts" style="margin-top:14px">
    <div class="card">
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Category</th>
              <th>Supplier</th>
              <th>Status</th>
              <th>Price</th>
              <th>Stock</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($products)): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--muted);font-weight:900;padding:24px">No products yet.</td></tr>
            <?php else: ?>
              <?php foreach ($products as $p):
                $pid    = (int)($p['id'] ?? 0);
                $status = (string)($p['status'] ?? 'pending');
                [$sc, $sl] = $statusColors[$status] ?? ['#888', ucfirst($status)];
              ?>
              <tr>
                <td>
                  <div style="font-weight:900"><?= html((string)($p['name'] ?? '')) ?></div>
                  <div style="color:var(--muted);font-weight:900;font-size:12px;margin-top:2px">Min qty: <?= (int)($p['min_order_qty']??1) ?></div>
                </td>
                <td><?= html((string)($p['category_name'] ?? '')) ?></td>
                <td><?= html((string)($p['supplier_name'] ?? '')) ?></td>
                <td>
                  <span style="padding:3px 10px;border-radius:999px;font-size:12px;font-weight:900;background:<?= $sc ?>22;color:<?= $sc ?>;border:1px solid <?= $sc ?>44">
                    <?= html($sl) ?>
                  </span>
                </td>
                <td style="color:var(--gold);font-weight:900">KES <?= html(number_format((float)($p['price']??0),2)) ?></td>
                <td style="font-weight:900"><?= (int)($p['stock_qty']??0) ?></td>
                <td>
                  <div style="display:flex;gap:6px;flex-wrap:wrap">
                    <?php if ($status !== 'active'): ?>
                      <form method="POST" style="margin:0">
                        <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="product_id" value="<?= html((string)$pid) ?>">
                        <button class="btn btn-primary" type="submit" style="padding:7px 12px;font-size:12px">✓ Approve</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($status !== 'rejected'): ?>
                      <form method="POST" style="margin:0">
                        <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="product_id" value="<?= html((string)$pid) ?>">
                        <button class="btn" type="submit" style="padding:7px 12px;font-size:12px">Reject</button>
                      </form>
                    <?php endif; ?>
                    <form method="POST" style="margin:0" onsubmit="return confirm('Delete this product?')">
                      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="product_id" value="<?= html((string)$pid) ?>">
                      <button class="btn" type="submit" style="padding:7px 12px;font-size:12px;border-color:rgba(255,80,80,.5);color:rgba(255,80,80,.9)"><i class="fa-solid fa-trash"></i> Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<script>
function checkScreen() {
  var mobile = window.innerWidth < 700;
  document.getElementById('mobileProducts').style.display  = mobile ? 'block' : 'none';
  document.getElementById('desktopProducts').style.display = mobile ? 'none'  : 'block';
}
checkScreen();
window.addEventListener('resize', checkScreen);
</script>

<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
