<?php
/**
 * Database Configuration File
 * Centralized database configuration for all blog applications
 */

// Database configuration
$host = 'localhost';
$dbname = 'auehoptdhosting_proxy';
$username = 'bloga';
$password = 'JFHDJdjfhj4764jghQDS';
// Establish database connection with error handling
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    // Fallback without socket if the first connection fails
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch(PDOException $e2) {
        die("Connection failed: " . $e2->getMessage());
    }
}
?>