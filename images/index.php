<?php
// Database configuration
$host = 'localhost';
$dbname = 'hindukhr_puja';
$username = 'hindukhr_puja';
$password = 'TB54=unsJyA?';

try {
    // Create a new PDO instance
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    
    // Set PDO attributes for error handling
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // If connection is successful
    echo "Database connection successful!";
} catch (PDOException $e) {
    // If connection fails, display the error message
    echo "Database connection failed: " . $e->getMessage();
}
?>