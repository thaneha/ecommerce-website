<?php
/**
 * Database connection (PDO)
 * Uses prepared statements throughout the app to prevent SQL injection.
 */

$DB_HOST = 'localhost';
$DB_NAME = 'ecommerce_db';
$DB_USER = 'root';
$DB_PASS = '';       // default XAMPP root password is empty
$DB_CHARSET = 'utf8mb4';

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHARSET}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // throw exceptions on error
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // return associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                    // use REAL prepared statements
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    // Never leak DB credentials/errors to end users in production
    die('Database connection failed. Please check your configuration in config/database.php');
}
