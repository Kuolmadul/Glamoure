<?php
require_once __DIR__ . '/include/helpers.php';
require_once __DIR__ . '/include/dbconnect.php';

if (!is_logged_in()) { redirect(BASE_URL . '/auth/login.php'); }

$pdo     = get_pdo();
$uid     = current_user_id();
$role    = current_role();
$page_title = 'Request Account Deletion';

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$error   = '';
$success = '';
$already = false;

// Check if already requested
try {
    $chk = $pdo->prepare("SELECT id, status FROM account_deletion_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $chk->execute([$uid]);
    $existing = $chk->fetch();
    if ($existing && $existing['status'] === 'pending') $already = true;
} catch (Throwable $e) {}

if (!$already && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf   = (string)($_POST['csrf_token'] ?? '');
    $reason = trim((string)($_POST['reason'] ?? ''));

    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) { http_response_code(403); exit('Invalid request.'); }

    try {
        $pdo->prepare("INSERT INTO account_deletion_requests (user_id, reason) VALUES (?, ?)")->execute([$uid, $reason]);

        // Notify admins
        $admins = $pdo->query("SELECT id FROM users WHERE role='admin' LIMIT 5")->fetchAll();
        $uName  = $pdo->prepare("SELECT name FROM users WHERE id=? LIMIT 1"); $uName->execute([$uid]); $uRow = $uName->fetch();
        foreach ($admins as $admin) {
            try { $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)')->execute([(int)$admin['id'], 'Account Deletion Request', ($uRow['name'] ?? 'A user') . ' (' . $role . ') has requested account deletion.']); } catch (Throwable $e) {}
        }
        $success = 'Your deletion request has been sent to admin. You will be notified once processed.';
        $already = true;
    } catch (Throwable $e) {
        $error = 'Could not submit request. Please try again.';
    }
}

require_once __DIR__ . '/include/header.php';
?>
<section class="page" style="padding-top:18px;max-width:600px">
  <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Request Account Deletion</h2>
  <div style="margin-top:6px;color:var(--muted);font-weight:900">Your request will be reviewed by admin before processing.</div>

  <?php if ($already && !$success): ?>
    <div class="alert alert-error" style="margin-top:16px"><i class="fa-solid fa-hourglass-half"></i> You already have a pending deletion request. Admin will contact you shortly.</div>
  <?php elseif ($success !== ''): ?>
    <div class="alert alert-success" style="margin-top:16px"><?= html($success) ?></div>
  <?php else: ?>
    <?php if ($error !== ''): ?><div class="alert alert-error" style="margin-top:16px"><?= html($error) ?></div><?php endif; ?>
    <div class="card" style="margin-top:16px">
      <div style="padding:14px;border:1px solid rgba(255,80,80,.3);border-radius:14px;margin-bottom:16px;color:rgba(255,80,80,.9);font-weight:900;font-size:13px">
        <i class="fa-solid fa-triangle-exclamation"></i> Warning: Account deletion is permanent. All your data including orders, products, and messages will be removed.
      </div>
      <form method="POST" style="display:grid;gap:14px">
        <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
        <div>
          <label>Reason for deletion (optional)</label>
          <textarea name="reason" rows="4" maxlength="1000" placeholder="Let us know why you're leaving..."></textarea>
        </div>
        <button class="btn" type="submit" style="padding:14px;justify-content:center;border-color:rgba(255,80,80,.6);color:rgba(255,80,80,.9)" onclick="return confirm('Are you sure you want to request account deletion? This cannot be undone.')">
          Submit Deletion Request
        </button>
      </form>
    </div>
  <?php endif; ?>

  <div style="margin-top:14px"><a class="btn" href="<?= html(BASE_URL) ?>/<?= html($role) ?>/dashboard.php">Cancel — Go Back</a></div>
</section>
<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body>
</html>
