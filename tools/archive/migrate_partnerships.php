<?php
require_once __DIR__ . '/../config/database.php';

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `partnerships` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL,
            `logo_filename` VARCHAR(255) NOT NULL,
            `category` VARCHAR(50) DEFAULT 'Partner',
            `is_active` TINYINT(1) DEFAULT 1,
            `sort_order` INT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        );
    ");
    echo "Table 'partnerships' created or already exists.\n";

    // Seed existing ones from index.html
    $seedData = [
        ['name' => 'Cyber Evolve', 'logo_filename' => 'cybher-evolve.png', 'sort_order' => 1],
        ['name' => 'Cytoclick', 'logo_filename' => 'cyto-clicks.png', 'sort_order' => 2],
        ['name' => 'Deltic (Delta Autocorp)', 'logo_filename' => 'deltic.png', 'sort_order' => 3],
        ['name' => 'Inside FPV', 'logo_filename' => 'fpv.png', 'sort_order' => 4],
        ['name' => 'GND Solutions', 'logo_filename' => 'gnd.png', 'sort_order' => 5],
        ['name' => 'Graphic Era Hill University', 'logo_filename' => 'graphic era.png', 'sort_order' => 6],
        ['name' => 'Guru Nanak', 'logo_filename' => 'guru-nanak.png', 'sort_order' => 7],
        ['name' => 'Angoor AI', 'logo_filename' => 'idk.png', 'sort_order' => 8],
        ['name' => 'JIS University', 'logo_filename' => 'jis.png', 'sort_order' => 9],
        ['name' => 'HayBeat', 'logo_filename' => 'lb.png', 'sort_order' => 10],
        ['name' => 'LGC', 'logo_filename' => 'lgc.png', 'sort_order' => 11],
        ['name' => 'Moda Monks', 'logo_filename' => 'moda-monks.png', 'sort_order' => 12]
    ];

    // Check if table is empty
    $count = $pdo->query("SELECT COUNT(*) FROM partnerships")->fetchColumn();
    if ($count == 0) {
        $stmt = $pdo->prepare("INSERT INTO partnerships (name, logo_filename, sort_order) VALUES (:name, :logo, :sort)");
        foreach ($seedData as $data) {
            $stmt->execute([
                ':name' => $data['name'],
                ':logo' => $data['logo_filename'],
                ':sort' => $data['sort_order']
            ]);
            echo "Inserted {$data['name']}\n";
        }
    } else {
        echo "Table already has data. Skipping seed.\n";
    }

    echo "Migration complete.\n";

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
