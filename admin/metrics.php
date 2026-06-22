<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login();

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uspto = $_POST['uspto'] ?? '';
    $india_pto = $_POST['india_pto'] ?? '';
    $patents = $_POST['patents'] ?? '';
    $projects = $_POST['projects'] ?? '';
    $universities = $_POST['universities'] ?? '';
    $startup_year = $_POST['startup_year'] ?? '';

    // Validation
    if (!is_numeric($uspto) || $uspto < 0) $error_message .= "USPTO Engagements must be a positive number.\n";
    if (!is_numeric($india_pto) || $india_pto < 0) $error_message .= "India PTO Engagements must be a positive number.\n";
    if (!is_numeric($patents) || $patents < 0) $error_message .= "Patents must be a positive number.\n";
    if (!is_numeric($projects) || $projects < 0) $error_message .= "Projects must be a positive number.\n";
    if (!is_numeric($universities) || $universities < 0) $error_message .= "Universities must be a positive number.\n";
    if (!is_numeric($startup_year) || $startup_year < 2000 || $startup_year > date('Y')) {
        $error_message .= "Startup Recognition Year must be between 2000 and " . date('Y') . ".\n";
    }

    if (!$error_message) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE settings SET setting_value = :val WHERE setting_key = :key");
            $stmt->execute([':val' => (int)$uspto, ':key' => 'metric_uspto']);
            $stmt->execute([':val' => (int)$india_pto, ':key' => 'metric_india_pto']);
            $stmt->execute([':val' => (int)$patents, ':key' => 'metric_patents']);
            $stmt->execute([':val' => (int)$projects, ':key' => 'metric_projects']);
            $stmt->execute([':val' => (int)$universities, ':key' => 'metric_universities']);
            $stmt->execute([':val' => (int)$startup_year, ':key' => 'metric_startup_year']);
            $pdo->commit();

            header("Location: metrics.php?msg=" . urlencode("Metrics updated successfully."));
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = "Database error saving metrics.";
        }
    }
}

// Fetch existing values
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'metric_%'");
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
$metrics = [];
foreach ($results as $row) {
    $metrics[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Impact & Achievement Metrics - Admin Dashboard</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f9; padding: 2rem; margin: 0; }
        .container { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 800px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 1rem; margin-bottom: 2rem; }
        .header h1 { margin: 0; font-size: 1.5rem; color: #333; }
        .nav-links a { color: #0056b3; text-decoration: none; margin-left: 1rem; }
        .nav-links a:hover { text-decoration: underline; }
        
        .section-title { font-size: 1.2rem; color: #555; margin-bottom: 1.5rem; margin-top: 2rem; border-bottom: 1px solid #eee; padding-bottom: 0.5rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; font-weight: bold; color: #333; margin-bottom: 0.5rem; }
        .form-group input[type="number"] { width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-family: sans-serif; font-size: 1rem; }
        
        .helper-text { font-size: 0.85rem; color: #666; margin-top: 0.4rem; display: block; font-style: italic; }
        
        .btn-save { background: #28a745; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; font-weight: bold; transition: opacity 0.2s; }
        .btn-save:hover { background: #218838; }
        .btn-cancel { display: inline-block; background: #6c757d; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 4px; font-size: 1rem; margin-left: 0.5rem; }
        .btn-cancel:hover { background: #5a6268; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Impact & Achievement Metrics</h1>
            <div class="nav-links">
                <a href="dashboard.php">&larr; Back to Dashboard</a>
            </div>
        </div>

        <form method="POST">
            <h2 class="section-title">Achievement Strip (Hero Section)</h2>
            <div class="form-group">
                <label for="uspto">USPTO Patent Engagements</label>
                <input type="number" id="uspto" name="uspto" min="0" value="<?php echo htmlspecialchars($metrics['metric_uspto'] ?? '150'); ?>" required>
                <span class="helper-text">Appears as the numeric value next to 'USPTO Patent Engagements' below the hero.</span>
            </div>
            
            <div class="form-group">
                <label for="india_pto">India PTO Patent Engagements</label>
                <input type="number" id="india_pto" name="india_pto" min="0" value="<?php echo htmlspecialchars($metrics['metric_india_pto'] ?? '40'); ?>" required>
                <span class="helper-text">Appears as the numeric value next to 'India PTO Patent Engagements'.</span>
            </div>
            
            <h2 class="section-title">Impact Section (Proven Track Record)</h2>
            <div class="form-group">
                <label for="patents">Patents</label>
                <input type="number" id="patents" name="patents" min="0" value="<?php echo htmlspecialchars($metrics['metric_patents'] ?? '250'); ?>" required>
                <span class="helper-text">Appears above 'Patents' in the impact stats grid.</span>
            </div>
            
            <div class="form-group">
                <label for="projects">Projects</label>
                <input type="number" id="projects" name="projects" min="0" value="<?php echo htmlspecialchars($metrics['metric_projects'] ?? '120'); ?>" required>
                <span class="helper-text">Appears above 'Projects' in the impact stats grid.</span>
            </div>
            
            <div class="form-group">
                <label for="universities">Universities</label>
                <input type="number" id="universities" name="universities" min="0" value="<?php echo htmlspecialchars($metrics['metric_universities'] ?? '45'); ?>" required>
                <span class="helper-text">Appears above 'Universities' in the impact stats grid.</span>
            </div>
            
            <div class="form-group">
                <label for="startup_year">Startup Recognition Year</label>
                <input type="number" id="startup_year" name="startup_year" min="2000" max="<?php echo date('Y'); ?>" value="<?php echo htmlspecialchars($metrics['metric_startup_year'] ?? '2021'); ?>" required>
                <span class="helper-text">Appears in parentheses next to 'Govt. of India'.</span>
            </div>
            
            <div style="margin-top: 2rem;">
                <button type="submit" class="btn-save">Save Metrics</button>
                <a href="dashboard.php" class="btn-cancel">Cancel</a>
            </div>
        </form>
    </div>
    
    <?php include __DIR__ . '/includes/toast.php'; ?>
</body>
</html>
