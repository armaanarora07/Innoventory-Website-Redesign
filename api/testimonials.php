<?php
// Set CORS headers if needed for local testing
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

try {
    $stmt = $pdo->query("
        SELECT 
            id,
            author, 
            title, 
            company, 
            quote, 
            category, 
            featured, 
            sort_order as priority 
        FROM testimonials 
        WHERE is_active = 1 AND is_archived = 0
        ORDER BY sort_order ASC
    ");
    
    $testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Cast values to match the JSON schema expectations exactly
    $formatted = array_map(function($t) {
        return [
            'id' => (int)$t['id'],
            'author' => $t['author'],
            'title' => $t['title'],
            'company' => $t['company'],
            'quote' => $t['quote'],
            'category' => $t['category'],
            'featured' => (bool)$t['featured'],
            'priority' => (int)$t['priority']
        ];
    }, $testimonials);

    echo json_encode($formatted);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
}
?>
