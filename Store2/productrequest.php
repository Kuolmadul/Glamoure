<?php
require_once __DIR__ . '/include/helpers.php';
require_role('retailer');

$pdo = get_pdo();
$rid = current_user_id();

$error = '';
$success = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name = trim((string)($_POST['product_name'] ?? ''));
    $desc = trim((string)($_POST['description'] ?? ''));

    if ($name === '') {
        $error = 'Product name is required.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO product_requests (retailer_id, product_name, description, status, created_at) VALUES (?, ?, ?, "open", NOW())');
        $stmt->execute([$rid, $name, $desc]);
        $success = 'Request submitted.';
    }
}

$page_title = 'Product Request';
require_once __DIR__ . '/include/header.php';
?>
<section class="page">
  <div style="padding-top:18px">
    <h1 style="font-size:clamp(1.6rem,3vw,2rem);font-weight:900;margin-bottom:12px">Request a Product</h1>

    <?php if ($error !== ''): ?><div class="alert alert-error"><?= html($error) ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="alert alert-success"><?= html($success) ?></div><?php endif; ?>

    <form method="POST" class="card" style="max-width:720px;margin:0 auto;display:grid;gap:12px">
      <div>
        <label>Product name</label>
        <input type="text" name="product_name" maxlength="200" required value="<?= html((string)($_POST['product_name'] ?? '')) ?>">
      </div>
      <div>
        <label>Description</label>
        <textarea name="description" rows="5" maxlength="2000"><?= html((string)($_POST['description'] ?? '')) ?></textarea>
      </div>
      <button class="btn btn-primary" type="submit">Submit Request</button>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body></html>

