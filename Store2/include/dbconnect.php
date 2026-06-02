<?php
if (!defined('BASE_URL')) require_once __DIR__ . '/../config.php';

function _get_pdo_instance(): PDO {
    static $i = null;
    if ($i) return $i;
    $h='localhost';$u='root';$p='';$db='glamourstore';$ch='utf8mb4';
    try {
        $t=new PDO("mysql:host=$h;charset=$ch",$u,$p,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $t->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        unset($t);
    } catch(Throwable $e){}
    $i=new PDO("mysql:host=$h;dbname=$db;charset=$ch",$u,$p,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
    ]);
    return $i;
}