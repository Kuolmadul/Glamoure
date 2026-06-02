<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../include/helpers.php';
require_once __DIR__ . '/../include/auth.php';
logout_user();
redirect(BASE_URL . '/auth/login.php');
