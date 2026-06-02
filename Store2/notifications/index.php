<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

if (!is_logged_in()) redirect(BASE_URL . '/auth/login.php');

$pdo  = get_pdo();
$uid  = current_user_id();
$page_title = 'Notifications';

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Mark all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf   = (string)($_POST['csrf_token'] ?? '');
    $action = (string)($_POST['action'] ?? '');
    if (!empty($_SESSION['csrf_token']) && hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        if ($action === 'mark_all') {
            try { $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$uid]); } catch (Throwable $e) {}
            set_flash('success', 'All notifications marked as read.');
        } elseif ($action === 'mark_one') {
            $nid = (int)($_POST['notification_id'] ?? 0);
            try { $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([$nid, $uid]); } catch (Throwable $e) {}
        }
    }
    redirect(BASE_URL . '/notifications/index.php');
}

$notifs = [];
try {
    $s = $pdo->prepare("SELECT id, title, message, is_read, created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100");
    $s->execute([$uid]);
    $notifs = $s->fetchAll();
} catch (Throwable $e) {}

$unread = count(array_filter($notifs, fn($n) => !(int)$n['is_read']));

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Notifications</h2>
      <?php if ($unread > 0): ?>
        <div style="color:var(--muted);font-weight:900;margin-top:4px"><?= html((string)$unread) ?> unread</div>
      <?php endif; ?>
    </div>
    <?php if ($unread > 0): ?>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="mark_all">
        <button class="btn" type="submit" style="font-size:13px">✓ Mark All Read</button>
      </form>
    <?php endif; ?>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type']==='success'?'alert-success':'alert-error' ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <div style="margin-top:14px;display:grid;gap:10px">
    <?php if (empty($notifs)): ?>
      <div class="card" style="text-align:center;padding:40px;color:var(--muted);font-weight:900">
        <i class="fa-solid fa-bell"></i> No notifications yet.
      </div>
    <?php else: ?>
      <?php foreach ($notifs as $n): ?>
        <div class="card" style="<?= !(int)$n['is_read'] ? 'border-color:rgba(255,153,0,.4);background:rgba(255,153,0,.04)' : '' ?>">
          <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
            <div style="flex:1;min-width:0">
              <?php if (!empty($n['title'])): ?>
                <div style="font-weight:900;margin-bottom:4px"><?= html((string)$n['title']) ?></div>
              <?php endif; ?>
              <div style="color:var(--muted);font-weight:900;font-size:14px"><?= html((string)$n['message']) ?></div>
              <div style="font-size:12px;color:var(--muted);font-weight:900;margin-top:6px"><?= html((string)$n['created_at']) ?></div>
            </div>
            <?php if (!(int)$n['is_read']): ?>
              <form method="POST" style="flex-shrink:0">
                <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="mark_one">
                <input type="hidden" name="notification_id" value="<?= html((string)$n['id']) ?>">
                <button class="btn" type="submit" style="padding:7px 12px;font-size:12px">✓ Read</button>
              </form>
            <?php else: ?>
              <span style="font-size:12px;color:var(--muted);font-weight:900;white-space:nowrap">✓ Read</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>
