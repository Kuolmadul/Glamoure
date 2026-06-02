<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('supplier');

$pdo         = get_pdo();
$page_title  = 'My Products';
$supplier_id = current_user_id();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Handle POST actions (stock toggle, update stock qty)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (!empty($_SESSION['csrf_token']) && hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        $pid    = (int)($_POST['product_id'] ?? 0);
        $action = (string)($_POST['action'] ?? '');

        if ($pid > 0) {
            if ($action === 'toggle_stock') {
                // Get current status and toggle
                $cur = $pdo->prepare('SELECT status FROM products WHERE id = ? AND supplier_id = ? LIMIT 1');
                $cur->execute([$pid, $supplier_id]);
                $row = $cur->fetch();
                if ($row) {
                    $newStatus = ($row['status'] === 'active') ? 'out_of_stock' : 'active';
                    $pdo->prepare('UPDATE products SET status = ? WHERE id = ? AND supplier_id = ? LIMIT 1')->execute([$newStatus, $pid, $supplier_id]);
                    set_flash('success', 'Product status updated.');
                }
            } elseif ($action === 'update_stock') {
                $qty = (int)($_POST['stock_qty'] ?? 0);
                $pdo->prepare('UPDATE products SET stock_qty = ?, status = IF(? > 0, "active", "out_of_stock") WHERE id = ? AND supplier_id = ? LIMIT 1')->execute([$qty, $qty, $pid, $supplier_id]);
                set_flash('success', 'Stock quantity updated.');
            } elseif ($action === 'delete') {
                $pdo->prepare('DELETE FROM products WHERE id = ? AND supplier_id = ? LIMIT 1')->execute([$pid, $supplier_id]);
                set_flash('success', 'Product deleted.');
            }
        }
    }
    redirect(BASE_URL . '/supplier/products.php');
}

$products = $pdo->prepare("SELECT p.id, p.name, p.price, p.stock_qty, p.min_order_qty, p.status, p.image_path, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.supplier_id = ? ORDER BY p.created_at DESC");
$products->execute([$supplier_id]);
$products = $products->fetchAll();

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">My Products</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Manage your product listings</div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <a class="btn" href="<?= html(BASE_URL) ?>/supplier/dashboard.php">Dashboard</a>
      <a class="btn btn-primary" href="<?= html(BASE_URL) ?>/supplier/addproduct.php">+ Add Product</a>
    </div>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <div style="margin-top:16px;display:grid;gap:12px">
    <?php if (empty($products)): ?>
      <div class="card" style="text-align:center;padding:40px;color:var(--muted);font-weight:900">
        No products yet. <a href="<?= html(BASE_URL) ?>/supplier/addproduct.php" style="color:var(--gold)">Add your first product →</a>
      </div>
    <?php else: ?>
      <?php foreach ($products as $p): ?>
        <?php
          $pid     = (int)$p['id'];
          $status  = (string)$p['status'];
          $imgPath = ltrim((string)($p['image_path'] ?? ''), '/');
          $imgUrl  = $imgPath !== '' ? '/Store2/' . $imgPath : '/Store2/assets/placeholder.png';

          $statusLabel = match($status) {
            'active'       => ['In Stock', '#10b981'],
            'out_of_stock' => ['Out of Stock', '#ef4444'],
            'pending'      => ['Pending Approval', '#f59e0b'],
            default        => [ucfirst($status), '#888']
          };
        ?>
        <div class="card" style="display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap">
          <img src="<?= html($imgUrl) ?>" alt="<?= html((string)$p['name']) ?>"
               style="width:72px;height:72px;border-radius:14px;object-fit:contain;background:#111;border:1px solid var(--line);flex-shrink:0"
               onerror="this.src='/Store2/assets/placeholder.png'">
          <div style="flex:1;min-width:0">
            <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:flex-start">
              <div>
                <div style="font-weight:900;font-size:1.05rem"><?= html((string)$p['name']) ?></div>
                <div style="color:var(--muted);font-weight:900;font-size:12px;margin-top:2px"><?= html((string)($p['category_name'] ?? '')) ?></div>
              </div>
              <span style="padding:4px 12px;border-radius:999px;font-size:12px;font-weight:900;background:<?= html($statusLabel[1]) ?>22;color:<?= html($statusLabel[1]) ?>;border:1px solid <?= html($statusLabel[1]) ?>44;white-space:nowrap"><?= html($statusLabel[0]) ?></span>
            </div>
            <div style="margin-top:8px;display:flex;gap:18px;flex-wrap:wrap">
              <div><span style="color:var(--muted);font-weight:900;font-size:12px">Price</span><div style="font-weight:900;color:var(--gold)">KES <?= html(number_format((float)$p['price'],2)) ?></div></div>
              <div><span style="color:var(--muted);font-weight:900;font-size:12px">Stock</span><div style="font-weight:900"><?= html((string)$p['stock_qty']) ?> units</div></div>
              <div><span style="color:var(--muted);font-weight:900;font-size:12px">Min Order</span><div style="font-weight:900"><?= html((string)$p['min_order_qty']) ?> units</div></div>
            </div>
            <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">

              <!-- Toggle stock status -->
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                <input type="hidden" name="product_id" value="<?= html((string)$pid) ?>">
                <input type="hidden" name="action" value="toggle_stock">
                <button class="btn" type="submit" style="padding:8px 14px;font-size:13px">
                  <?= $status === 'active' ? '<i class="fa-solid fa-circle" style="color:red"></i> Mark Out of Stock' : '<i class="fa-solid fa-circle" style="color:green"></i> Mark In Stock' ?>
                </button>
              </form>

              <!-- Update stock quantity -->
              <form method="POST" style="display:flex;gap:8px;align-items:center">
                <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                <input type="hidden" name="product_id" value="<?= html((string)$pid) ?>">
                <input type="hidden" name="action" value="update_stock">
                <input type="number" name="stock_qty" value="<?= html((string)$p['stock_qty']) ?>" min="0" style="width:80px;padding:8px">
                <button class="btn" type="submit" style="padding:8px 14px;font-size:13px">Update Stock</button>
              </form>

              <a class="btn" href="<?= html(BASE_URL) ?>/admin/editproduct.php?id=<?= html((string)$pid) ?>" style="padding:8px 14px;font-size:13px">Edit</a>

              <form method="POST" style="display:inline" onsubmit="return confirm('Delete this product?')">
                <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                <input type="hidden" name="product_id" value="<?= html((string)$pid) ?>">
                <input type="hidden" name="action" value="delete">
                <button class="btn" type="submit" style="padding:8px 14px;font-size:13px;border-color:rgba(255,80,80,.6);color:rgba(255,80,80,.9)">Delete</button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>

