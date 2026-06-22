<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login();

$success_message = '';

$error_message = $_GET['error'] ?? '';

// Handle Toggle Active action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_active') {
    $id = (int)$_POST['id'];
    $current_status = (int)$_POST['current_status'];
    $new_status = $current_status === 1 ? 0 : 1;
    
    // Check if disabling would drop active below 1
    if ($new_status === 0) {
        $active_count_stmt = $pdo->query("SELECT COUNT(*) FROM partnerships WHERE is_active = 1 AND is_archived = 0");
        $active_count = (int)$active_count_stmt->fetchColumn();
        if ($active_count <= 1) {
            header("Location: partnerships.php?error=" . urlencode("Cannot disable. At least 1 active, non-archived partnership must remain."));
            exit;
        }
    }
    
    $stmt = $pdo->prepare("UPDATE partnerships SET is_active = :status WHERE id = :id");
    if ($stmt->execute([':status' => $new_status, ':id' => $id])) {
        $success_message = "Partnership " . ($new_status ? "enabled" : "disabled") . " successfully.";
    }
}

// Handle Archive / Restore action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['archive', 'restore'])) {
    $id = (int)$_POST['id'];
    $is_archiving = $_POST['action'] === 'archive';
    $new_status = $is_archiving ? 1 : 0;
    
    if ($is_archiving) {
        $check_stmt = $pdo->prepare("SELECT is_active FROM partnerships WHERE id = :id");
        $check_stmt->execute([':id' => $id]);
        $p = $check_stmt->fetch();
        if ($p && $p['is_active'] == 1) {
            $active_count_stmt = $pdo->query("SELECT COUNT(*) FROM partnerships WHERE is_active = 1 AND is_archived = 0");
            $active_count = (int)$active_count_stmt->fetchColumn();
            if ($active_count <= 1) {
                header("Location: partnerships.php?error=" . urlencode("Cannot archive. At least 1 active, non-archived partnership must remain."));
                exit;
            }
        }
    }
    
    $stmt = $pdo->prepare("UPDATE partnerships SET is_archived = :status WHERE id = :id");
    if ($stmt->execute([':status' => $new_status, ':id' => $id])) {
        $success_message = $is_archiving ? "Partnership archived successfully." : "Partnership restored successfully.";
    }
}

$show_archived = isset($_GET['show_archived']) && $_GET['show_archived'] == '1';
$archived_filter = $show_archived ? 1 : 0;

// Fetch filtered partnerships
$stmt = $pdo->prepare("SELECT * FROM partnerships WHERE is_archived = :archived ORDER BY sort_order ASC, id ASC");
$stmt->execute([':archived' => $archived_filter]);
$partnerships = $stmt->fetchAll();

// Check count
$count_stmt = $pdo->query("SELECT 
    SUM(CASE WHEN is_archived = 0 THEN 1 ELSE 0 END) as total, 
    SUM(CASE WHEN is_active = 1 AND is_archived = 0 THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN is_active = 0 AND is_archived = 0 THEN 1 ELSE 0 END) as inactive,
    SUM(CASE WHEN is_archived = 1 THEN 1 ELSE 0 END) as archived_count
    FROM partnerships");
$stats = $count_stmt->fetch();
$total_items = (int)$stats['total'];
$active_items = (int)$stats['active'];
$inactive_items = (int)$stats['inactive'];
$archived_count = (int)$stats['archived_count'];
$max_items = 75;
$remaining_slots = $max_items - $total_items;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Partnerships - Admin Dashboard</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f9; padding: 2rem; margin: 0; }
        .container { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 1000px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 1rem; margin-bottom: 2rem; }
        .header h1 { margin: 0; font-size: 1.5rem; color: #333; }
        .nav-links a { margin-left: 1rem; color: #0056b3; text-decoration: none; }
        .nav-links a:hover { text-decoration: underline; }
        .logout-btn { color: #dc3545 !important; }
        
        .summary-cards { display: flex; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap; }
        .summary-card { flex: 1; min-width: 150px; background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 6px; padding: 1rem; text-align: center; }
        .summary-card h3 { margin: 0 0 0.5rem 0; font-size: 0.9rem; color: #666; text-transform: uppercase; letter-spacing: 0.5px; }
        .summary-card .val { font-size: 1.5rem; font-weight: bold; color: #333; }
        .val.active { color: #28a745; }
        .val.inactive { color: #dc3545; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { text-align: left; padding: 0.75rem; border-bottom: 1px solid #ddd; vertical-align: middle; }
        th { background-color: #f8f9fa; color: #444; }
        
        .logo-preview { max-width: 80px; max-height: 40px; display: block; object-fit: contain; background: #eee; padding: 2px; border-radius: 2px; }
        
        .status-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 6px; }
        .status-active { color: #28a745; font-weight: bold; display: flex; align-items: center; }
        .status-active .status-dot { background-color: #28a745; }
        .status-inactive { color: #dc3545; font-weight: bold; display: flex; align-items: center; }
        .status-inactive .status-dot { background-color: #dc3545; }
        
        .btn-edit { background: #007bff; color: white; padding: 0.4rem 0.75rem; text-decoration: none; border-radius: 4px; font-size: 0.9rem; display: inline-block; }
        .btn-edit:hover { background: #0056b3; }
        .btn-toggle { background: #f8f9fa; color: #333; border: 1px solid #ccc; padding: 0.4rem 0.75rem; border-radius: 4px; cursor: pointer; font-size: 0.9rem; transition: background 0.2s; }
        .btn-toggle:hover { background: #e2e6ea; }
        .actions-form { display: inline; }
        
        .drag-handle { 
            color: #999; 
            margin-right: 0.5rem; 
            user-select: none; 
            cursor: grab;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            transition: background 0.2s, color 0.2s;
        }
        .drag-handle:hover {
            background-color: #e9ecef;
            color: #333;
        }
        .drag-handle:active { cursor: grabbing; }
        
        /* Drag UI enhancements */
        .sortable-ghost { opacity: 0; }
        .sortable-drag {
            background-color: #ffffff;
            box-shadow: 0 8px 16px rgba(0,0,0,0.15);
            border-radius: 4px;
            opacity: 1 !important;
            border: 1px solid #0056b3;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Manage Partnerships & Affiliations</h1>
            <div class="nav-links">
                <?php if ($total_items < $max_items): ?>
                    <a href="partnership-add.php" style="background: #28a745; color: white; padding: 0.5rem 1rem; border-radius: 4px; font-weight: bold; text-decoration: none;">+ Add Partnership</a>
                <?php endif; ?>
                <a href="partnerships.php<?php echo $show_archived ? '' : '?show_archived=1'; ?>" style="color: #6c757d;">
                    <?php echo $show_archived ? 'Show Active' : 'Show Archived'; ?>
                </a>
                <a href="dashboard.php">Dashboard</a>
                <a href="logout.php" class="logout-btn">Log Out</a>
            </div>
        </div>
        
        <div class="summary-cards">
            <div class="summary-card">
                <h3>Total</h3>
                <div class="val"><?php echo $total_items; ?></div>
            </div>
            <div class="summary-card">
                <h3>Active</h3>
                <div class="val active"><?php echo $active_items; ?></div>
            </div>
            <div class="summary-card">
                <h3>Inactive</h3>
                <div class="val inactive"><?php echo $inactive_items; ?></div>
            </div>
            <div class="summary-card">
                <h3>Archived</h3>
                <div class="val" style="color: #6c757d;"><?php echo $archived_count; ?></div>
            </div>
            <div class="summary-card">
                <h3>Remaining Slots</h3>
                <div class="val"><?php echo $remaining_slots; ?> / <?php echo $max_items; ?></div>
            </div>
        </div>

        <?php if ($error_message): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; border: 1px solid #f5c6cb;">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($show_archived): ?>
            <div style="background: #e2e3e5; color: #383d41; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; border: 1px solid #d6d8db;">
                <strong>Archived Partnerships:</strong> These records are hidden from the website and default admin listings.
            </div>
        <?php endif; ?>

        <table id="partnershipsTable">
            <thead>
                <tr>
                    <th style="width: 100px;">Position</th>
                    <th>Logo</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $position = 1; foreach ($partnerships as $p): ?>
                <tr data-id="<?php echo $p['id']; ?>">
                    <td>
                        <div style="display:flex; align-items:center;">
                            <span class="drag-handle" title="Reorder Partnership">☰</span>
                            <strong>#<span class="pos-text"><?php echo $position++; ?></span></strong>
                        </div>
                    </td>
                    <td>
                        <?php 
                        $imgPath = '../uploads/logos/' . htmlspecialchars($p['logo_filename']);
                        if (!file_exists(__DIR__ . '/../uploads/logos/' . $p['logo_filename'])) {
                            // Fallback to legacy path for older records that haven't been copied
                            $imgPath = '../assets/images/logo/' . htmlspecialchars($p['logo_filename']);
                        }
                        ?>
                        <img src="<?php echo $imgPath; ?>" alt="Logo" class="logo-preview">
                    </td>
                    <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                    <td>
                        <?php if ($p['is_active']): ?>
                            <span class="status-active"><span class="status-dot"></span>Active</span>
                        <?php else: ?>
                            <span class="status-inactive"><span class="status-dot"></span>Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$show_archived): ?>
                            <a href="partnership-edit.php?id=<?php echo $p['id']; ?>" class="btn-edit">Edit</a>
                            
                            <form method="POST" class="actions-form" style="margin-left: 0.5rem;">
                                <input type="hidden" name="action" value="toggle_active">
                                <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                <input type="hidden" name="current_status" value="<?php echo $p['is_active']; ?>">
                                <button type="submit" class="btn-toggle">
                                    <?php echo $p['is_active'] ? 'Disable' : 'Enable'; ?>
                                </button>
                            </form>
                            
                            <form method="POST" class="actions-form" style="margin-left: 0.5rem;" onsubmit="return confirm('Are you sure you want to archive this record?\n\nArchived records are removed from the website but can be restored later.');">
                                <input type="hidden" name="action" value="archive">
                                <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                <button type="submit" class="btn-toggle" style="color: #dc3545; border-color: #dc3545;">Archive</button>
                            </form>
                        <?php else: ?>
                            <form method="POST" class="actions-form">
                                <input type="hidden" name="action" value="restore">
                                <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                <button type="submit" class="btn-toggle" style="background: #28a745; color: white; border-color: #28a745;">Restore</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($partnerships) === 0): ?>
                <tr>
                    <td colspan="5" style="text-align:center;">No partnerships found.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php include __DIR__ . '/includes/toast.php'; ?>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const tbody = document.querySelector('#partnershipsTable tbody');

        if(tbody) {
            new Sortable(tbody, {
                animation: 250,
                handle: '.drag-handle',
                ghostClass: 'sortable-ghost',
                dragClass: 'sortable-drag',
                forceFallback: true, // Forces custom drag styling to work everywhere
                fallbackClass: 'sortable-drag',
                onEnd: function (evt) {
                    // Calculate new positions UI
                    const rows = Array.from(tbody.querySelectorAll('tr[data-id]'));
                    const order = [];
                    rows.forEach((row, index) => {
                        order.push(row.dataset.id);
                        const posCell = row.querySelector('.pos-text');
                        if(posCell) posCell.textContent = index + 1;
                    });
                    
                    // Auto-Save AJAX
                    fetch('api/reorder_partnerships.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ order: order })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if(data.success) {
                            showToast('Partnership order saved successfully.', 'success');
                        } else {
                            showToast('Failed to save order: ' + data.error, 'error');
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        showToast('An error occurred while saving.', 'error');
                    });
                }
            });
        }
    });
    </script>
</body>
</html>
