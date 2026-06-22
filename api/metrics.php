<?php
// API to fetch metrics
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'metric_%'");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $metrics = [];
    foreach ($results as $row) {
        // Strip 'metric_' prefix for cleaner frontend keys
        $key = str_replace('metric_', '', $row['setting_key']);
        $metrics[$key] = (int)$row['setting_value']; // Cast to int for safety
    }

    echo json_encode([
        'success' => true,
        'data' => $metrics
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error.'
    ]);
}
