<?php
require_once __DIR__ . '/../include/helpers.php';
if (!is_logged_in()) { http_response_code(403); exit; }
$pdo = get_pdo();
$id  = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    try { $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=? LIMIT 1")->execute([$id, current_user_id()]); } catch(Throwable $e){}
}
echo 'ok';
