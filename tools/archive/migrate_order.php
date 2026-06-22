<?php
require_once __DIR__ . '/../config/database.php';

$stmt = $pdo->query("SELECT id FROM services ORDER BY sort_order ASC, id ASC");
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

$position = 1;
foreach ($services as $svc) {
    $update = $pdo->prepare("UPDATE services SET sort_order = :pos WHERE id = :id");
    $update->execute([':pos' => $position, ':id' => $svc['id']]);
    echo "Updated ID {$svc['id']} to position $position\n";
    $position++;
}

echo "Migration complete.\n";
?>
