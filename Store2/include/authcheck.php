<?php
// Compatibility shim — login check via helpers.php
require_once __DIR__ . '/helpers.php';

if (!is_logged_in()) {
    redirect(BASE_URL . '/auth/login.php');
}
