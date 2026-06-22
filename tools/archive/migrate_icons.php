<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../admin/includes/icons.php';

$stmt = $pdo->query("SELECT id, slug FROM services");
$services = $stmt->fetchAll();

foreach ($services as $svc) {
    // Map existing slugs to a safe icon identifier
    $icon = 'innovation'; // default
    if ($svc['slug'] === 'innovation-consulting') $icon = 'innovation';
    elseif ($svc['slug'] === 'patent-consulting') $icon = 'patent';
    elseif ($svc['slug'] === 'research-consulting') $icon = 'research';
    elseif ($svc['slug'] === 'technical-consulting') $icon = 'technology';
    elseif ($svc['slug'] === 'industrial-training') $icon = 'university';
    
    $pdo->prepare("UPDATE services SET icon_paths = :icon WHERE id = :id")->execute([':icon' => $icon, ':id' => $svc['id']]);
}
echo "Icons migrated successfully.\n";
