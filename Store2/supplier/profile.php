<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

$pdo = get_pdo();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$view_supplier_id = (int)($_GET['supplier_id'] ?? 0);
$current_role     = is_logged_in() ? current_role() : 'guest';
$current_uid      = is_logged_in() ? current_user_id() : 0;

if ($view_supplier_id > 0) {
    $supplier_uid = $view_supplier_id;
    $is_own       = ($current_role === 'supplier' && $current_uid === $supplier_uid);
    $is_public    = true;
} elseif ($current_role === 'supplier') {
    $supplier_uid = $current_uid;
    $is_own       = true;
    $is_public    = false;
} elseif ($current_role === 'admin') {
    redirect(BASE_URL . '/admin/managesuppliers.php');
} else {
    redirect(BASE_URL . '/suppliers.php');
}

$stmt = $pdo->prepare('SELECT id, name, email, phone, is_active, created_at FROM users WHERE id = ? AND role = "supplier" LIMIT 1');$stmt->execute([$supplier_uid]);
$supplier = $stmt->fetch();

if (!$supplier) {
    set_flash('error', 'Supplier not found.');
    redirect(BASE_URL . '/suppliers.php');
}

$profile = [];
try {
    $ps = $pdo->prepare('SELECT * FROM supplier_profiles WHERE user_id = ? LIMIT 1');
    $ps->execute([$supplier_uid]);
    $profile = $ps->fetch() ?: [];
} catch (Throwable $e) {}

if ($is_own && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) { http_response_code(403); exit('Invalid request.'); }

    $name        = trim((string)($_POST['name'] ?? ''));
    $phone       = trim((string)($_POST['phone'] ?? ''));
    $county      = trim((string)($_POST['county'] ?? ''));
    $company     = trim((string)($_POST['company_name'] ?? ''));
    $kra_pin     = trim((string)($_POST['kra_pin'] ?? ''));
    $address     = trim((string)($_POST['address'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $whatsapp    = trim((string)($_POST['whatsapp'] ?? ''));
    $min_order   = (float)($_POST['min_order_value'] ?? 0);

    if ($name && $phone) {
        $pdo->prepare('UPDATE users SET name=?, phone=? WHERE id=? LIMIT 1')->execute([$name, $phone, $supplier_uid]);
        try {
            $pdo->prepare("INSERT INTO supplier_profiles (user_id, company_name, kra_pin, county, address, description, whatsapp, min_order_value) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE company_name=VALUES(company_name), kra_pin=VALUES(kra_pin), county=VALUES(county), address=VALUES(address), description=VALUES(description), whatsapp=VALUES(whatsapp), min_order_value=VALUES(min_order_value)")->execute([$supplier_uid, $company, $kra_pin, $county, $address, $description, $whatsapp, $min_order]);
        } catch (Throwable $e) {}
        set_flash('success', 'Profile updated.');
        redirect(BASE_URL . '/supplier/profile.php');
    }
    set_flash('error', 'Name and phone are required.');
    redirect(BASE_URL . '/supplier/profile.php');
}

$isFollowing = false;
if ($is_public && $current_role === 'retailer') {
    try {
        $fChk = $pdo->prepare('SELECT 1 FROM supplier_followers WHERE retailer_id = ? AND supplier_id = ? LIMIT 1');
        $fChk->execute([$current_uid, $supplier_uid]);
        $isFollowing = (bool)$fChk->fetch();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['follow_action'])) {
            $csrf = (string)($_POST['csrf_token'] ?? '');
            if (hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
                if ($_POST['follow_action'] === 'follow') {
                    $pdo->prepare('INSERT IGNORE INTO supplier_followers (retailer_id, supplier_id) VALUES (?,?)')->execute([$current_uid, $supplier_uid]);
                    $isFollowing = true;
                } else {
                    $pdo->prepare('DELETE FROM supplier_followers WHERE retailer_id=? AND supplier_id=?')->execute([$current_uid, $supplier_uid]);
                    $isFollowing = false;
                }
            }
        }
    } catch (Throwable $e) {}
}

$avgRating = 0.0; $totalReviews = 0; $reviews = [];
try {
    $rs = $pdo->prepare('SELECT COALESCE(AVG(rating),0) AS avg_rating, COUNT(*) AS cnt FROM supplier_ratings WHERE supplier_id = ?');
    $rs->execute([$supplier_uid]);
    $rr = $rs->fetch();
    $avgRating    = (float)($rr['avg_rating'] ?? 0);
    $totalReviews = (int)($rr['cnt'] ?? 0);

    $rvs = $pdo->prepare('SELECT sr.rating, sr.review_text, sr.created_at, u.name AS reviewer FROM supplier_ratings sr LEFT JOIN users u ON u.id = sr.retailer_id WHERE sr.supplier_id = ? ORDER BY sr.created_at DESC LIMIT 10');
    $rvs->execute([$supplier_uid]);
    $reviews = $rvs->fetchAll();
} catch (Throwable $e) {}

$supplierProducts = [];
if ($is_public) {
    try {
        $ps = $pdo->prepare('SELECT p.id, p.name, p.price, p.min_order_qty, p.stock_qty, p.image_path, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.supplier_id = ? AND p.status = "active" ORDER BY p.created_at DESC LIMIT 100');
        $ps->execute([$supplier_uid]);
        $supplierProducts = $ps->fetchAll();
    } catch (Throwable $e) {}
}

$counties = ['Nairobi','Mombasa','Kisumu','Nakuru','Eldoret','Thika','Malindi','Kitale','Garissa','Kakamega','Nyeri','Meru','Kisii','Machakos','Kilifi','Lamu','Isiolo','Marsabit','Mandera','Wajir','Turkana'];

$page_title = $is_public ? html((string)($profile['company_name'] ?? $supplier['name'])) . ' — Supplier' : 'My Profile';
require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">

  <!-- Header -->
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">
        <?= $is_public ? html((string)($profile['company_name'] ?? $supplier['name'])) : 'My Profile' ?>
      </h2>
      <?php if (!empty($profile['county'])): ?>
        <div style="margin-top:4px;color:var(--muted);font-weight:900"><i class="fa-solid fa-location-dot"></i> <?= html((string)$profile['county']) ?></div>
      <?php endif; ?>
      <?php if ($avgRating > 0): ?>
        <div style="margin-top:4px;font-weight:900;color:var(--gold)"><i class="fa-solid fa-star" style="color:#f59e0b"></i> <?= html(number_format($avgRating,1)) ?>/5 (<?= html((string)$totalReviews) ?> reviews)</div>
      <?php endif; ?>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <?php if ($is_public): ?>
        <a class="btn" href="<?= html(BASE_URL) ?>/suppliers.php">All Suppliers</a>
        <a class="btn" href="<?= html(BASE_URL) ?>/products.php?supplier_id=<?= html((string)$supplier_uid) ?>">Browse Products</a>
        <?php if ($current_role === 'retailer'): ?>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
            <input type="hidden" name="follow_action" value="<?= $isFollowing ? 'unfollow' : 'follow' ?>">
            <button class="btn <?= $isFollowing ? '' : 'btn-primary' ?>" type="submit">
              <?= $isFollowing ? '✓ Following' : '+ Follow' ?>
            </button>
          </form>
          <a class="btn" href="/Store2/messaging/compose.php?supplier_id=<?= html((string)$supplier_uid) ?>"><i class="fa-solid fa-comment"></i> Message</a>
        <?php endif; ?>
      <?php else: ?>
        <a class="btn" href="<?= html(BASE_URL) ?>/supplier/dashboard.php">Dashboard</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type']==='success'?'alert-success':'alert-error' ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <?php if ($is_public): ?>
  <!-- PUBLIC VIEW -->

  <!-- Business info card -->
  <div class="card" style="margin-top:16px">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px">

      <?php if (!empty($profile['phone'] ?? $supplier['phone'])): ?>
        <div>
          <div style="font-size:11px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.08em">Phone</div>
          <div style="font-weight:900;margin-top:4px"><?= html((string)($profile['phone'] ?? $supplier['phone'])) ?></div>
        </div>
      <?php endif; ?>

      <?php if (!empty($profile['whatsapp'])): ?>
        <div>
          <div style="font-size:11px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.08em">WhatsApp</div>
          <div style="font-weight:900;margin-top:4px"><?= html((string)$profile['whatsapp']) ?></div>
        </div>
      <?php endif; ?>

      <?php if (!empty($profile['min_order_value']) && (float)$profile['min_order_value'] > 0): ?>
        <div>
          <div style="font-size:11px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.08em">Min Order</div>
          <div style="font-weight:900;margin-top:4px"><?= html(number_format((float)$profile['min_order_value'], 0)) ?> units</div>
        </div>
      <?php endif; ?>

      <div>
        <div style="font-size:11px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.08em">Member Since</div>
        <div style="font-weight:900;margin-top:4px"><?= html(date('M Y', strtotime((string)$supplier['created_at']))) ?></div>
      </div>

      <div>
        <div style="font-size:11px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.08em">Products</div>
        <div style="font-weight:900;margin-top:4px"><?= html((string)count($supplierProducts)) ?> active</div>
      </div>

    </div>

    <?php if (!empty($profile['description'])): ?>
      <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--line);color:var(--muted);font-weight:900;line-height:1.6"><?= html((string)$profile['description']) ?></div>
    <?php endif; ?>

    <?php if (!empty($profile['address'])): ?>
      <div style="margin-top:10px;font-weight:900;font-size:13px"><i class="fa-solid fa-location-dot"></i> <?= html((string)$profile['address']) ?></div>
    <?php endif; ?>
  </div>

  <!-- Products -->
  <?php if (!empty($supplierProducts)): ?>
  <div class="card" style="margin-top:14px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:10px">
      <h3 style="font-size:1.05rem;font-weight:900">Products (<?= html((string)count($supplierProducts)) ?>)</h3>
      <a class="btn" href="<?= html(BASE_URL) ?>/products.php?supplier_id=<?= html((string)$supplier_uid) ?>">View All in Catalogue</a>
    </div>
    <div class="grid">
      <?php foreach ($supplierProducts as $p):
        $imgPath = ltrim((string)($p['image_path'] ?? ''), '/');
        $imgUrl  = $imgPath !== '' ? '/Store2/' . $imgPath : '/Store2/assets/placeholder.png';
      ?>
        <div class="card" style="padding:12px">
          <img src="<?= html($imgUrl) ?>" alt="<?= html((string)$p['name']) ?>"
               style="width:100%;height:140px;object-fit:contain;background:#111;border-radius:12px;margin-bottom:10px"
               onerror="this.src='/Store2/assets/placeholder.png'">
          <div style="font-weight:900"><?= html((string)$p['name']) ?></div>
          <div style="color:var(--muted);font-weight:900;font-size:12px;margin-top:2px"><?= html((string)($p['category_name'] ?? '')) ?></div>
          <div style="font-weight:900;color:var(--gold);margin-top:6px">KES <?= html(number_format((float)$p['price'],2)) ?></div>
          <div style="font-size:12px;color:var(--muted);font-weight:900">Min: <?= html((string)$p['min_order_qty']) ?> units</div>
          <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap">
            <a class="btn" href="/Store2/productdetail.php?id=<?= html((string)$p['id']) ?>" style="flex:1">View</a>
            <?php if ($current_role === 'retailer'): ?>
              <form method="POST" action="/Store2/cart/addtobulk.php" style="flex:1">
                <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                <input type="hidden" name="product_id" value="<?= html((string)$p['id']) ?>">
                <input type="hidden" name="supplier_id" value="<?= html((string)$supplier_uid) ?>">
                <input type="hidden" name="quantity" value="<?= html((string)$p['min_order_qty']) ?>">
                <button class="btn btn-primary" type="submit" style="width:100%">Add to Cart</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- Reviews -->
  <?php if (!empty($reviews)): ?>
  <div class="card" style="margin-top:14px">
    <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:12px">Reviews</h3>
    <div style="display:grid;gap:10px">
      <?php foreach ($reviews as $rv): ?>
        <div style="padding:12px;border:1px solid var(--line);border-radius:14px">
          <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
            <div style="font-weight:900"><?= html((string)($rv['reviewer'] ?? 'Retailer')) ?> — <i class="fa-solid fa-star" style="color:#f59e0b"></i> <?= html((string)$rv['rating']) ?>/5</div>
            <div style="font-size:12px;color:var(--muted);font-weight:900"><?= html((string)$rv['created_at']) ?></div>
          </div>
          <?php if (!empty($rv['review_text'])): ?>
            <div style="margin-top:6px;color:var(--muted);font-weight:900"><?= html((string)$rv['review_text']) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php else: ?>
  <!-- OWN PROFILE EDIT VIEW (supplier only) -->
  <div style="display:grid;gap:14px;grid-template-columns:1fr 1fr;margin-top:16px" class="profile-grid">

    <div class="card">
      <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:14px">Edit Profile</h3>
      <form method="POST" style="display:grid;gap:12px">
        <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="update_profile">

        <div><label>Full Name</label><input type="text" name="name" required value="<?= html((string)$supplier['name']) ?>"></div>
        <div><label>Phone</label><input type="text" name="phone" required value="<?= html((string)$supplier['phone']) ?>"></div>
        <div><label>County</label>
          <select name="county">
            <?php foreach ($counties as $c): ?>
              <option value="<?= html($c) ?>" <?= (($profile['county'] ?? '') === $c) ? 'selected' : '' ?>><?= html($c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div><label>Company Name</label><input type="text" name="company_name" value="<?= html((string)($profile['company_name'] ?? $supplier['name'])) ?>"></div>
        <div><label>KRA PIN</label><input type="text" name="kra_pin" value="<?= html((string)($profile['kra_pin'] ?? '')) ?>"></div>
        <div><label>WhatsApp</label><input type="text" name="whatsapp" value="<?= html((string)($profile['whatsapp'] ?? '')) ?>"></div>
        <div><label>Min Order (units)</label><input type="number" name="min_order_value" min="0" value="<?= html((string)($profile['min_order_value'] ?? '0')) ?>"></div>
        <div><label>Address</label><input type="text" name="address" value="<?= html((string)($profile['address'] ?? '')) ?>"></div>
        <div><label>Business Description</label><textarea name="description" rows="3"><?= html((string)($profile['description'] ?? '')) ?></textarea></div>

        <button class="btn btn-primary" type="submit" style="padding:12px;justify-content:center">Save Changes</button>
      </form>
    </div>

    <div class="card">
      <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:14px">Your Rating</h3>
      <div style="display:flex;gap:18px;flex-wrap:wrap">
        <div>
          <div style="font-size:12px;color:var(--muted);font-weight:900;text-transform:uppercase">Score</div>
          <div style="font-size:2rem;font-weight:900;color:var(--gold)"><?= html(number_format($avgRating,1)) ?>/5</div>
        </div>
        <div>
          <div style="font-size:12px;color:var(--muted);font-weight:900;text-transform:uppercase">Reviews</div>
          <div style="font-size:2rem;font-weight:900"><?= html((string)$totalReviews) ?></div>
        </div>
      </div>
      <?php if (!empty($reviews)): ?>
        <div style="margin-top:14px;display:grid;gap:10px">
          <?php foreach ($reviews as $rv): ?>
            <div style="padding:10px;border:1px solid var(--line);border-radius:12px">
              <div style="font-weight:900"><i class="fa-solid fa-star" style="color:#f59e0b"></i> <?= html((string)$rv['rating']) ?>/5 — <?= html((string)($rv['reviewer'] ?? '')) ?></div>
              <?php if (!empty($rv['review_text'])): ?>
                <div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:4px"><?= html((string)$rv['review_text']) ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div style="margin-top:14px;color:var(--muted);font-weight:900">No reviews yet.</div>
      <?php endif; ?>
    </div>

  </div>
  <?php endif; ?>

</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>