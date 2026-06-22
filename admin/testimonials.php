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
    
    // Check if disabling would drop active below 3
    if ($new_status === 0) {
        $active_count_stmt = $pdo->query("SELECT COUNT(*) FROM testimonials WHERE is_active = 1 AND is_archived = 0");
        $active_count = (int)$active_count_stmt->fetchColumn();
        if ($active_count <= 3) {
            header("Location: testimonials.php?error=" . urlencode("Cannot disable testimonial. At least 3 active, non-archived testimonials are required."));
            exit;
        }
    }
    
    $stmt = $pdo->prepare("UPDATE testimonials SET is_active = :status WHERE id = :id");
    if ($stmt->execute([':status' => $new_status, ':id' => $id])) {
        $success_message = $new_status === 1 ? "Testimonial enabled successfully." : "Testimonial disabled successfully.";
    }
}

// Handle Toggle Featured action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_featured') {
    $id = (int)$_POST['id'];
    $current_featured = (int)$_POST['current_featured'];
    $new_featured = $current_featured === 1 ? 0 : 1;
    
    $stmt = $pdo->prepare("UPDATE testimonials SET featured = :featured WHERE id = :id");
    if ($stmt->execute([':featured' => $new_featured, ':id' => $id])) {
        $success_message = "Featured status updated.";
    }
}

// Handle Archive / Restore action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['archive', 'restore'])) {
    $id = (int)$_POST['id'];
    $is_archiving = $_POST['action'] === 'archive';
    $new_status = $is_archiving ? 1 : 0;
    
    if ($is_archiving) {
        $check_stmt = $pdo->prepare("SELECT is_active FROM testimonials WHERE id = :id");
        $check_stmt->execute([':id' => $id]);
        $t = $check_stmt->fetch();
        if ($t && $t['is_active'] == 1) {
            $active_count_stmt = $pdo->query("SELECT COUNT(*) FROM testimonials WHERE is_active = 1 AND is_archived = 0");
            $active_count = (int)$active_count_stmt->fetchColumn();
            if ($active_count <= 3) {
                header("Location: testimonials.php?error=" . urlencode("Cannot archive. At least 3 active, non-archived testimonials are required."));
                exit;
            }
        }
    }
    
    $stmt = $pdo->prepare("UPDATE testimonials SET is_archived = :status WHERE id = :id");
    if ($stmt->execute([':status' => $new_status, ':id' => $id])) {
        $success_message = $is_archiving ? "Testimonial archived successfully." : "Testimonial restored successfully.";
    }
}

$show_archived = isset($_GET['show_archived']) && $_GET['show_archived'] == '1';
$archived_filter = $show_archived ? 1 : 0;

// Fetch filtered testimonials
$stmt = $pdo->prepare("SELECT id, author, company, featured, is_active, sort_order, is_archived FROM testimonials WHERE is_archived = :archived ORDER BY sort_order ASC, id ASC");
$stmt->execute([':archived' => $archived_filter]);
$testimonials = $stmt->fetchAll();

// Check count
$count_stmt = $pdo->query("SELECT 
    SUM(CASE WHEN is_archived = 0 THEN 1 ELSE 0 END) as total, 
    SUM(CASE WHEN is_active = 1 AND is_archived = 0 THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN is_active = 0 AND is_archived = 0 THEN 1 ELSE 0 END) as inactive,
    SUM(CASE WHEN featured = 1 AND is_archived = 0 THEN 1 ELSE 0 END) as featured_count,
    SUM(CASE WHEN is_archived = 1 THEN 1 ELSE 0 END) as archived_count
    FROM testimonials");
$stats = $count_stmt->fetch();
$total_items = (int)$stats['total'];
$active_items = (int)$stats['active'];
$inactive_items = (int)$stats['inactive'];
$featured_count = (int)$stats['featured_count'];
$archived_count = (int)$stats['archived_count'];
$max_items = 30;
$remaining_slots = $max_items - $total_items;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Testimonials - Admin Dashboard</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f9; padding: 2rem; margin: 0; }
        .container { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 1100px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 1rem; margin-bottom: 2rem; }
        .header h1 { margin: 0; font-size: 1.5rem; color: #333; }
        .nav-links a { margin-left: 1rem; color: #0056b3; text-decoration: none; }
        .nav-links a:hover { text-decoration: underline; }
        .logout-btn { color: #dc3545 !important; }
        
        .summary-cards { display: flex; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap; }
        .summary-card { flex: 1; min-width: 120px; background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 6px; padding: 1rem; text-align: center; }
        .summary-card h3 { margin: 0 0 0.5rem 0; font-size: 0.85rem; color: #666; text-transform: uppercase; letter-spacing: 0.5px; }
        .summary-card .val { font-size: 1.5rem; font-weight: bold; color: #333; }
        .val.active { color: #28a745; }
        .val.inactive { color: #dc3545; }
        .val.featured { color: #f39c12; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { text-align: left; padding: 0.75rem; border-bottom: 1px solid #ddd; vertical-align: middle; }
        th { background-color: #f8f9fa; color: #444; }
        
        .status-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 6px; }
        .status-active { color: #28a745; font-weight: bold; display: flex; align-items: center; }
        .status-active .status-dot { background-color: #28a745; }
        .status-inactive { color: #dc3545; font-weight: bold; display: flex; align-items: center; }
        .status-inactive .status-dot { background-color: #dc3545; }
        
        .badge-featured { background: #fff3cd; color: #856404; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: bold; border: 1px solid #ffeeba; }
        
        .btn-edit { background: #007bff; color: white; padding: 0.4rem 0.75rem; text-decoration: none; border-radius: 4px; font-size: 0.9rem; display: inline-block; }
        .btn-edit:hover { background: #0056b3; }
        .btn-toggle { background: #f8f9fa; color: #333; border: 1px solid #ccc; padding: 0.4rem 0.75rem; border-radius: 4px; cursor: pointer; font-size: 0.9rem; transition: background 0.2s; }
        .btn-toggle:hover { background: #e2e6ea; }
        .actions-form { display: inline; }
        
        .success-msg { background: #d4edda; color: #155724; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; border: 1px solid #c3e6cb; }
        .error-msg { background: #fff3cd; color: #856404; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; border: 1px solid #ffeeba; }
        .error-banner { background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; border: 1px solid #f5c6cb; }
        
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
            <h1>Manage Testimonials</h1>
            <div class="nav-links">
                <?php if ($total_items < $max_items): ?>
                    <a href="testimonial-add.php" style="background: #28a745; color: white; padding: 0.5rem 1rem; border-radius: 4px; font-weight: bold; text-decoration: none;">+ Add Testimonial</a>
                <?php endif; ?>
                <a href="testimonials.php<?php echo $show_archived ? '' : '?show_archived=1'; ?>" style="color: #6c757d;">
                    <?php echo $show_archived ? 'Show Active' : 'Show Archived'; ?>
                </a>
                <a href="services.php">Services</a>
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
                <h3>Featured</h3>
                <div class="val featured"><?php echo $featured_count; ?></div>
            </div>
            <div class="summary-card">
                <h3>Archived</h3>
                <div class="val" style="color: #6c757d;"><?php echo $archived_count; ?></div>
            </div>
            <div class="summary-card">
                <h3>Remaining Slots</h3>
                <div class="val"><?php echo $remaining_slots; ?></div>
            </div>
        </div>
        
        <?php if ($error_message): ?>
            <div class="error-banner">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($show_archived): ?>
            <div style="background: #e2e3e5; color: #383d41; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; border: 1px solid #d6d8db;">
                <strong>Archived Testimonials:</strong> These records are hidden from the website and default admin listings.
            </div>
        <?php endif; ?>

        <?php if ($total_items >= $max_items): ?>
            <div class="error-msg">Maximum of <?php echo $max_items; ?> testimonials allowed. You cannot create more unless you delete existing ones.</div>
        <?php endif; ?>
        


        <table id="testimonialsTable">
            <thead>
                <tr>
                    <th style="width: 100px;">Position</th>
                    <th>Author</th>
                    <th>Company</th>
                    <th>Featured</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $position = 1; foreach ($testimonials as $t): ?>
                <tr data-id="<?php echo $t['id']; ?>">
                    <td>
                        <div style="display:flex; align-items:center;">
                            <span class="drag-handle" title="Reorder Testimonial">☰</span>
                            <strong>#<span class="pos-text"><?php echo $position++; ?></span></strong>
                        </div>
                    </td>
                    <td><strong><?php echo htmlspecialchars($t['author']); ?></strong></td>
                    <td><?php echo htmlspecialchars($t['company']); ?></td>
                    <td>
                        <?php if ($t['featured']): ?>
                            <span class="badge-featured">★ Featured</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($t['is_active']): ?>
                            <span class="status-active"><span class="status-dot"></span>Active</span>
                        <?php else: ?>
                            <span class="status-inactive"><span class="status-dot"></span>Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$show_archived): ?>
                            <a href="testimonial-edit.php?id=<?php echo $t['id']; ?>" class="btn-edit">Edit</a>
                            
                            <form method="POST" class="actions-form" style="margin-left: 0.5rem;">
                                <input type="hidden" name="action" value="toggle_featured">
                                <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                <input type="hidden" name="current_featured" value="<?php echo $t['featured']; ?>">
                                <button type="submit" class="btn-toggle" title="Toggle Featured">
                                    <?php echo $t['featured'] ? 'Unfeature' : 'Feature'; ?>
                                </button>
                            </form>

                            <form method="POST" class="actions-form" style="margin-left: 0.5rem;">
                                <input type="hidden" name="action" value="toggle_active">
                                <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                <input type="hidden" name="current_status" value="<?php echo $t['is_active']; ?>">
                                <button type="submit" class="btn-toggle">
                                    <?php echo $t['is_active'] ? 'Disable' : 'Enable'; ?>
                                </button>
                            </form>
                            
                            <form method="POST" class="actions-form" style="margin-left: 0.5rem;" onsubmit="return confirm('Are you sure you want to archive this record?\n\nArchived records are removed from the website but can be restored later.');">
                                <input type="hidden" name="action" value="archive">
                                <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                <button type="submit" class="btn-toggle" style="color: #dc3545; border-color: #dc3545;">Archive</button>
                            </form>
                        <?php else: ?>
                            <form method="POST" class="actions-form">
                                <input type="hidden" name="action" value="restore">
                                <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                <button type="submit" class="btn-toggle" style="background: #28a745; color: white; border-color: #28a745;">Restore</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($testimonials) === 0): ?>
                <tr>
                    <td colspan="6" style="text-align:center;">No testimonials found.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php include_once __DIR__ . '/includes/toast.php'; ?>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const tbody = document.querySelector('#testimonialsTable tbody');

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
                    fetch('api/reorder_testimonials.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ order: order })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if(data.success) {
                            showToast('Testimonial order saved successfully.', 'success');
                        } else {
                            showToast('Failed to save order.', 'error');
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
