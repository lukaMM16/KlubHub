<?php
$dbHost = 'localhost';
$dbName = 'logiranje2';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;port=3307;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die('Pogreška pri spajanju na bazu: ' . $e->getMessage());
}
