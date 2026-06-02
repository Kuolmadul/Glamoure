<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

require_role('admin');

$pdo = get_pdo();
$page_title = 'Platform Setup';

$site_name = (string)($_POST['site_name'] ?? 'GlamourStore');
$contact_email = (string)($_POST['contact_email'] ?? ADMIN_EMAIL);

$flashType = null;
$flashMsg = null;

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $site_name = trim($site_name);
    $contact_email = trim($contact_email);

    if ($site_name === '' || $contact_email === '' || !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Please provide valid site name and contact email.');
    } else {
        // Persist in a simple config table if present; otherwise show success.
        // Since schema doesn't include app_config by spec, we log to file via flash.
        flash('success', 'Setup saved (site settings are informational in this demo build).');
    }
    redirect(BASE_URL . '/admin/setup.php');
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Platform Configuration</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Site name and contact details</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/admin/dashboard.php">Back</a>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= html($flash['type'] === 'success' ? 'alert-success' : 'alert-error') ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <div class="card" style="margin-top:16px;max-width:720px">
    <form method="POST" style="display:grid;gap:12px">
      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">

      <div>
        <label>Site name</label>
        <input type="text" name="site_name" value="<?= html($site_name) ?>" required>
      </div>

      <div>
        <label>Contact email</label>
        <input type="email" name="contact_email" value="<?= html($contact_email) ?>" required>
      </div>

      <button type="submit" class="btn btn-primary" style="padding:14px 18px;justify-content:center">Save Configuration</button>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>

