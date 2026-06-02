<?php
require_once __DIR__ . '/helpers.php';
if (!defined('BASE_URL')) require_once __DIR__ . '/../config.php';
if (!is_logged_in()) {
    redirect(BASE_URL . '/auth/login.php');
}
