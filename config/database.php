<?php
/**
 * Database Connection Configuration
 * 
 * Provides a shared PDO instance for the api, admin, and tools modules.
 */

// Database configuration
$host = '127.0.0.1';
$db   = 'arm_innoventory_db';
$user = 'root'; // Change in production
$pass = '';     // Change in production
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // In production, log this error instead of outputting it directly
    error_log("Database connection failed: " . $e->getMessage());
    
    // Output generic JSON error if accessed via API
    if (in_array('application/json', headers_list()) || strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed.']);
        exit;
    }
    
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
