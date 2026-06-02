<?php
require_once __DIR__ . '/helpers.php';

function login_user(string $email, string $password, PDO $pdo): true|string {
    $email = trim(strtolower($email));
    if ($email === '' || $password === '') return 'Email and password are required.';

    try {
        $stmt = $pdo->prepare(
            'SELECT id, name, email, role, password_hash,
             COALESCE(is_active, 1) AS is_active
             FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();
    } catch (Throwable $e) {
        return 'Database error. Please try again.';
    }

    if (!$user) return 'Wrong email or password.';

    if ((int)($user['is_active'] ?? 1) !== 1) {
        return 'Your account has been suspended. Contact the admin.';
    }

    $hash = (string)($user['password_hash'] ?? '');

    // Placeholder/broken hash detection
    if (strlen($hash) < 60) {
        return 'Account setup incomplete. Please contact the admin.';
    }

    if (!password_verify($password, $hash)) {
        return 'Wrong email or password.';
    }

    // Upgrade hash cost if needed
    if (password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 10])) {
        try {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ? LIMIT 1')
                ->execute([password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]), (int)$user['id']]);
        } catch (Throwable $e) {}
    }

    $_SESSION['user_id']   = (int)$user['id'];
    $_SESSION['user_role'] = (string)$user['role'];

    try {
        $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ? LIMIT 1')
            ->execute([(int)$user['id']]);
    } catch (Throwable $e) {}

    return true;
}

function register_user(string $name, string $email, string $phone, string $password, string $role, PDO $pdo): true|string {
    $name  = trim($name);
    $email = trim(strtolower($email));
    $phone = trim($phone);
    $role  = trim($role);

    if ($name === '' || $email === '' || $password === '' || $phone === '') return 'All fields are required.';
    if (!in_array($role, ['supplier','retailer'], true)) return 'Invalid role.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Invalid email address.';
    if (strlen($password) < 6) return 'Password must be at least 6 characters.';

    $s = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $s->execute([$email]);
    if ($s->fetch()) return 'Email already registered.';

    try {
        $s = $pdo->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1');
        $s->execute([$phone]);
        if ($s->fetch()) return 'Phone number already registered.';
    } catch (Throwable $e) {}

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

    try {
        $pdo->prepare('INSERT INTO users (name, email, password_hash, role, is_active, phone) VALUES (?,?,?,?,1,?)')
            ->execute([$name, $email, $hash, $role, $phone]);
    } catch (Throwable $e) {
        return 'Registration failed: ' . $e->getMessage();
    }

    return true;
}

function logout_user(): void {
    if (session_status() === PHP_SESSION_NONE) return;
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
