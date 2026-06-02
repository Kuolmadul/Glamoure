<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/auth.php';
require_once __DIR__ . '/../include/dbconnect.php';

$pdo = get_pdo();

if (is_logged_in()) {
    $role = current_role();
    if ($role === 'admin')    redirect(BASE_URL . '/admin/dashboard.php');
    if ($role === 'supplier') redirect(BASE_URL . '/supplier/dashboard.php');
    if ($role === 'retailer') redirect(BASE_URL . '/retailer/dashboard.php');
    redirect(BASE_URL . '/index.php');
}

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$role_tab = (string)($_GET['role'] ?? $_POST['role'] ?? 'retailer');
if (!in_array($role_tab, ['supplier','retailer'], true)) $role_tab = 'retailer';

$error   = '';
$success = '';

$counties = ['Nairobi','Mombasa','Kisumu','Nakuru','Eldoret','Thika','Malindi','Kitale','Garissa','Kakamega','Nyeri','Meru','Kisii','Machakos','Kilifi','Lamu','Isiolo','Marsabit','Mandera','Wajir','Turkana','West Pokot','Samburu','Trans Nzoia','Uasin Gishu','Elgeyo-Marakwet','Nandi','Baringo','Laikipia','Nakuru','Narok','Kajiado','Kericho','Bomet','Kakamega','Vihiga','Bungoma','Busia','Siaya','Kisumu','Homa Bay','Migori','Kisii','Nyamira','Nairobi','Murang\'a','Kirinyaga','Nyeri','Nyandarua','Meru','Tharaka-Nithi','Embu','Kitui','Machakos','Makueni','Nyandarua','Nyeri','Kirinyaga','Murang\'a','Kiambu','Turkana','West Pokot','Samburu','Trans Nzoia','Uasin Gishu','Elgeyo-Marakwet','Nandi','Baringo','Laikipia','Narok','Kajiado','Kericho','Bomet','Kakamega','Vihiga','Bungoma','Busia','Siaya','Homa Bay','Migori','Kisii','Nyamira','Mombasa','Kwale','Kilifi','Tana River','Lamu','Taita-Taveta','Garissa','Wajir','Mandera','Marsabit','Isiolo','Meru','Tharaka-Nithi','Embu','Kitui','Machakos','Makueni'];
$counties = array_unique($counties);
sort($counties);

$business_types_supplier = ['Sole Proprietor','Limited Company','Partnership','Cooperative','Other'];
$business_types_retailer = ['Boutique','Online Shop','Market Stall','Supermarket/Wholesale','Pop-up Store','Other'];
$product_categories      = ['Dresses','Tops','Bottoms','Outerwear','Accessories','Footwear','Bags','Swimwear','Sportswear','Kids Fashion'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) { http_response_code(403); exit('Invalid request.'); }

    $role     = (string)($_POST['role'] ?? 'retailer');
    $name     = trim((string)($_POST['name'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $phone    = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');
    $county   = trim((string)($_POST['county'] ?? ''));

    if ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $res = register_user($name, $email, $phone, $password, $role, $pdo);

        if ($res === true) {
            // Get new user id
            $newUser = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $newUser->execute([$email]);
            $newUserId = (int)($newUser->fetch()['id'] ?? 0);

            // Update county
            if ($county && $newUserId) {
                $pdo->prepare("UPDATE users SET county = ? WHERE id = ? LIMIT 1")->execute([$county, $newUserId]);
            }

            if ($role === 'supplier' && $newUserId) {
                $company_name   = trim((string)($_POST['company_name'] ?? $name));
                $business_reg   = trim((string)($_POST['business_reg_no'] ?? ''));
                $kra_pin        = trim((string)($_POST['kra_pin'] ?? ''));
                $business_type  = trim((string)($_POST['business_type'] ?? ''));
                $address        = trim((string)($_POST['address'] ?? ''));
                $description    = trim((string)($_POST['description'] ?? ''));
                $whatsapp       = trim((string)($_POST['whatsapp'] ?? ''));
                $min_order      = (float)($_POST['min_order_value'] ?? 0);

                try {
                    $pdo->prepare("INSERT INTO supplier_profiles (user_id, company_name, business_reg_no, kra_pin, county, address, description, whatsapp, phone, email, min_order_value) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE company_name=VALUES(company_name)")->execute([$newUserId, $company_name, $business_reg, $kra_pin, $county, $address, $description, $whatsapp, $phone, $email, $min_order]);
                } catch (Throwable $e) {}

                // Supplier needs admin approval
                $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ? LIMIT 1")->execute([$newUserId]);

                // Notify admin
                try {
                    $admins = $pdo->query("SELECT id FROM users WHERE role='admin' LIMIT 5")->fetchAll();
                    foreach ($admins as $admin) {
                        $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)')->execute([(int)$admin['id'], 'New Supplier Registration', $company_name . ' has registered as a supplier and needs approval.']);
                    }
                } catch (Throwable $e) {}

                $page_title = 'Registration Successful';
                require_once __DIR__ . '/../include/header.php';
                ?>
                <div class="page" style="padding-top:40px;text-align:center">
                  <div class="card" style="max-width:500px;margin:0 auto;padding:36px">
                    <div style="font-size:3rem"><i class="fa-solid fa-circle-check" style="color:#10b981"></i></div>
                    <h2 style="font-weight:900;margin-top:12px">Registration Submitted!</h2>
                    <p style="color:var(--muted);font-weight:900;margin-top:10px;line-height:1.6">
                      Your supplier account is pending admin approval.<br>
                      You will receive a notification once approved.
                    </p>
                    <a class="btn btn-primary" href="<?= html(BASE_URL) ?>/auth/login.php" style="margin-top:20px;display:inline-block">Go to Login</a>
                  </div>
                </div>
                <?php
                require_once __DIR__ . '/../templates/bottom_bar.php';
                echo '</body></html>';
                exit;

            } elseif ($role === 'retailer' && $newUserId) {
                $shop_name  = trim((string)($_POST['shop_name'] ?? $name));
                $shop_type  = trim((string)($_POST['shop_type'] ?? ''));
                $address    = trim((string)($_POST['address'] ?? ''));
                $kra_pin    = trim((string)($_POST['kra_pin'] ?? ''));
                $town       = trim((string)($_POST['town'] ?? ''));

                try {
                    $pdo->prepare("INSERT INTO retailer_profiles (user_id, shop_name, shop_type, county, town, address, kra_pin) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE shop_name=VALUES(shop_name)")->execute([$newUserId, $shop_name, $shop_type, $county, $town, $address, $kra_pin]);
                } catch (Throwable $e) {}

                // Auto-login retailer
                $loginRes = login_user($email, $password, $pdo);
                if ($loginRes === true) {
                    redirect(BASE_URL . '/retailer/dashboard.php');
                }
            }

            redirect(BASE_URL . '/auth/login.php');
        } else {
            $error   = (string)$res;
            $role_tab = $role;
        }
    }
}

$page_title = 'Register';
require_once __DIR__ . '/../include/header.php';
?>
<div class="page" style="padding-top:22px">
  <div class="card" style="max-width:640px;margin:0 auto">
    <div style="text-align:center;margin-bottom:20px">
      <div class="logo" style="font-size:1.4rem;justify-content:center">Glamour<span>Store</span></div>
      <div style="color:var(--muted);margin-top:6px;font-weight:900">Create your account</div>
    </div>

    <!-- Role tabs -->
    <div style="display:flex;gap:0;margin-bottom:20px;border:1px solid var(--line);border-radius:14px;overflow:hidden">
      <a href="?role=retailer" style="flex:1;padding:12px;text-align:center;font-weight:900;text-decoration:none;<?= $role_tab==='retailer' ? 'background:var(--gold);color:#000' : 'color:var(--muted)' ?>">
        <i class="fa-solid fa-bag-shopping"></i> I'm a Retailer
      </a>
      <a href="?role=supplier" style="flex:1;padding:12px;text-align:center;font-weight:900;text-decoration:none;border-left:1px solid var(--line);<?= $role_tab==='supplier' ? 'background:var(--gold);color:#000' : 'color:var(--muted)' ?>">
        <i class="fa-solid fa-industry"></i> I'm a Supplier
      </a>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" style="margin-bottom:16px"><?= html($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
      <input type="hidden" name="role" value="<?= html($role_tab) ?>">

      <div style="display:grid;gap:13px">

        <!-- COMMON FIELDS -->
        <div style="font-weight:900;font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;padding-bottom:4px;border-bottom:1px solid var(--line)">
          Personal Details
        </div>

        <div class="form-row">
          <div>
            <label>Full Name *</label>
            <input type="text" name="name" required value="<?= html((string)($_POST['name'] ?? '')) ?>" placeholder="Your full name">
          </div>
          <div>
            <label>Phone Number *</label>
            <input type="text" name="phone" required value="<?= html((string)($_POST['phone'] ?? '')) ?>" placeholder="07XXXXXXXX">
          </div>
        </div>

        <div class="form-row">
          <div>
            <label>Email Address *</label>
            <input type="email" name="email" required value="<?= html((string)($_POST['email'] ?? '')) ?>" placeholder="you@example.com">
          </div>
          <div>
            <label>County *</label>
            <select name="county" required>
              <option value="">-- Select County --</option>
              <?php foreach ($counties as $c): ?>
                <option value="<?= html($c) ?>" <?= (($_POST['county'] ?? '')===$c)?'selected':'' ?>><?= html($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <?php if ($role_tab === 'supplier'): ?>
        <!-- SUPPLIER SPECIFIC -->
        <div style="font-weight:900;font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;padding-bottom:4px;border-bottom:1px solid var(--line);margin-top:6px">
          Business Details
        </div>

        <div class="form-row">
          <div>
            <label>Company/Business Name *</label>
            <input type="text" name="company_name" required value="<?= html((string)($_POST['company_name'] ?? '')) ?>" placeholder="Your company name">
          </div>
          <div>
            <label>Business Type *</label>
            <select name="business_type" required>
              <option value="">-- Select Type --</option>
              <?php foreach ($business_types_supplier as $bt): ?>
                <option value="<?= html($bt) ?>" <?= (($_POST['business_type'] ?? '')===$bt)?'selected':'' ?>><?= html($bt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div>
            <label>Business Registration No.</label>
            <input type="text" name="business_reg_no" value="<?= html((string)($_POST['business_reg_no'] ?? '')) ?>" placeholder="e.g. BN/2024/XXXXX">
          </div>
          <div>
            <label>KRA PIN</label>
            <input type="text" name="kra_pin" value="<?= html((string)($_POST['kra_pin'] ?? '')) ?>" placeholder="e.g. A000XXXXXZ">
          </div>
        </div>

        <div class="form-row">
          <div>
            <label>WhatsApp Number</label>
            <input type="text" name="whatsapp" value="<?= html((string)($_POST['whatsapp'] ?? '')) ?>" placeholder="07XXXXXXXX">
          </div>
          <div>
            <label>Minimum Order Value (KES)</label>
            <input type="number" name="min_order_value" min="0" value="<?= html((string)($_POST['min_order_value'] ?? '0')) ?>">
          </div>
        </div>

        <div>
          <label>Business Address</label>
          <input type="text" name="address" value="<?= html((string)($_POST['address'] ?? '')) ?>" placeholder="Street, Building, Town">
        </div>

        <div>
          <label>Business Description</label>
          <textarea name="description" rows="3" maxlength="500" placeholder="Tell retailers what you sell and what makes you unique..."><?= html((string)($_POST['description'] ?? '')) ?></textarea>
        </div>

        <div style="padding:12px;background:rgba(201,168,76,.08);border:1px solid rgba(201,168,76,.3);border-radius:12px;font-size:13px;color:var(--muted);font-weight:900">
          ℹ️ Supplier accounts require admin approval before you can list products. You'll be notified by email once approved.
        </div>

        <?php else: ?>
        <!-- RETAILER SPECIFIC -->
        <div style="font-weight:900;font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;padding-bottom:4px;border-bottom:1px solid var(--line);margin-top:6px">
          Shop Details
        </div>

        <div class="form-row">
          <div>
            <label>Shop/Business Name *</label>
            <input type="text" name="shop_name" required value="<?= html((string)($_POST['shop_name'] ?? '')) ?>" placeholder="Your shop name">
          </div>
          <div>
            <label>Shop Type *</label>
            <select name="shop_type" required>
              <option value="">-- Select Type --</option>
              <?php foreach ($business_types_retailer as $bt): ?>
                <option value="<?= html($bt) ?>" <?= (($_POST['shop_type'] ?? '')===$bt)?'selected':'' ?>><?= html($bt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div>
            <label>Town/Area</label>
            <input type="text" name="town" value="<?= html((string)($_POST['town'] ?? '')) ?>" placeholder="e.g. Westlands, CBD">
          </div>
          <div>
            <label>KRA PIN (optional)</label>
            <input type="text" name="kra_pin" value="<?= html((string)($_POST['kra_pin'] ?? '')) ?>" placeholder="e.g. A000XXXXXZ">
          </div>
        </div>

        <div>
          <label>Delivery Address</label>
          <input type="text" name="address" value="<?= html((string)($_POST['address'] ?? '')) ?>" placeholder="Where should orders be delivered?">
        </div>
        <?php endif; ?>

        <!-- PASSWORD -->
        <div style="font-weight:900;font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;padding-bottom:4px;border-bottom:1px solid var(--line);margin-top:6px">
          Security
        </div>

        <div class="form-row">
          <div>
            <label>Password *</label>
            <input type="password" name="password" required minlength="8" placeholder="Min 8 characters">
          </div>
          <div>
            <label>Confirm Password *</label>
            <input type="password" name="confirm_password" required placeholder="Repeat password">
          </div>
        </div>

        <button class="btn btn-primary" type="submit" style="justify-content:center;padding:14px;margin-top:4px">
          <?= $role_tab === 'supplier' ? '<i class="fa-solid fa-industry"></i> Register as Supplier' : '<i class="fa-solid fa-bag-shopping"></i> Create Retailer Account' ?>
        </button>

        <div style="display:flex;gap:10px;justify-content:center">
          <a class="btn" href="<?= html(BASE_URL) ?>/auth/login.php" style="padding:10px 14px;font-size:14px">Already have an account? Login</a>
        </div>
      </div>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
