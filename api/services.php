<?php
/**
 * Services API Endpoint
 * 
 * Outputs the active services from the database in the exact JSON format
 * expected by the frontend JavaScript.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';

try {
    $sql = "SELECT * FROM services WHERE is_active = 1 AND is_archived = 0 ORDER BY sort_order ASC";
    $stmt = $pdo->query($sql);
    
    $services = [];
    require_once __DIR__ . '/../admin/includes/icons.php';
    
    while ($row = $stmt->fetch()) {
        $iconId = $row['icon_paths'];
        $rawSvg = isset($SERVICE_ICONS[$iconId]) ? $SERVICE_ICONS[$iconId] : '';
        
        // Map database columns to the exact frontend structure
        $services[] = [
            'id'               => $row['slug'], // Map slug to id
            'title'            => $row['title'],
            'iconPaths'        => $rawSvg,
            'cardDescription'  => $row['card_description'],
            'modalDescription' => $row['modal_description'],
            'idealFor'         => json_decode($row['ideal_for'], true),
            'servicesIncluded' => json_decode($row['services_included'], true)
        ];
    }
    
    echo json_encode($services, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (PDOException $e) {
    // In production, do not expose internal DB errors
    http_response_code(500);
    echo json_encode(['error' => 'An error occurred while fetching services.']);
}
