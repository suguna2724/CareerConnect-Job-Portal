<?php
/**
 * config.php - GLOBAL DATABASE CONNECTION
 * Include this in ALL PHP files FIRST LINE
 */

try {
    $pdo = new PDO('mysql:host=localhost;dbname=careerconnect;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die('❌ Database connection failed: ' . $e->getMessage());
}
?>
