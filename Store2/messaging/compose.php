<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

if (!is_logged_in()) redirect(BASE_URL . '/auth/login.php');
if (current_role() !== 'retailer') redirect(BASE_URL . '/messaging/inbox.php');

$pdo        = get_pdo();
$page_title = 'New Message';

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Pre-select supplier if passed via GET (e.g. from supplier profile page)
$preselect_supplier = (int)($_GET['supplier_id'] ?? 0);

// Fetch all active suppliers
$suppliers = [];
try {
    $s = $pdo->query(
        "SELECT u.id, u.name, sp.company_name
         FROM users u
         LEFT JOIN supplier_profiles sp ON sp.user_id = u.id
         WHERE u.role = 'supplier' AND u.is_active = 1
         ORDER BY COALESCE(sp.company_name, u.name) ASC"
    );
    $suppliers = $s->fetchAll();
} catch (Throwable $e) {}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf        = (string)($_POST['csrf_token'] ?? '');
    $supplier_id = (int)($_POST['supplier_id'] ?? 0);
    $body        = trim((string)($_POST['body'] ?? ''));

    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403); exit('Invalid request.');
    }

    if ($supplier_id <= 0) { $error = 'Please select a supplier.'; }
    elseif ($body === '')  { $error = 'Please enter a message.'; }
    else {
        $uid         = current_user_id();
        $retailer_id = $uid;

        // Find or create conversation
        $s = $pdo->prepare('SELECT id FROM conversations WHERE retailer_id=? AND supplier_id=? LIMIT 1');
        $s->execute([$retailer_id, $supplier_id]);
        $conv = $s->fetch();

        if ($conv) {
            $conv_id = (int)$conv['id'];
            $pdo->prepare('UPDATE conversations SET last_message=?, last_message_at=NOW() WHERE id=?')
                ->execute([$body, $conv_id]);
        } else {
            $pdo->prepare('INSERT INTO conversations (retailer_id, supplier_id, last_message, last_message_at) VALUES (?,?,?,NOW())')
                ->execute([$retailer_id, $supplier_id, $body]);
            $conv_id = (int)$pdo->lastInsertId();
        }

        $pdo->prepare('INSERT INTO messages (conversation_id, sender_id, body, is_read) VALUES (?,?,?,0)')
            ->execute([$conv_id, $uid, $body]);

        // Notify supplier
        try {
            $nameRow = $pdo->prepare('SELECT name FROM users WHERE id=? LIMIT 1');
            $nameRow->execute([$uid]);
            $myName = (string)($nameRow->fetch()['name'] ?? 'A retailer');
            $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)')
                ->execute([$supplier_id, '<i class="fa-solid fa-comment"></i> New Message from ' . $myName, mb_substr($body, 0, 120)]);
        } catch (Throwable $e) {}

        flash('success', 'Message sent!');
        redirect(BASE_URL . '/messaging/inbox.php?conv=' . $conv_id);
    }
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px;max-width:600px;margin:0 auto">
  <a class="btn" href="/Store2/messaging/inbox.php" style="margin-bottom:16px;display:inline-flex">&larr; Back to Inbox</a>

  <div class="card" style="padding:28px">
    <h2 style="font-size:1.4rem;font-weight:900;margin-bottom:20px"><i class="fa-solid fa-comment"></i> New Message</h2>

    <?php if ($error): ?>
      <div class="alert alert-error" style="margin-bottom:16px"><?= html($error) ?></div>
    <?php endif; ?>

    <form method="POST" style="display:grid;gap:14px">
      <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">

      <div>
        <label>To (Supplier) *</label>
        <select name="supplier_id" required>
          <option value="">-- Select a Supplier --</option>
          <?php foreach ($suppliers as $sup): ?>
            <?php $dispName = !empty($sup['company_name']) ? $sup['company_name'] : $sup['name']; ?>
            <option value="<?= html((string)$sup['id']) ?>"
              <?= ((int)($sup['id']) === $preselect_supplier || (int)($_POST['supplier_id'] ?? 0) === (int)$sup['id']) ? 'selected' : '' ?>>
              <?= html($dispName) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Message *</label>
        <textarea name="body" rows="5" required placeholder="Hi, I'm interested in your products..."><?= html((string)($_POST['body'] ?? '')) ?></textarea>
      </div>

      <button class="btn btn-primary" type="submit" style="justify-content:center;padding:14px">Send Message</button>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>