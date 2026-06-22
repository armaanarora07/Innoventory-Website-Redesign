<?php
require_once __DIR__ . '/../config/database.php';

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `settings` (
            `setting_key` VARCHAR(50) PRIMARY KEY,
            `setting_value` VARCHAR(255) NOT NULL,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        );
    ");
    echo "Table 'settings' created or already exists.\n";

    $defaults = [
        'metric_uspto' => '150',
        'metric_india_pto' => '40',
        'metric_patents' => '250',
        'metric_projects' => '120',
        'metric_universities' => '45',
        'metric_startup_year' => '2021'
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES (:key, :val)");
    
    foreach ($defaults as $key => $val) {
        $stmt->execute([':key' => $key, ':val' => $val]);
        echo "Inserted/Ignored $key -> $val\n";
    }
    
    echo "Migration complete.\n";

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
