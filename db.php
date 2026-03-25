<?php

define('DB_HOST', 'sql304.infinityfree.com');

define('DB_NAME', 'if0_41455533_sql300');

define('DB_USER', 'if0_41455533');

define('DB_PASS', '6KbU27IOJl');

define('DB_CHARSET', 'utf8mb4');

define('BASE_URL', 'http://printdesigne27.infinityfree.me/qr_manager');

$dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;

$options = [

    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    PDO::ATTR_EMULATE_PREPARES   => false,

];

try {

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

} catch (PDOException $e) {

    die('<div style="font-family:sans-serif;padding:30px;background:#fee2e2;color:#991b1b">

    <h2>خطأ في قاعدة البيانات</h2><p>'.$e->getMessage().'</p></div>');

}