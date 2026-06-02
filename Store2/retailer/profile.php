<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('retailer');

$pdo        = get_pdo();
$page_title = 'My Profile';
$uid        = current_user_id();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) { http_response_code(403); exit('Invalid request.'); }

    $name      = trim((string)($_POST['name'] ?? ''));
    $phone     = trim((string)($_POST['phone'] ?? ''));
    $county    = trim((string)($_POST['county'] ?? ''));
    $shop_name = trim((string)($_POST['shop_name'] ?? ''));
    $shop_type = trim((string)($_POST['shop_type'] ?? ''));
    $address   = trim((string)($_POST['address'] ?? ''));
    $town      = trim((string)($_POST['town'] ?? ''));
    $kra_pin   = trim((string)($_POST['kra_pin'] ?? ''));

    if ($name && $phone) {
        $pdo->prepare('UPDATE users SET name=?, phone=? WHERE id=? LIMIT 1')
            ->execute([$name, $phone, $uid]);
        try {
            $pdo->prepare("INSERT INTO retailer_profiles (user_id, shop_name, shop_type, county, town, address, kra_pin)
                           VALUES (?,?,?,?,?,?,?)
                           ON DUPLICATE KEY UPDATE
                             shop_name=VALUES(shop_name), shop_type=VALUES(shop_type),
                             county=VALUES(county), town=VALUES(town),
                             address=VALUES(address), kra_pin=VALUES(kra_pin)")
                ->execute([$uid, $shop_name, $shop_type, $county, $town, $address, $kra_pin]);
        } catch (Throwable $e) {}
        set_flash('success', 'Profile updated successfully.');
        redirect(BASE_URL . '/retailer/profile.php');
    }
    set_flash('error', 'Name and phone are required.');
    redirect(BASE_URL . '/retailer/profile.php');
}

$userStmt = $pdo->prepare('SELECT id, name, email, phone, is_active, created_at FROM users WHERE id = ? LIMIT 1');
$userStmt->execute([$uid]);
$user = $userStmt->fetch();

$profile = [];
try {
    $ps = $pdo->prepare('SELECT * FROM retailer_profiles WHERE user_id = ? LIMIT 1');
    $ps->execute([$uid]);
    $profile = $ps->fetch() ?: [];
} catch (Throwable $e) {}

$orderStats = ['total' => 0, 'spent' => 0.0, 'pending' => 0, 'delivered' => 0];
try {
    $os = $pdo->prepare("SELECT
        COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN payment_status='paid' THEN total_amount ELSE 0 END), 0) AS spent,
        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status='delivered' THEN 1 ELSE 0 END) AS delivered
        FROM orders WHERE retailer_id = ?");
    $os->execute([$uid]);
    $orderStats = $os->fetch() ?: $orderStats;
} catch (Throwable $e) {}

$counties   = ['Nairobi','Mombasa','Kisumu','Nakuru','Eldoret','Thika','Malindi','Kitale','Garissa','Kakamega','Nyeri','Meru','Kisii','Machakos','Kilifi','Lamu','Isiolo','Marsabit','Mandera','Wajir','Turkana'];
$shop_types = ['Boutique','Online Shop','Market Stall','Supermarket/Wholesale','Pop-up Store','Other'];

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">

  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">My Profile</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Manage your retailer account</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/retailer/dashboard.php">Dashboard</a>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type']==='success'?'alert-success':'alert-error' ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <!-- ── Account Overview Card ── -->
  <div class="card" style="margin-top:16px">

    <!-- Top: avatar + name + badge -->
    <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:20px">
      <div style="width:56px;height:56px;border-radius:50%;background:rgba(212,165,66,0.12);border:1px solid rgba(212,165,66,0.3);display:flex;align-items:center;justify-content:center;font-size:1.6rem;flex-shrink:0">
        <i class="fa-solid fa-user"></i>
      </div>
      <div style="flex:1">
        <div style="font-size:1.2rem;font-weight:900"><?= html((string)($user['name'] ?? '')) ?></div>
        <div style="color:var(--muted);font-weight:900;font-size:13px;margin-top:2px"><?= html((string)($user['email'] ?? '')) ?></div>
      </div>
      <span style="padding:4px 14px;border-radius:999px;font-size:11px;font-weight:900;background:rgba(16,185,129,.12);color:#4ade80;border:1px solid rgba(16,185,129,.3)">
        ✓ <?= (int)($user['is_active'] ?? 1) === 1 ? 'Active' : 'Suspended' ?>
      </span>
    </div>

    <!-- Info grid -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:0;border:1px solid var(--line);border-radius:12px;overflow:hidden">

      <?php
        $infoItems = [
          ['<i class="fa-solid fa-phone"></i>', 'Phone',        $user['phone'] ?? '—'],
          ['<i class="fa-solid fa-location-dot"></i>', 'County',       $profile['county'] ?? '—'],
          ['<i class="fa-solid fa-store"></i>', 'Shop Name',    $profile['shop_name'] ?? '—'],
          ['<i class="fa-solid fa-tag"></i>', 'Shop Type',    $profile['shop_type'] ?? '—'],
          ['🌆', 'Town',         $profile['town'] ?? '—'],
          ['<i class="fa-solid fa-calendar"></i>', 'Member Since', date('d M Y', strtotime((string)($user['created_at'] ?? 'now')))],
        ];
      ?>
      <?php foreach ($infoItems as $item): ?>
        <div style="padding:14px 16px;border-right:1px solid var(--line);border-bottom:1px solid var(--line)">
          <div style="font-size:11px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.08em;margin-bottom:5px"><?= $item[0] ?> <?= html($item[1]) ?></div>
          <div style="font-weight:900;font-size:0.92rem"><?= html((string)$item[2]) ?></div>
        </div>
      <?php endforeach; ?>

      <?php if (!empty($profile['address'])): ?>
        <div style="padding:14px 16px;border-bottom:1px solid var(--line);grid-column:1/-1">
          <div style="font-size:11px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.08em;margin-bottom:5px"><i class="fa-solid fa-box"></i> Delivery Address</div>
          <div style="font-weight:900;font-size:0.92rem"><?= html((string)$profile['address']) ?></div>
        </div>
      <?php endif; ?>

    </div>

    <!-- Order stats row -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:0;margin-top:14px;border:1px solid var(--line);border-radius:12px;overflow:hidden">
      <?php
        $stats = [
          ['Total Orders',     $orderStats['total']],
          ['Pending',          $orderStats['pending']],
          ['Delivered',        $orderStats['delivered']],
          ['Total Spent',      'KES ' . number_format((float)$orderStats['spent'], 0)],
        ];
      ?>
      <?php foreach ($stats as $i => $s): ?>
        <div style="padding:14px 12px;text-align:center;<?= $i < count($stats)-1 ? 'border-right:1px solid var(--line)' : '' ?>">
          <div style="font-size:1.3rem;font-weight:900;color:var(--gold)"><?= html((string)$s[1]) ?></div>
          <div style="font-size:11px;color:var(--muted);font-weight:900;margin-top:3px;text-transform:uppercase;letter-spacing:.06em"><?= html($s[0]) ?></div>
        </div>
      <?php endforeach; ?>
    </div>

  </div>

  <!-- ── Edit Form ── -->
  <div class="card" style="margin-top:14px">
    <h3 style="font-size:1.05rem;font-weight:900;margin-bottom:14px">Edit Profile</h3>
    <form method="POST" style="display:grid;gap:13px">
      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">

      <div style="font-size:12px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.08em;border-bottom:1px solid var(--line);padding-bottom:4px">Personal</div>
      <div class="form-row">
        <div><label>Full Name</label><input type="text" name="name" required value="<?= html((string)($user['name'] ?? '')) ?>"></div>
        <div><label>Phone</label><input type="text" name="phone" required value="<?= html((string)($user['phone'] ?? '')) ?>"></div>
      </div>
      <div class="form-row">
        <div><label>Email (read only)</label><input type="email" value="<?= html((string)($user['email'] ?? '')) ?>" disabled></div>
        <div><label>County</label>
          <select name="county">
            <option value="">-- Select County --</option>
            <?php foreach ($counties as $c): ?>
              <option value="<?= html($c) ?>" <?= (($profile['county'] ?? '') === $c) ? 'selected' : '' ?>><?= html($c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div style="font-size:12px;color:var(--muted);font-weight:900;text-transform:uppercase;letter-spacing:.08em;border-bottom:1px solid var(--line);padding-bottom:4px;margin-top:6px">Shop Details</div>
      <div class="form-row">
        <div><label>Shop Name</label><input type="text" name="shop_name" value="<?= html((string)($profile['shop_name'] ?? '')) ?>"></div>
        <div><label>Shop Type</label>
          <select name="shop_type">
            <option value="">-- Select Type --</option>
            <?php foreach ($shop_types as $st): ?>
              <option value="<?= html($st) ?>" <?= (($profile['shop_type'] ?? '') === $st) ? 'selected' : '' ?>><?= html($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div><label>Town/Area</label><input type="text" name="town" value="<?= html((string)($profile['town'] ?? '')) ?>"></div>
        <div><label>KRA PIN</label><input type="text" name="kra_pin" value="<?= html((string)($profile['kra_pin'] ?? '')) ?>"></div>
      </div>
      <div><label>Delivery Address</label><input type="text" name="address" value="<?= html((string)($profile['address'] ?? '')) ?>" placeholder="Where should orders be delivered?"></div>

      <button class="btn btn-primary" type="submit" style="padding:13px;justify-content:center">Save Changes</button>
    </form>
  </div>

</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>