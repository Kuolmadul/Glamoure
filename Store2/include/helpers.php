<?php
// ══════════════════════════════════════════════════════════════════
//  GlamourStore — Session & Helper Bootstrap
//  Single source of truth for session management.
//  No other file should call session_start().
// ══════════════════════════════════════════════════════════════════

if (session_status() === PHP_SESSION_NONE) {
    // Set lifetime BEFORE session_start — critical order
    ini_set('session.cookie_httponly',  '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime',   2592000);  // 30 days
    ini_set('session.cookie_lifetime',  2592000);  // 30 days

    session_set_cookie_params([
        'lifetime' => 2592000,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

// Refresh session cookie on every authenticated page load
if (!empty($_SESSION['user_id']) && !headers_sent()) {
    $_SESSION['last_active'] = time();
    setcookie(session_name(), session_id(), time() + 2592000, '/', '', false, true);
}

// ── Helper Functions ──────────────────────────────────────────────

function is_logged_in(): bool {
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

function current_user_id(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

function current_role(): string {
    return (string)($_SESSION['user_role'] ?? '');
}

function redirect(string $path): void {
    if (!headers_sent()) {
        header('Location: ' . $path, true, 302);
    } else {
        echo '<script>window.location.href=' . json_encode($path) . ';</script>';
    }
    exit;
}

function html(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function require_role(string $role): void {
    $expected = strtolower(trim($role));

    if (!is_logged_in()) {
        redirect('/Store2/auth/login.php');
        return;
    }

    $current = strtolower(trim(current_role()));

    try {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare('SELECT role, is_active FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([current_user_id()]);
        $row  = $stmt->fetch();
        if ($row) {
            $current = strtolower(trim((string)$row['role']));
            $_SESSION['user_role'] = $current;
            if ((int)($row['is_active'] ?? 1) !== 1) {
                session_destroy();
                redirect('/Store2/auth/login.php');
                return;
            }
        }
    } catch (Throwable $e) {}

    if ($current !== $expected) {
        http_response_code(403);
        $dest = '/Store2/index.php';
        if ($current === 'admin')    $dest = '/Store2/admin/dashboard.php';
        if ($current === 'supplier') $dest = '/Store2/supplier/dashboard.php';
        if ($current === 'retailer') $dest = '/Store2/retailer/dashboard.php';
        ?>
        <!doctype html><html lang="en"><head><meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Access Denied</title>
        <link rel="stylesheet" href="/Store2/assets/style.css">  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
        <body style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px">
        <div class="card" style="max-width:420px;width:100%;text-align:center;padding:36px">
          <div style="font-size:3rem;margin-bottom:12px"><i class="fa-solid fa-ban"></i></div>
          <h1 style="font-size:1.5rem;font-weight:900;color:#ef4444;margin-bottom:10px">Access Denied</h1>
          <p style="color:var(--muted);font-weight:900;margin-bottom:20px">You don't have permission to view this page.</p>
          <a class="btn btn-primary" href="<?= html($dest) ?>">Go to My Dashboard</a>
        </div></body></html>
        <?php
        exit;
    }
}

function get_pdo(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    require_once __DIR__ . '/dbconnect.php';
    $pdo = _get_pdo_instance();
    return $pdo;
}

function get_unread_message_count(PDO $pdo, int $user_id): int {
    try {
        $cols    = $pdo->query("SHOW COLUMNS FROM messages")->fetchAll(PDO::FETCH_COLUMN);
        $recCol  = in_array('recipient_id',$cols) ? 'recipient_id'
                 : (in_array('receiver_id',$cols)  ? 'receiver_id'
                 : (in_array('to_user_id',$cols)   ? 'to_user_id' : null));
        $readCol = in_array('is_read',$cols) ? 'is_read'
                 : (in_array('read',$cols) ? '`read`' : null);
        if (!$recCol || !$readCol) return 0;
        $s = $pdo->prepare("SELECT COUNT(*) AS c FROM messages WHERE {$recCol}=? AND {$readCol}=0");
        $s->execute([$user_id]);
        return (int)($s->fetch()['c'] ?? 0);
    } catch (Throwable $e) { return 0; }
}

function get_unread_notification_count(PDO $pdo, int $user_id): int {
    try {
        $s = $pdo->prepare('SELECT COUNT(*) AS c FROM notifications WHERE user_id=? AND is_read=0');
        $s->execute([$user_id]);
        return (int)($s->fetch()['c'] ?? 0);
    } catch (Throwable $e) { return 0; }
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash(string $type, string $message): void {
    set_flash($type, $message);
}

function verify_csrf(): void {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid CSRF token. Please go back and try again.');
    }
}

function generate_csrf(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

function img_url(?string $path): string {
    if (empty($path)) return '/Store2/assets/placeholder.png';
    $path = ltrim(trim($path), '/');
    if (str_starts_with($path, 'assets/')) return '/Store2/' . $path;
    return '/Store2/assets/images/products/' . basename($path);
}
