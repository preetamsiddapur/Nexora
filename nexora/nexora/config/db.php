<?php
/**
 * Database connection (PDO)
 * XAMPP defaults: host=localhost, user=root, password='' (empty)
 * If your MySQL root user has a password, set it below.
 */
$DB_HOST = 'localhost';
$DB_NAME = 'nexora';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage() . '<br><br>Make sure XAMPP MySQL is running and you imported sql/nexora.sql into a database named "nexora".');
}
