<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('retailer');

$pdo         = get_pdo();
$page_title  = 'Request for Quote';
$retailer_id = current_user_id();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$categories = [];
try { $categories = $pdo->query("SELECT name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable $e) {}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf        = (string)($_POST['csrf_token'] ?? '');
    $title       = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $category    = trim((string)($_POST['category'] ?? ''));
    $quantity    = (int)($_POST['quantity'] ?? 0);
    $budget      = (float)($_POST['budget'] ?? 0);
    $deadline    = trim((string)($_POST['deadline'] ?? ''));

    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) { http_response_code(403); exit('Invalid.'); }

    if ($title === '')       $error = 'Title is required.';
    elseif ($description==='') $error = 'Description is required.';
    elseif ($quantity <= 0)  $error = 'Quantity must be greater than 0.';
    else {
        try {
            $pdo->prepare("INSERT INTO rfq_requests (retailer_id, title, description, category, quantity_needed, budget_per_unit, deadline, status) VALUES (?,?,?,?,?,?,?,'open')")->execute([$retailer_id, $title, $description, $category, $quantity, $budget ?: null, $deadline ?: null]);
            $suppliers = $pdo->query("SELECT id FROM users WHERE role='supplier' AND is_active=1")->fetchAll();
            foreach ($suppliers as $sup) {
                try { $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")->execute([(int)$sup['id'], 'New RFQ Posted', 'A retailer is requesting quotes for: ' . $title]); } catch (Throwable $e) {}
            }
            set_flash('success', 'RFQ posted! Suppliers will respond shortly.');
            redirect(BASE_URL . '/rfq/my_rfqs.php');
        } catch (Throwable $e) {
            $error = 'Could not post RFQ: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px;max-width:620px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-bottom:16px">
    <div>
      <h2 style="font-size:clamp(1.3rem,2vw,1.8rem);font-weight:900"><i class="fa-solid fa-clipboard"></i> Request for Quote</h2>
      <div style="color:var(--muted);font-weight:900;margin-top:4px">Tell suppliers exactly what you need</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn" href="/Store2/rfq/my_rfqs.php">My RFQs</a>
      <a class="btn" href="/Store2/retailer/dashboard.php">Dashboard</a>
    </div>
  </div>

  <?php if ($error !== ''): ?><div class="alert alert-error" style="margin-bottom:14px"><?= html($error) ?></div><?php endif; ?>
  <?php if ($flash = get_flash()): ?><div class="alert alert-success" style="margin-bottom:14px"><?= html((string)$flash['message']) ?></div><?php endif; ?>

  <div class="card">
    <form method="POST" style="display:grid;gap:14px">
      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
      <div><label>What do you need? *</label><input type="text" name="title" required maxlength="200" placeholder="e.g. 500 units of ladies summer dresses" value="<?= html((string)($_POST['title']??'')) ?>"></div>
      <div class="form-row">
        <div><label>Category</label>
          <select name="category"><option value="">-- Any category --</option>
            <?php foreach ($categories as $c): ?><option value="<?= html($c) ?>" <?= (($_POST['category']??'')===$c)?'selected':'' ?>><?= html($c) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div><label>Quantity Needed *</label><input type="number" name="quantity" min="1" required value="<?= html((string)($_POST['quantity']??'')) ?>" placeholder="e.g. 500"></div>
      </div>
      <div class="form-row">
        <div><label>Max Budget per Unit (KES)</label><input type="number" name="budget" min="0" step="0.01" value="<?= html((string)($_POST['budget']??'')) ?>" placeholder="e.g. 800"></div>
        <div><label>Response Deadline</label><input type="date" name="deadline" value="<?= html((string)($_POST['deadline']??'')) ?>" min="<?= date('Y-m-d') ?>"></div>
      </div>
      <div><label>Detailed Description *</label><textarea name="description" rows="5" required maxlength="2000" placeholder="Colors, sizes, materials, quality requirements, delivery location..."><?= html((string)($_POST['description']??'')) ?></textarea></div>
      <div style="padding:12px;background:rgba(255,153,0,.08);border:1px solid rgba(255,153,0,.3);border-radius:12px;font-size:13px;color:var(--muted);font-weight:900"><i class="fa-solid fa-lightbulb"></i> All active suppliers will be notified and can submit quotes for you to review.</div>
      <button class="btn btn-primary" type="submit" style="padding:14px;justify-content:center"><i class="fa-solid fa-upload"></i> Post RFQ to All Suppliers</button>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
