<?php
require_once __DIR__ . '/../config/database.php';

try {
    // 1. Create Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `testimonials` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `author` varchar(50) NOT NULL,
          `title` varchar(60) DEFAULT NULL,
          `company` varchar(60) DEFAULT NULL,
          `quote` text NOT NULL,
          `category` varchar(40) NOT NULL,
          `featured` tinyint(1) NOT NULL DEFAULT 0,
          `sort_order` int(11) NOT NULL DEFAULT 0,
          `is_active` tinyint(1) NOT NULL DEFAULT 1,
          `created_at` timestamp DEFAULT current_timestamp(),
          `updated_at` timestamp DEFAULT current_timestamp() ON UPDATE current_timestamp(),
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "Table 'testimonials' created or already exists.\n";

    // 2. Truncate to ensure clean import
    $pdo->exec("TRUNCATE TABLE `testimonials`");

    // 3. Read JSON
    $jsonString = file_get_contents(__DIR__ . '/../assets/data/testimonials.json');
    if (!$jsonString) {
        throw new Exception("Could not read assets/data/testimonials.json");
    }

    $data = json_decode($jsonString, true);
    if (!is_array($data)) {
        throw new Exception("Invalid JSON data");
    }

    // 4. Insert records
    $stmt = $pdo->prepare("
        INSERT INTO testimonials (author, title, company, quote, category, featured, sort_order, is_active) 
        VALUES (:author, :title, :company, :quote, :category, :featured, :sort_order, 1)
    ");

    $position = 1;
    foreach ($data as $t) {
        // Map priority to sort_order, but we force sequential via $position
        $stmt->execute([
            ':author' => $t['author'] ?? '',
            ':title' => $t['title'] ?? '',
            ':company' => $t['company'] ?? '',
            ':quote' => $t['quote'] ?? '',
            ':category' => $t['category'] ?? 'CLIENT SUCCESS',
            ':featured' => !empty($t['featured']) ? 1 : 0,
            ':sort_order' => $position
        ]);
        $position++;
    }

    echo "Successfully migrated " . count($data) . " testimonials into the database.\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>
