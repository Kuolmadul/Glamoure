<?php
require_once __DIR__ . '/../include/helpers.php';
header('Content-Type: application/json');
if (!is_logged_in()) { echo json_encode(['notifications'=>0,'messages'=>0,'latest_title'=>'']); exit; }
$pdo = get_pdo();
$uid = current_user_id();
$nc = 0; $mc = 0; $lt = '';
try {
    $s=$pdo->prepare('SELECT COUNT(*) AS c FROM notifications WHERE user_id=? AND is_read=0'); $s->execute([$uid]); $nc=(int)($s->fetch()['c']??0);
    $s2=$pdo->prepare('SELECT title FROM notifications WHERE user_id=? AND is_read=0 ORDER BY created_at DESC LIMIT 1'); $s2->execute([$uid]); $row=$s2->fetch(); $lt=(string)($row['title']??'');
} catch(Throwable $e){}
try {
    $cols=get_pdo()->query("SHOW COLUMNS FROM messages")->fetchAll(PDO::FETCH_COLUMN);
    $rc=in_array('recipient_id',$cols)?'recipient_id':(in_array('receiver_id',$cols)?'receiver_id':(in_array('to_user_id',$cols)?'to_user_id':null));
    $rd=in_array('is_read',$cols)?'is_read':(in_array('read',$cols)?'`read`':null);
    if($rc&&$rd){$s=$pdo->prepare("SELECT COUNT(*) AS c FROM messages WHERE {$rc}=? AND {$rd}=0");$s->execute([$uid]);$mc=(int)($s->fetch()['c']??0);}
} catch(Throwable $e){}
echo json_encode(['notifications'=>$nc,'messages'=>$mc,'latest_title'=>$lt]);
