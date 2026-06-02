<?php
require_once __DIR__ . '/helpers.php';
if (!defined('BASE_URL')) require_once __DIR__ . '/../config.php';

if (!is_logged_in()) {
    redirect(BASE_URL . '/auth/login.php');
}

$allowedRoles = $allowedRoles ?? [];
if (!is_array($allowedRoles) || empty($allowedRoles)) {
    redirect(BASE_URL . '/auth/login.php');
}

// Correct key is user_role (set by login_user())
$role = $_SESSION['user_role'] ?? '';
if ($role === '') {
    redirect(BASE_URL . '/auth/login.php');
}

if (!in_array($role, $allowedRoles, true) && $role !== 'admin') {
    redirect(BASE_URL . '/auth/login.php');
}
