<?php
require_once __DIR__ . '/include/helpers.php';
require_once __DIR__ . '/include/dbconnect.php';

if (!is_logged_in()) { redirect(BASE_URL . '/auth/login.php'); }

$pdo         = get_pdo();
$page_title  = 'Submit a Report';
$reporter_id = current_user_id();
$role        = current_role();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$reported_id_param = (int)($_GET['reported_id'] ?? 0);
$type_param        = (string)($_GET['type'] ?? '');

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) { http_response_code(403); exit('Invalid request.'); }

    $report_type = (string)($_POST['report_type'] ?? 'other');
    $subject     = trim((string)($_POST['subject'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $reported_id = (int)($_POST['reported_id'] ?? 0);

    $allowed_types = ['sue','delivery','account','product','other'];
    if (!in_array($report_type, $allowed_types, true)) $report_type = 'other';

    if ($subject === '')     $error = 'Subject is required.';
    elseif ($description === '') $error = 'Description is required.';
    else {
        try {
            $pdo->prepare('INSERT INTO reports (reporter_id, reported_id, report_type, subject, description) VALUES (?, ?, ?, ?, ?)')->execute([$reporter_id, $reported_id ?: null, $report_type, $subject, $description]);

            // Notify admin
            try {
                $adminIds = $pdo->query("SELECT id FROM users WHERE role='admin' LIMIT 5")->fetchAll();
                foreach ($adminIds as $admin) {
                    $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)')->execute([(int)$admin['id'], 'New Report Submitted', 'A new report was submitted: ' . $subject]);
                }
            } catch (Throwable $e) {}

            $success = 'Your report has been submitted. Admin will review it shortly.';
        } catch (Throwable $e) {
            $error = 'Could not submit report. Please try again.';
        }
    }
}

// Get suppliers/retailers for dropdown (who to report)
$reportable = [];
try {
    if ($role === 'retailer') {
        $s = $pdo->query("SELECT id, name, role FROM users WHERE role IN ('supplier') AND is_active=1 ORDER BY name ASC");
    } else {
        $s = $pdo->query("SELECT id, name, role FROM users WHERE role IN ('retailer','supplier') AND is_active=1 ORDER BY name ASC");
    }
    $reportable = $s ? $s->fetchAll() : [];
} catch (Throwable $e) {}

require_once __DIR__ . '/include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Submit a Report</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Report a supplier, delivery issue, or other concern</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/<?= html($role) ?>/dashboard.php">Back</a>
  </div>

  <?php if ($success !== ''): ?>
    <div class="alert alert-success" style="margin-top:16px"><?= html($success) ?></div>
  <?php else: ?>
    <?php if ($error !== ''): ?>
      <div class="alert alert-error" style="margin-top:16px"><?= html($error) ?></div>
    <?php endif; ?>

    <div class="card" style="margin-top:16px">
      <form method="POST" style="display:grid;gap:14px">
        <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">

        <div>
          <label>Report Type</label>
          <select name="report_type" required>
            <option value="sue" <?= ($type_param==='sue')?'selected':'' ?>><i class="fa-solid fa-scale-balanced"></i> Sue / Legal Complaint</option>
            <option value="delivery" <?= ($type_param==='delivery')?'selected':'' ?>><i class="fa-solid fa-truck"></i> Delivery Issue</option>
            <option value="product" <?= ($type_param==='product')?'selected':'' ?>><i class="fa-solid fa-box"></i> Product Issue</option>
            <option value="account" <?= ($type_param==='account')?'selected':'' ?>><i class="fa-solid fa-user"></i> Account / Fraud</option>
            <option value="other">Other</option>
          </select>
        </div>

        <div>
          <label>Who are you reporting? (optional)</label>
          <select name="reported_id">
            <option value="">-- Select a user (optional) --</option>
            <?php foreach ($reportable as $u): ?>
              <option value="<?= html((string)$u['id']) ?>" <?= ($reported_id_param===(int)$u['id'])?'selected':'' ?>>
                <?= html((string)$u['name']) ?> (<?= html((string)$u['role']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label>Subject</label>
          <input type="text" name="subject" required maxlength="255" placeholder="Brief description of the issue" value="<?= html((string)($_POST['subject'] ?? '')) ?>">
        </div>

        <div>
          <label>Full Description</label>
          <textarea name="description" rows="6" required maxlength="3000" placeholder="Explain in detail what happened, when, and what outcome you expect..."><?= html((string)($_POST['description'] ?? '')) ?></textarea>
        </div>

        <button class="btn btn-primary" type="submit" style="padding:14px;justify-content:center">Submit Report</button>
      </form>
    </div>
  <?php endif; ?>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body>
</html>
