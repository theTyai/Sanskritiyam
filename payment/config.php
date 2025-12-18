<?php
// Razorpay credentials (LIVE)
$keyId = 'rzp_live_WYiRNpQZd43hyX';
$keySecret = 'qtz09fsxYy6asz1HEgM2G6sp';
$webhookSecret = 'sanskritiyam@2025#';
$displayCurrency = 'INR';

// MySQL Database credentials (Hostinger)
$host = 'localhost';
$dbname = 'u236791148_sanskritiyam';
$username = 'u236791148_nishanttiwari0';
$password = 'Nishant2000@';
 // Updated as per your info

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection using PDO
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("DB ERROR: " . $e->getMessage());
    die("Database connection failed: " . $e->getMessage());  // DEBUG only, remove message later
}
?>
