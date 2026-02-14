<?php

declare(strict_types=1);

$dbHost = 'localhost';
$dbPort = '8889';
$dbName = 'turbine_db';
$dbUser = 'root';
$dbPass = 'root';

try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Koneksi database gagal: ' . htmlspecialchars($e->getMessage());
    exit;
}
