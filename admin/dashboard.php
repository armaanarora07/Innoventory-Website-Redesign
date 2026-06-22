<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login(); // Protect route

// Query services stats
$stmt = $pdo->query("SELECT 
    SUM(CASE WHEN is_archived = 0 THEN 1 ELSE 0 END) as total, 
    SUM(CASE WHEN is_active = 1 AND is_archived = 0 THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN is_active = 0 AND is_archived = 0 THEN 1 ELSE 0 END) as inactive,
    SUM(CASE WHEN is_archived = 1 THEN 1 ELSE 0 END) as archived_count
    FROM services");
$stats = $stmt->fetch();
$total_services = (int)$stats['total'];
$active_services = (int)$stats['active'];
$inactive_services = (int)$stats['inactive'];
$archived_services = (int)$stats['archived_count'];

// Query testimonials stats
$t_stmt = $pdo->query("SELECT 
    SUM(CASE WHEN is_archived = 0 THEN 1 ELSE 0 END) as total, 
    SUM(CASE WHEN is_active = 1 AND is_archived = 0 THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN is_active = 0 AND is_archived = 0 THEN 1 ELSE 0 END) as inactive,
    SUM(CASE WHEN is_archived = 1 THEN 1 ELSE 0 END) as archived_count
    FROM testimonials");
$t_stats = $t_stmt->fetch();
$total_testimonials = (int)$t_stats['total'];
$active_testimonials = (int)$t_stats['active'];
$inactive_testimonials = (int)$t_stats['inactive'];
$archived_testimonials = (int)$t_stats['archived_count'];

// Query partnerships stats
$p_stmt = $pdo->query("SELECT 
    SUM(CASE WHEN is_archived = 0 THEN 1 ELSE 0 END) as total, 
    SUM(CASE WHEN is_active = 1 AND is_archived = 0 THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN is_active = 0 AND is_archived = 0 THEN 1 ELSE 0 END) as inactive,
    SUM(CASE WHEN is_archived = 1 THEN 1 ELSE 0 END) as archived_count
    FROM partnerships");
$p_stats = $p_stmt->fetch();
$total_partnerships = (int)$p_stats['total'];
$active_partnerships = (int)$p_stats['active'];
$inactive_partnerships = (int)$p_stats['inactive'];
$archived_partnerships = (int)$p_stats['archived_count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="icon" type="image/png" href="../assets/images/favicon.png">
    <link rel="apple-touch-icon" href="../assets/images/favicon.png">
    <style>
        body { font-family: sans-serif; background: #f4f4f9; padding: 2rem; margin: 0; }
        .container { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 1000px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 1rem; margin-bottom: 2rem; }
        
        /* Brand Lockup Styles */
        .brand-lockup { display: flex; align-items: center; gap: 12px; }
        .brand-symbol { height: 32px; width: auto; object-fit: contain; }
        .brand-text { display: flex; flex-direction: column; justify-content: center; }
        .brand-top { font-weight: 700; font-size: 1rem; letter-spacing: 0.5px; color: #0B1B3D; line-height: 1.1; }
        .brand-bottom { font-weight: 400; font-size: 0.7rem; letter-spacing: 3px; color: #4B5563; line-height: 1.1; margin-top: 2px; }
        
        .header h1 { margin: 0; font-size: 1.5rem; color: #333; display: none; }
        .logout-btn { color: #dc3545; text-decoration: none; font-weight: bold; border: 1px solid #dc3545; padding: 0.5rem 1rem; border-radius: 4px; transition: all 0.2s; }
        .logout-btn:hover { background: #dc3545; color: white; }
        
        .section-title { margin-top: 2rem; font-size: 1.25rem; color: #444; border-bottom: 2px solid #f0f0f0; padding-bottom: 0.5rem; margin-bottom: 1.5rem; }
        
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem; }
        .module-card { border: 1px solid #e0e0e0; border-radius: 6px; padding: 1.5rem; display: flex; flex-direction: column; transition: transform 0.2s, box-shadow 0.2s; background: #fff; text-decoration: none; color: inherit; }
        .module-card:hover { transform: translateY(-3px); box-shadow: 0 6px 12px rgba(0,0,0,0.08); border-color: #0B1B3D; }
        
        .module-header { display: flex; align-items: center; margin-bottom: 1rem; }
        .module-title { font-size: 1.2rem; font-weight: bold; color: #0B1B3D; margin: 0; }
        
        .module-stats { display: flex; gap: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap; }
        .stat-badge { background: #f8f9fa; padding: 0.5rem 0.75rem; border-radius: 4px; border: 1px solid #eee; font-size: 0.9rem; flex: 1; text-align: center; }
        .stat-value { font-size: 1.5rem; font-weight: bold; display: block; margin-bottom: 0.25rem; color: #333; }
        .stat-label { color: #666; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; }
        
        .active-val { color: #28a745; }
        .inactive-val { color: #6c757d; }
        
        .module-action { margin-top: auto; background: #f8f9fa; text-align: center; padding: 0.75rem; border-radius: 4px; font-weight: bold; color: #0B1B3D; transition: background 0.2s; }
        .module-card:hover .module-action { background: #0B1B3D; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="brand-lockup">
                <img src="../assets/images/cropped-symbol.png" alt="Innoventory Symbol" class="brand-symbol">
                <div class="brand-text">
                    <span class="brand-top">INNOVENTORY</span>
                    <span class="brand-bottom">S O L U T I O N S</span>
                </div>
            </div>
            <a href="logout.php" class="logout-btn">Log Out</a>
        </div>
        
        <p>Welcome to the Innoventory Solutions admin portal, <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong>!</p>
        
        <h2 class="section-title">Content Management</h2>
        
        <div class="dashboard-grid">
            <a href="services.php" class="module-card">
                <div class="module-header">
                    <h3 class="module-title">Services</h3>
                </div>
                
                <div class="module-stats">
                    <div class="stat-badge">
                        <span class="stat-value"><?php echo $total_services; ?></span>
                        <span class="stat-label">Total</span>
                    </div>
                    <div class="stat-badge">
                        <span class="stat-value active-val"><?php echo $active_services; ?></span>
                        <span class="stat-label">Active</span>
                    </div>
                    <div class="stat-badge">
                        <span class="stat-value inactive-val"><?php echo $inactive_services; ?></span>
                        <span class="stat-label">Inactive</span>
                    </div>
                    <?php if ($archived_services > 0): ?>
                    <div class="stat-badge">
                        <span class="stat-value" style="color:#6c757d;"><?php echo $archived_services; ?></span>
                        <span class="stat-label">Archived</span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="module-action">Manage Services &rarr;</div>
            </a>
            
            <!-- Testimonials Module Card -->
            <a href="testimonials.php" class="module-card">
                <div class="module-header">
                    <h3 class="module-title">Testimonials</h3>
                </div>
                
                <div class="module-stats">
                    <div class="stat-badge">
                        <span class="stat-value"><?php echo $total_testimonials; ?></span>
                        <span class="stat-label">Total</span>
                    </div>
                    <div class="stat-badge">
                        <span class="stat-value active-val"><?php echo $active_testimonials; ?></span>
                        <span class="stat-label">Active</span>
                    </div>
                    <div class="stat-badge">
                        <span class="stat-value inactive-val"><?php echo $inactive_testimonials; ?></span>
                        <span class="stat-label">Inactive</span>
                    </div>
                    <?php if ($archived_testimonials > 0): ?>
                    <div class="stat-badge">
                        <span class="stat-value" style="color:#6c757d;"><?php echo $archived_testimonials; ?></span>
                        <span class="stat-label">Archived</span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="module-action">Manage Testimonials &rarr;</div>
            </a>
            
            <!-- Metrics Module Card -->
            <a href="metrics.php" class="module-card">
                <div class="module-header">
                    <h3 class="module-title">Metrics & Achievements</h3>
                </div>
                
                <div class="module-stats" style="flex-direction: column; gap: 0.5rem; margin-bottom: auto; padding-bottom: 1.5rem;">
                    <div style="font-size: 0.9rem; color: #666;">Manage numbers for:</div>
                    <ul style="margin: 0; padding-left: 1.2rem; font-size: 0.85rem; color: #444;">
                        <li>Hero Trust Metrics (USPTO, India PTO)</li>
                        <li>Impact Section (Patents, Projects, etc)</li>
                    </ul>
                </div>
                
                <div class="module-action">Update Metrics &rarr;</div>
            </a>
            
            <!-- Partnerships Module Card -->
            <a href="partnerships.php" class="module-card">
                <div class="module-header">
                    <h3 class="module-title">Partnerships & Affiliations</h3>
                </div>
                
                <div class="module-stats">
                    <div class="stat-badge">
                        <span class="stat-value"><?php echo $total_partnerships; ?></span>
                        <span class="stat-label">Total</span>
                    </div>
                    <div class="stat-badge">
                        <span class="stat-value active-val"><?php echo $active_partnerships; ?></span>
                        <span class="stat-label">Active</span>
                    </div>
                    <div class="stat-badge">
                        <span class="stat-value inactive-val"><?php echo $inactive_partnerships; ?></span>
                        <span class="stat-label">Inactive</span>
                    </div>
                </div>
                
                <div class="module-action">Manage Partnerships &rarr;</div>
            </a>
            
            <!-- Future modules will be appended to this grid -->
        </div>
    </div>
</body>
</html>
