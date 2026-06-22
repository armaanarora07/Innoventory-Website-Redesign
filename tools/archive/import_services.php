<?php
/**
 * Import Services Utility
 * 
 * Reads the legacy assets/data/services.json file and imports/updates
 * the database records in the `services` table.
 */

// Adjust path to database configuration
require_once __DIR__ . '/../../config/database.php';

$jsonFilePath = __DIR__ . '/../../assets/data/services.json';

if (!file_exists($jsonFilePath)) {
    die("Error: Source JSON file not found at {$jsonFilePath}\n");
}

$jsonData = file_get_contents($jsonFilePath);
$services = json_decode($jsonData, true);

if (!$services || !is_array($services)) {
    die("Error: Invalid JSON format in source file.\n");
}

echo "Starting import of " . count($services) . " services...\n";

$sortOrder = 10;
$imported = 0;
$updated = 0;

$sql = "INSERT INTO services 
        (slug, title, icon_paths, card_description, modal_description, ideal_for, services_included, sort_order) 
        VALUES 
        (:slug, :title, :icon_paths, :card_description, :modal_description, :ideal_for, :services_included, :sort_order)
        ON DUPLICATE KEY UPDATE 
        title = VALUES(title),
        icon_paths = VALUES(icon_paths),
        card_description = VALUES(card_description),
        modal_description = VALUES(modal_description),
        ideal_for = VALUES(ideal_for),
        services_included = VALUES(services_included),
        sort_order = VALUES(sort_order)";

$stmt = $pdo->prepare($sql);

foreach ($services as $service) {
    try {
        $stmt->execute([
            ':slug'              => $service['id'],
            ':title'             => $service['title'],
            ':icon_paths'        => $service['iconPaths'],
            ':card_description'  => $service['cardDescription'],
            ':modal_description' => $service['modalDescription'],
            ':ideal_for'         => json_encode($service['idealFor']),
            ':services_included' => json_encode($service['servicesIncluded']),
            ':sort_order'        => $sortOrder
        ]);
        
        $rowCount = $stmt->rowCount();
        if ($rowCount == 1) {
            echo "  [Inserted] {$service['title']}\n";
            $imported++;
        } elseif ($rowCount == 2) {
            echo "  [Updated] {$service['title']}\n";
            $updated++;
        } else {
            echo "  [No Change] {$service['title']}\n";
        }
        
        $sortOrder += 10;
    } catch (PDOException $e) {
        echo "  [Error] Failed to process {$service['title']}: " . $e->getMessage() . "\n";
    }
}

echo "Import Complete!\n";
echo "Inserted: {$imported}\n";
echo "Updated: {$updated}\n";
