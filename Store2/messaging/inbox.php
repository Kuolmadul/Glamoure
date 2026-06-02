<?php
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/dbconnect.php';

if (!is_logged_in()) redirect(BASE_URL . '/auth/login.php');

$pdo         = get_pdo();
$page_title  = 'Inbox';
$uid         = current_user_id();
$role        = current_role();

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// ── Handle send/reply ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        http_response_code(403); exit('Invalid request.');
    }

    $other_id = (int)($_POST['other_user_id'] ?? 0);
    $body     = trim((string)($_POST['body'] ?? ''));

    if ($other_id > 0 && $body !== '') {
        // Determine retailer/supplier IDs
        if ($role === 'retailer') { $retailer_id = $uid; $supplier_id = $other_id; }
        elseif ($role === 'supplier') { $retailer_id = $other_id; $supplier_id = $uid; }
        else { $retailer_id = $uid; $supplier_id = $other_id; } // admin fallback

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

        // Insert message
        $pdo->prepare('INSERT INTO messages (conversation_id, sender_id, body, is_read) VALUES (?,?,?,0)')
            ->execute([$conv_id, $uid, $body]);

        // Notify recipient
        try {
            $senderName = $pdo->prepare('SELECT name FROM users WHERE id=? LIMIT 1');
            $senderName->execute([$uid]);
            $name = (string)($senderName->fetch()['name'] ?? 'Someone');
            $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)')
                ->execute([$other_id, '<i class="fa-solid fa-comment"></i> New Message from ' . $name, mb_substr($body, 0, 120)]);
        } catch (Throwable $e) {}

        flash('success', 'Message sent.');
    }
    redirect(BASE_URL . '/messaging/inbox.php?conv=' . ($conv_id ?? 0));
}

// ── Mark messages as read when opening a conversation ─────────────────────
$active_conv_id = (int)($_GET['conv'] ?? 0);

// ── Fetch all conversations for sidebar ───────────────────────────────────
$conversations = [];
try {
    if ($role === 'retailer') {
        $s = $pdo->prepare(
            "SELECT c.id, c.last_message, c.last_message_at,
                    u.id AS other_id, u.name AS other_name,
                    sp.company_name,
                    (SELECT COUNT(*) FROM messages m WHERE m.conversation_id=c.id AND m.sender_id != ? AND m.is_read=0) AS unread
             FROM conversations c
             JOIN users u ON u.id = c.supplier_id
             LEFT JOIN supplier_profiles sp ON sp.user_id = u.id
             WHERE c.retailer_id = ?
             ORDER BY c.last_message_at DESC"
        );
        $s->execute([$uid, $uid]);
    } elseif ($role === 'supplier') {
        $s = $pdo->prepare(
            "SELECT c.id, c.last_message, c.last_message_at,
                    u.id AS other_id, u.name AS other_name,
                    NULL AS company_name,
                    (SELECT COUNT(*) FROM messages m WHERE m.conversation_id=c.id AND m.sender_id != ? AND m.is_read=0) AS unread
             FROM conversations c
             JOIN users u ON u.id = c.retailer_id
             WHERE c.supplier_id = ?
             ORDER BY c.last_message_at DESC"
        );
        $s->execute([$uid, $uid]);
    } else {
        // Admin sees all
        $s = $pdo->query(
            "SELECT c.id, c.last_message, c.last_message_at,
                    r.name AS retailer_name, sup.name AS supplier_name,
                    NULL AS other_id, NULL AS other_name, NULL AS company_name, 0 AS unread
             FROM conversations c
             JOIN users r ON r.id = c.retailer_id
             JOIN users sup ON sup.id = c.supplier_id
             ORDER BY c.last_message_at DESC LIMIT 100"
        );
    }
    $conversations = $s->fetchAll();
} catch (Throwable $e) { $conversations = []; }

// ── Fetch messages for active conversation ─────────────────────────────────
$thread = [];
$other_user = null;
if ($active_conv_id > 0) {
    try {
        // Verify user belongs to this conversation
        $chk = $pdo->prepare('SELECT retailer_id, supplier_id FROM conversations WHERE id=? LIMIT 1');
        $chk->execute([$active_conv_id]);
        $conv_row = $chk->fetch();
        if ($conv_row && ($conv_row['retailer_id'] == $uid || $conv_row['supplier_id'] == $uid || $role === 'admin')) {
            // Mark as read
            $pdo->prepare('UPDATE messages SET is_read=1 WHERE conversation_id=? AND sender_id != ?')
                ->execute([$active_conv_id, $uid]);

            // Get other user
            $other_id = ($conv_row['retailer_id'] == $uid) ? $conv_row['supplier_id'] : $conv_row['retailer_id'];
            $ou = $pdo->prepare('SELECT id, name FROM users WHERE id=? LIMIT 1');
            $ou->execute([$other_id]);
            $other_user = $ou->fetch();

            // Get messages
            $ms = $pdo->prepare(
                'SELECT m.id, m.sender_id, m.body, m.is_read, m.created_at, u.name AS sender_name
                 FROM messages m JOIN users u ON u.id = m.sender_id
                 WHERE m.conversation_id = ?
                 ORDER BY m.created_at ASC'
            );
            $ms->execute([$active_conv_id]);
            $thread = $ms->fetchAll();
        }
    } catch (Throwable $e) { $thread = []; }
}

require_once __DIR__ . '/../include/header.php';
?>
<section class="page" style="padding-top:18px">
  <h2 style="font-size:clamp(1.4rem,2.2vw,2rem);font-weight:900;margin-bottom:16px">
    <i class="fa-solid fa-comment"></i> Inbox
    <?php if ($role === 'retailer'): ?>
      <a class="btn" href="/Store2/messaging/compose.php" style="font-size:13px;margin-left:12px;vertical-align:middle">+ New Message</a>
    <?php endif; ?>
  </h2>

  <?php if ($flash = get_flash()): ?>
    <div class="alert <?= $flash['type']==='success'?'alert-success':'alert-error' ?>" style="margin-bottom:14px"><?= html((string)$flash['message']) ?></div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:280px 1fr;gap:16px;min-height:500px" class="inbox-grid">

    <!-- Conversation List -->
    <div class="card" style="padding:0;overflow:hidden;display:flex;flex-direction:column">
      <div style="padding:14px 16px;border-bottom:1px solid var(--line);font-weight:900;font-size:13px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em">
        Conversations
      </div>
      <?php if (empty($conversations)): ?>
        <div style="padding:24px;text-align:center;color:var(--muted);font-weight:900;font-size:13px">
          No conversations yet.
          <?php if ($role === 'retailer'): ?>
            <br><a href="/Store2/messaging/compose.php" style="color:var(--gold)">Start one →</a>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <?php foreach ($conversations as $c): ?>
          <?php
            $isActive = ((int)$c['id'] === $active_conv_id);
            $displayName = !empty($c['company_name']) ? $c['company_name'] : ($c['other_name'] ?? ($c['retailer_name'] . ' ↔ ' . $c['supplier_name']));
            $unread = (int)($c['unread'] ?? 0);
          ?>
          <a href="/Store2/messaging/inbox.php?conv=<?= (int)$c['id'] ?>"
             style="display:block;padding:13px 16px;border-bottom:1px solid var(--line);text-decoration:none;
                    <?= $isActive ? 'background:rgba(212,165,66,.08);border-left:3px solid var(--gold)' : 'border-left:3px solid transparent' ?>">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:6px">
              <div style="font-weight:900;font-size:14px;color:<?= $isActive ? 'var(--gold)' : 'var(--fg)' ?>"><?= html($displayName) ?></div>
              <?php if ($unread > 0): ?>
                <span style="background:var(--gold);color:#000;border-radius:999px;padding:1px 7px;font-size:11px;font-weight:900;white-space:nowrap"><?= $unread ?></span>
              <?php endif; ?>
            </div>
            <?php if (!empty($c['last_message'])): ?>
              <div style="color:var(--muted);font-size:12px;font-weight:900;margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                <?= html(mb_substr((string)$c['last_message'], 0, 50)) ?>
              </div>
            <?php endif; ?>
            <?php if (!empty($c['last_message_at'])): ?>
              <div style="color:var(--muted);font-size:11px;font-weight:900;margin-top:3px"><?= html(date('d M, H:i', strtotime((string)$c['last_message_at']))) ?></div>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Message Thread -->
    <div class="card" style="padding:0;display:flex;flex-direction:column;overflow:hidden">
      <?php if ($active_conv_id > 0 && $other_user): ?>
        <!-- Thread header -->
        <div style="padding:14px 18px;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:12px">
          <div>
            <div style="font-weight:900"><?= html((string)$other_user['name']) ?></div>
            <div style="font-size:12px;color:var(--muted);font-weight:900">Conversation</div>
          </div>
        </div>

        <!-- Messages -->
        <div style="flex:1;overflow-y:auto;padding:18px;display:flex;flex-direction:column;gap:12px;max-height:420px" id="thread">
          <?php if (empty($thread)): ?>
            <div style="text-align:center;color:var(--muted);font-weight:900;padding:40px">No messages yet. Say hello!</div>
          <?php else: ?>
            <?php foreach ($thread as $m): ?>
              <?php $isMine = ((int)$m['sender_id'] === $uid); ?>
              <div style="display:flex;flex-direction:column;align-items:<?= $isMine ? 'flex-end' : 'flex-start' ?>">
                <div style="max-width:75%;padding:11px 15px;border-radius:<?= $isMine ? '18px 18px 4px 18px' : '18px 18px 18px 4px' ?>;
                            background:<?= $isMine ? 'var(--gold)' : 'rgba(255,255,255,.06)' ?>;
                            color:<?= $isMine ? '#000' : 'var(--fg)' ?>;
                            font-weight:900;font-size:14px;line-height:1.5">
                  <?= html((string)$m['body']) ?>
                </div>
                <div style="font-size:11px;color:var(--muted);font-weight:900;margin-top:3px">
                  <?= html($isMine ? 'You' : (string)$m['sender_name']) ?> · <?= html(date('d M, H:i', strtotime((string)$m['created_at']))) ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- Reply box -->
        <?php if ($role !== 'admin'): ?>
        <div style="padding:14px 18px;border-top:1px solid var(--line)">
          <form method="POST" style="display:flex;gap:10px;align-items:flex-end">
            <input type="hidden" name="csrf_token" value="<?= html((string)$_SESSION['csrf_token']) ?>">
            <input type="hidden" name="other_user_id" value="<?= html((string)$other_user['id']) ?>">
            <div style="flex:1">
              <textarea name="body" rows="2" placeholder="Type a message..." required
                        style="margin:0;resize:none"></textarea>
            </div>
            <button class="btn btn-primary" type="submit" style="padding:12px 18px;white-space:nowrap">Send ↑</button>
          </form>
        </div>
        <?php endif; ?>

      <?php elseif ($role === 'retailer'): ?>
        <div style="flex:1;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:14px;color:var(--muted);font-weight:900">
          <div style="font-size:2rem"><i class="fa-solid fa-comment"></i></div>
          <div>Select a conversation or</div>
          <a class="btn btn-primary" href="/Store2/messaging/compose.php">+ Message a Supplier</a>
        </div>
      <?php else: ?>
        <div style="flex:1;display:flex;align-items:center;justify-content:center;color:var(--muted);font-weight:900">
          Select a conversation to view messages.
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<script>
// Auto-scroll thread to bottom
var thread = document.getElementById('thread');
if (thread) thread.scrollTop = thread.scrollHeight;
</script>

<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>