<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';
require_role('admin');

$pdo        = get_pdo();
$page_title = 'Reports';

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Handle report actions (resolve, dismiss)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf      = (string)($_POST['csrf_token'] ?? '');
    $action    = (string)($_POST['action'] ?? '');
    $report_id = (int)($_POST['report_id'] ?? 0);

    if (!empty($_SESSION['csrf_token']) && hash_equals((string)$_SESSION['csrf_token'], $csrf) && $report_id > 0) {
        if ($action === 'resolve') {
            $pdo->prepare("UPDATE reports SET status='resolved', resolved_at=NOW() WHERE id=? LIMIT 1")->execute([$report_id]);
            set_flash('success', 'Report resolved.');
        } elseif ($action === 'dismiss') {
            $pdo->prepare("UPDATE reports SET status='dismissed', resolved_at=NOW() WHERE id=? LIMIT 1")->execute([$report_id]);
            set_flash('success', 'Report dismissed.');
        }
    }
    redirect(BASE_URL . '/admin/reports.php');
}

$filter = (string)($_GET['status'] ?? 'open');
$allowed = ['all','open','resolved','dismissed'];
if (!in_array($filter, $allowed, true)) $filter = 'open';

$where = $filter === 'all' ? '1=1' : "r.status = '{$filter}'";
$reports = [];
try {
    $stmt = $pdo->prepare("SELECT r.id, r.report_type, r.subject, r.description, r.status, r.created_at, r.resolved_at, reporter.name AS reporter_name, reporter.role AS reporter_role, reported.name AS reported_name, reported.role AS reported_role FROM reports r JOIN users reporter ON reporter.id = r.reporter_id LEFT JOIN users reported ON reported.id = r.reported_id WHERE {$where} ORDER BY r.created_at DESC LIMIT 200");
    $stmt->execute();
    $reports = $stmt->fetchAll();
} catch (Throwable $e) {}

// Stats
$stats = [];
try {
    $s = $pdo->query("SELECT status, COUNT(*) AS cnt FROM reports GROUP BY status")->fetchAll();
    foreach ($s as $row) $stats[$row['is_active']] = (int)$row['cnt'];
} catch (Throwable $e) {}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900">Reports</h2>
      <div style="margin-top:6px;color:var(--muted);font-weight:900">Complaints and disputes from users</div>
    </div>
    <a class="btn" href="<?= html(BASE_URL) ?>/admin/dashboard.php">Dashboard</a>
  </div>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type']==='success'?'alert-success':'alert-error' ?>" style="margin-top:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <!-- Stats -->
  <div style="margin-top:16px;display:flex;gap:12px;flex-wrap:wrap">
    <?php foreach (['open'=>['#f59e0b','Open'],'resolved'=>['#10b981','Resolved'],'dismissed'=>['#6b7280','Dismissed']] as $s=>[$col,$label]): ?>
      <div class="card" style="flex:1;min-width:120px;padding:14px;text-align:center">
        <div style="font-size:1.6rem;font-weight:900;color:<?= html($col) ?>"><?= html((string)($stats[$s]??0)) ?></div>
        <div style="color:var(--muted);font-weight:900;font-size:12px;margin-top:4px"><?= html($label) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Filter -->
  <div class="card" style="margin-top:14px">
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <?php foreach ($allowed as $s): ?>
        <a class="btn <?= $filter===$s?'btn-primary':'' ?>" href="?status=<?= html($s) ?>"><?= html(ucfirst($s)) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Reports list -->
  <div style="margin-top:14px;display:grid;gap:12px">
    <?php if (empty($reports)): ?>
      <div class="card" style="text-align:center;padding:30px;color:var(--muted);font-weight:900">No reports found.</div>
    <?php else: ?>
      <?php foreach ($reports as $r): ?>
        <?php
          $typeColors = ['sue'=>'#ef4444','delivery'=>'#f59e0b','account'=>'#3b82f6','product'=>'#8b5cf6','other'=>'#6b7280'];
          $typeColor  = $typeColors[$r['report_type']] ?? '#6b7280';
        ?>
        <div class="card">
          <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div>
              <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                <span style="padding:3px 10px;border-radius:999px;font-size:11px;font-weight:900;background:<?= html($typeColor) ?>22;color:<?= html($typeColor) ?>;border:1px solid <?= html($typeColor) ?>44;text-transform:uppercase"><?= html((string)$r['report_type']) ?></span>
                <span style="font-weight:900;font-size:1rem"><?= html((string)$r['subject']) ?></span>
              </div>
              <div style="margin-top:8px;color:var(--muted);font-weight:900;font-size:13px;line-height:1.5"><?= html((string)$r['description']) ?></div>
              <div style="margin-top:10px;display:flex;gap:16px;flex-wrap:wrap">
                <div style="font-size:12px;color:var(--muted);font-weight:900">
                  <strong>Reporter:</strong> <?= html((string)$r['reporter_name']) ?> (<?= html((string)$r['reporter_role']) ?>)
                </div>
                <?php if ($r['reported_name']): ?>
                  <div style="font-size:12px;color:var(--muted);font-weight:900">
                    <strong>Against:</strong> <?= html((string)$r['reported_name']) ?> (<?= html((string)$r['reported_role']) ?>)
                  </div>
                <?php endif; ?>
                <div style="font-size:12px;color:var(--muted);font-weight:900"><?= html((string)$r['created_at']) ?></div>
              </div>
            </div>
            <?php if ($r['status'] === 'open'): ?>
              <div style="display:flex;flex-direction:column;gap:8px">
                <form method="POST">
                  <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                  <input type="hidden" name="report_id" value="<?= html((string)$r['id']) ?>">
                  <input type="hidden" name="action" value="resolve">
                  <button class="btn btn-primary" type="submit" style="padding:8px 14px;font-size:13px;width:100%">✓ Resolve</button>
                </form>
                <form method="POST">
                  <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
                  <input type="hidden" name="report_id" value="<?= html((string)$r['id']) ?>">
                  <input type="hidden" name="action" value="dismiss">
                  <button class="btn" type="submit" style="padding:8px 14px;font-size:13px;width:100%">Dismiss</button>
                </form>
              </div>
            <?php else: ?>
              <span style="padding:4px 12px;border-radius:999px;font-size:12px;font-weight:900;background:var(--line);color:var(--muted);align-self:flex-start"><?= html(ucfirst((string)$r['status'])) ?></span>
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
