<?php
// Redirect to canonical product detail page
require_once __DIR__ . '/config.php';
$id = (int)($_GET['id'] ?? 0);
header('Location: ' . BASE_URL . '/productdetail.php' . ($id > 0 ? '?id=' . $id : ''));
exit;
