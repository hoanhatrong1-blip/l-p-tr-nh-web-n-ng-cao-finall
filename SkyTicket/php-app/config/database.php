<?php
require_once __DIR__ . '/config.php';

$DB_HOST = 'sql301.infinityfree.com';
$DB_NAME = 'if0_41932123_epiz_12345678_quanly';
$DB_USER = 'if0_41932123';
$DB_PASS = 'gLmbQ7nhC0uG';

function db(): PDO
{
    static $pdo = null;
    global $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS;

    if ($pdo === null) {
        $dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

        $pdo = new PDO(
            $dsn,
            $DB_USER,
            $DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    return $pdo;
}