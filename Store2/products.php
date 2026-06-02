<?php
require_once __DIR__ . '/include/helpers.php';
$pdo = get_pdo();
$page_title = 'Catalogue';

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$search   = trim((string)($_GET['q'] ?? ''));
$category = (string)($_GET['category'] ?? 'all');
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 12;
$offset   = ($page - 1) * $per_page;

$where  = ['p.status = "active"'];
$params = [];

if ($search !== '') {
    $where[]  = '(p.name LIKE ? OR p.description LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($category !== 'all') { $where[] = 'c.name = ?'; $params[] = $category; }

$supplier_id_filter = (int)($_GET['supplier_id'] ?? 0);
if ($supplier_id_filter > 0) { $where[] = 'p.supplier_id = ?'; $params[] = $supplier_id_filter; }

$whereSql = implode(' AND ', $where);
$total = 0; $total_pages = 1; $products = []; $categories = [];

try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM products p JOIN categories c ON c.id = p.category_id WHERE {$whereSql}");
    $countStmt->execute($params);
    $total       = (int)($countStmt->fetch()['cnt'] ?? 0);
    $total_pages = max(1, (int)ceil($total / $per_page));

    $stmt = $pdo->prepare("SELECT p.id, p.name, p.image_path, p.price, p.min_order_qty, p.stock_qty, p.supplier_id, s.name AS supplier_name, c.name AS category_name FROM products p JOIN users s ON s.id = p.supplier_id JOIN categories c ON c.id = p.category_id WHERE {$whereSql} GROUP BY p.id ORDER BY p.created_at DESC LIMIT {$per_page} OFFSET {$offset}");
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    $catsStmt   = $pdo->query('SELECT name FROM categories ORDER BY name ASC');
    $categories = $catsStmt->fetchAll();
} catch (Throwable $e) { $products = []; $categories = []; }

require_once __DIR__ . '/include/header.php';
?>
<section style="padding-top:18px">
  <div style="display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap">
    <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Product Catalogue</h2>
    <a class="btn" href="/Store2/index.php" style="padding:10px 14px">Back</a>
  </div>

  <form method="GET" style="margin-top:14px;display:grid;grid-template-columns:1.5fr 1fr auto;gap:12px;align-items:end">
    <div><label>Search</label><input type="text" name="q" value="<?= html($search) ?>" placeholder="Name or description"></div>
    <div><label>Category</label>
      <select name="category">
        <option value="all">All</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= html($c['name']) ?>" <?= ($category === $c['name']) ? 'selected' : '' ?>><?= html($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-primary" type="submit">Search</button>
  </form>

  <div style="margin-top:18px" class="grid">
    <?php foreach ($products as $p): ?>
      <?php $imgPath = ltrim((string)($p['image_path'] ?? ''), '/');
            $imgUrl  = $imgPath !== '' ? '/Store2/' . $imgPath : '/Store2/assets/placeholder.png'; ?>
      <div class="card" style="padding:16px">
        <img src="<?= html($imgUrl) ?>" alt="<?= html($p['name']) ?>" style="width:100%;height:190px;object-fit:contain;border-radius:14px;border:1px solid var(--line);background:#111">
        <h3 style="margin-top:12px;font-size:1.02rem;font-weight:900"><?= html($p['name']) ?></h3>
        <div style="margin-top:6px;color:var(--muted);font-weight:900;font-size:12px;text-transform:uppercase;letter-spacing:.08em">Supplier: <?= html($p['supplier_name']) ?></div>
        <div style="margin-top:8px;font-weight:900;font-size:1.2rem;color:var(--gold)">KES <?= html(number_format((float)$p['price'],2)) ?></div>
        <div style="margin-top:6px;color:var(--muted);font-weight:900">Min qty: <?= html((string)$p['min_order_qty']) ?> • Stock: <?= html((string)$p['stock_qty']) ?></div>
        <div style="margin-top:12px;display:flex;gap:10px;flex-wrap:wrap">
          <a class="btn" href="/Store2/productdetail.php?id=<?= html((string)$p['id']) ?>" style="flex:1">View</a>
          <?php if (is_logged_in() && current_role()==='retailer'): ?>
            <form method="POST" action="/Store2/cart/addtobulk.php" style="flex:1">
              <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
              <input type="hidden" name="product_id" value="<?= html((string)$p['id']) ?>">
              <input type="hidden" name="supplier_id" value="<?= html((string)$p['supplier_id']) ?>">
              <input type="hidden" name="quantity" value="<?= html((string)$p['min_order_qty']) ?>">
              <button class="btn btn-primary" type="submit" style="width:100%">Add to Cart</button>
            </form>
            <form method="POST" action="/Store2/wishlist_add.php">
              <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
              <input type="hidden" name="product_id" value="<?= html((string)$p['id']) ?>">
              <input type="hidden" name="ref" value="/Store2/products.php">
              <button class="btn" type="submit" title="Wishlist" style="padding:12px 14px"><i class="fa-regular fa-heart"></i></button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (empty($products)): ?><div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--muted);font-weight:900">No products found.</div><?php endif; ?>
  </div>

  <div style="margin-top:18px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
    <?php if ($page > 1): ?><a class="btn" href="/Store2/products.php?q=<?= html($search) ?>&category=<?= html($category) ?>&page=<?= html((string)($page-1)) ?>">Prev</a><?php endif; ?>
    <div class="btn" style="cursor:default">Page <?= html((string)$page) ?> / <?= html((string)$total_pages) ?></div>
    <?php if ($page < $total_pages): ?><a class="btn" href="/Store2/products.php?q=<?= html($search) ?>&category=<?= html($category) ?>&page=<?= html((string)($page+1)) ?>">Next</a><?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body>
</html>
