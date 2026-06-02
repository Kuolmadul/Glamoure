<?php
require_once __DIR__ . '/../include/dbconnect.php';
require_once __DIR__ . '/../config.php';

// Require admin login for security
require_once __DIR__ . '/../include/helpers.php';
if (!is_logged_in() || current_role() !== 'admin') {
    redirect(BASE_URL . '/auth/login.php');
}

function ensure_database_exists(): void {
    $mysqli = @new mysqli('localhost', 'root', '');
    if ($mysqli->connect_errno) {
        throw new RuntimeException('MySQL connection failed: ' . $mysqli->connect_error);
    }
    $mysqli->set_charset('utf8mb4');
    $mysqli->query("CREATE DATABASE IF NOT EXISTS glamourstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $mysqli->close();
}

function install_schema(): void {
    $pdo = get_pdo();

    $sqlPath = __DIR__ . '/../database_complete.sql';
if (!is_file($sqlPath)) {
    $sqlPath = __DIR__ . '/../databasecomplete.sql';
}
    if (!is_file($sqlPath)) {
        // Also allow the alternative filenames present in this repo
        $sqlPath = __DIR__ . '/../database_complete.sql';
    }
    if (!is_file($sqlPath)) {
        throw new RuntimeException('Database schema file not found (databasecomplete.sql or database_complete.sql).');
    }


    $raw = file_get_contents($sqlPath);
    if ($raw === false) {
        throw new RuntimeException('Failed to read schema file.');
    }

    // Ensure we always use glamourstore for schema.
    $pdo->exec('USE glamourstore');

    // Use a simpler approach: execute full SQL if possible.
    // Fallback to statement chunking if needed.
    try {
        $pdo->exec($raw);
        return;
    } catch (Throwable $e) {
        // continue with chunk execution
    }

    $chunks = [];
    $buf = '';
    foreach (preg_split('/\R/', $raw) as $line) {
        $buf .= $line . "\n";
        if (str_ends_with(trim($line), ';')) {
            $chunks[] = $buf;
            $buf = '';
        }
    }
    if (trim($buf) !== '') {
        $chunks[] = $buf;
    }

    foreach ($chunks as $chunk) {
        $chunk = trim($chunk);
        if ($chunk === '') continue;
        if (preg_match('/^--/m', $chunk)) continue;
        // Skip USE statements (handled by connection)
        if (stripos($chunk, 'USE ') === 0) continue;
        // Ignore standalone INSERT demo user bcrypt placeholder failures are acceptable.
        $pdo->exec($chunk);
    }
}

$success = false;
$message = '';
$details = [];

try {
    ensure_database_exists();
    install_schema();

    // Verify critical tables exist
    $pdo = get_pdo();
    $check = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema='glamourstore'");
    $tables = [];
    foreach ($check->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $tables[$t] = true;
    }
    $required = [
        'users','categories','products','orders','order_items','bulk_cart','payments',
        'supplier_ratings','messages','notifications','saved_orders','delivery_tracking',
        'wishlist','product_requests'
    ];
    $missing = [];
    foreach ($required as $rt) {
        if (empty($tables[$rt])) $missing[] = $rt;
    }

    if (!empty($missing)) {
        $success = false;
        $message = 'Setup ran but some tables are missing: ' . implode(', ', $missing);
    } else {
        $success = true;
        $message = 'Database `glamourstore` is ready and all tables were created successfully.';
    }
} catch (Throwable $e) {
    $success = false;
    $message = 'Setup failed: ' . $e->getMessage();
}

$page_title = 'Setup Database';
require_once __DIR__ . '/../include/header.php';
?>
<div class="page" style="padding-top:18px">
  <div class="card" style="max-width:860px;margin:0 auto">
    <h2 style="font-size:clamp(1.3rem,2.2vw,1.9rem);margin-bottom:10px">Database Setup</h2>
    <p style="color:var(--muted);margin-bottom:16px">Installs the GlamourStore schema into the <b>glamourstore</b> database.</p>

    <div class="alert <?= $success ? 'alert-success' : 'alert-error' ?>"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin-top:10px">
      <a class="btn btn-primary" href="<?= htmlspecialchars(BASE_URL . '/admin/dashboard.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Back to Dashboard</a>
      <a class="btn" href="<?= htmlspecialchars(BASE_URL . '/index.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" style="padding-left:16px;padding-right:16px">Go Home</a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../templates/bottom_bar.php'; ?>
</body>
</html>

