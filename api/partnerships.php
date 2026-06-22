<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT id, name, logo_filename FROM partnerships WHERE is_active = 1 AND is_archived = 0 ORDER BY sort_order ASC, id ASC");
    $partnerships = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Prepend correct path for frontend
    foreach ($partnerships as &$p) {
        if (file_exists(__DIR__ . '/../uploads/logos/' . $p['logo_filename'])) {
            $p['logo_url'] = 'uploads/logos/' . $p['logo_filename'];
        } else {
            // Fallback for legacy files
            $p['logo_url'] = 'assets/images/logo/' . $p['logo_filename'];
        }
    }

    echo json_encode([
        'success' => true,
        'data' => $partnerships
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error.'
    ]);
}
