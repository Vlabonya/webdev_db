<?php
// src/config/db.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$params = parse_ini_file(__DIR__ . '/parameters.ini.dist') ?: [];
// Если есть реальный файл parameters.ini — используем его
if (file_exists(__DIR__ . '/parameters.ini')) {
    $params = array_merge($params, parse_ini_file(__DIR__ . '/parameters.ini'));
}

$host = $params['host'] ?? 'mysql';
$port = $params['port'] ?? 3306;
$dbname = $params['name'] ?? 'webdev_db';
$user = $params['login'] ?? 'root';
$pass = $params['password'] ?? 'root';

$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ]);
} catch (PDOException $e) {
    die('DB connection error: ' . htmlspecialchars($e->getMessage()));
}
