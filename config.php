<?php
// Show errors while you’re developing
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session safely (will NOT complain if already active)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// DATABASE CONNECTION
$host    = 'localhost';
$db      = 'fashion_store';
$user    = 'root';   // change for production
$pass    = '';       // change for production
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die('DB connection failed: ' . $e->getMessage());
}

// SITE CONSTANTS
define('SITE_NAME', 'Beya');
define('CURRENCY', '$');
