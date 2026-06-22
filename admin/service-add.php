<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/icons.php';
require_login();

$error_message = '';
$max_services = 9;

// Check count
$count_stmt = $pdo->query("SELECT COUNT(*) as total FROM services");
$total_services = $count_stmt->fetch()['total'];

if ($total_services >= $max_services) {
    die("Maximum of 9 services allowed. Please go back.");
}

function generate_slug($string) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string)));
    return trim($slug, '-');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $icon = $_POST['icon'] ?? 'innovation';
    $card_desc = trim($_POST['card_description'] ?? '');
    $modal_desc = trim($_POST['modal_description'] ?? '');
    $max_sort_stmt = $pdo->query("SELECT MAX(sort_order) as m FROM services");
    $max_sort = $max_sort_stmt->fetch()['m'];
    $sort_order = (int)$max_sort + 1;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Process arrays (direct from dynamic inputs)
    $ideal_for_raw = $_POST['ideal_for'] ?? [];
    $ideal_for = [];
    if (is_array($ideal_for_raw)) {
        foreach ($ideal_for_raw as $item) {
            $item = trim($item);
            if ($item !== '') $ideal_for[] = $item;
        }
    }
    
    $services_inc_raw = $_POST['services_included'] ?? [];
    $services_included = [];
    if (is_array($services_inc_raw)) {
        foreach ($services_inc_raw as $item) {
            $item = trim($item);
            if ($item !== '') $services_included[] = $item;
        }
    }

    // Server-Side Validation
    if (empty($title) || empty($card_desc) || empty($modal_desc)) {
        $error_message = 'Title, Card Description, and Modal Description are required.';
    } elseif (strlen($title) > 35) {
        $error_message = 'Service title cannot exceed 35 characters.';
    } elseif (strlen($card_desc) > 150) {
        $error_message = 'Card description cannot exceed 150 characters.';
    } elseif (strlen($modal_desc) > 400) {
        $error_message = 'Modal description cannot exceed 400 characters.';
    } elseif (count($ideal_for) < 1 || count($ideal_for) > 4) {
        $error_message = 'Ideal For must have between 1 and 4 items.';
    } elseif (count($services_included) < 1 || count($services_included) > 8) {
        $error_message = 'Services Included must have between 1 and 8 items.';
    } else {
        // Validate individual item lengths
        foreach ($ideal_for as $item) {
            if (strlen($item) > 30) {
                $error_message = 'Each "Ideal For" item cannot exceed 30 characters.';
                break;
            }
        }
        if (!$error_message) {
            foreach ($services_included as $item) {
                if (strlen($item) > 50) {
                    $error_message = 'Each "Services Included" item cannot exceed 50 characters.';
                    break;
                }
            }
        }

        if (!$error_message) {
            $slug = generate_slug($title);
        
            // Ensure slug is unique
            $check_stmt = $pdo->prepare("SELECT id FROM services WHERE slug = :slug");
            $check_stmt->execute([':slug' => $slug]);
            if ($check_stmt->rowCount() > 0) {
                $slug .= '-' . time();
            }

            $sql = "INSERT INTO services 
                    (slug, title, icon_paths, card_description, modal_description, ideal_for, services_included, sort_order, is_active) 
                    VALUES 
                    (:slug, :title, :icon, :card_desc, :modal_desc, :ideal_for, :services_inc, :sort_order, :is_active)";
                    
            $stmt = $pdo->prepare($sql);
            $success = $stmt->execute([
                ':slug' => $slug,
                ':title' => $title,
                ':icon' => $icon,
                ':card_desc' => $card_desc,
                ':modal_desc' => $modal_desc,
                ':ideal_for' => json_encode($ideal_for),
                ':services_inc' => json_encode($services_included),
                ':sort_order' => $sort_order,
                ':is_active' => $is_active
            ]);
            
            if ($success) {
                header("Location: services.php?msg=" . urlencode("Service created successfully."));
                exit;
            } else {
                $error_message = "Database error occurred while adding.";
            }
        } // End if (!$error_message)
    } // End else
} // End POST

// Re-populate posted values if error
$posted_ideal_for = $_POST['ideal_for'] ?? [''];
if (empty($posted_ideal_for)) $posted_ideal_for = [''];
$posted_services_included = $_POST['services_included'] ?? [''];
if (empty($posted_services_included)) $posted_services_included = [''];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Service - Admin Dashboard</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f9; padding: 2rem; margin: 0; }
        .container { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 800px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 1rem; margin-bottom: 2rem; }
        .header h1 { margin: 0; font-size: 1.5rem; color: #333; }
        .nav-links a { color: #0056b3; text-decoration: none; margin-left: 1rem; }
        .nav-links a:hover { text-decoration: underline; }
        
        .form-group { margin-bottom: 1.5rem; }
        .label-row { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 0.5rem; }
        .form-group label { margin-bottom: 0; font-weight: bold; color: #444; }
        
        .form-group input[type="text"], 
        .form-group input[type="number"], 
        .form-group select,
        .form-group textarea { width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-family: sans-serif; }
        .form-group textarea { resize: vertical; min-height: 100px; }
        
        .char-counter { font-size: 0.85rem; color: #6c757d; font-weight: bold; }
        .counter-warning { color: #fd7e14 !important; }
        .counter-error { color: #dc3545 !important; }
        .input-error { border-color: #dc3545 !important; background-color: #f8d7da; }
        
        .helper-text { font-size: 0.85rem; color: #666; margin-top: 0.4rem; display: block; font-style: italic; }
        
        .dynamic-list-container { border: 1px solid #eee; padding: 1rem; border-radius: 4px; background: #fafafa; }
        .dynamic-row { display: flex; align-items: center; gap: 1rem; margin-bottom: 0.75rem; }
        .dynamic-row input { flex-grow: 1; margin: 0; }
        .dynamic-row .char-counter { white-space: nowrap; margin: 0; width: 60px; text-align: right; }
        
        .btn-remove { background: #dc3545; color: white; border: none; border-radius: 4px; padding: 0.75rem; cursor: pointer; font-size: 0.85rem; font-weight: bold; }
        .btn-remove:hover { background: #c82333; }
        .btn-add-item { background: #007bff; color: white; border: none; border-radius: 4px; padding: 0.5rem 1rem; cursor: pointer; font-size: 0.9rem; font-weight: bold; margin-top: 0.5rem; }
        .btn-add-item:hover { background: #0069d9; }
        .btn-add-item:disabled { background: #6c757d; cursor: not-allowed; opacity: 0.5; }
        
        .checkbox-label { font-weight: normal !important; display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; }
        
        .btn-save { background: #28a745; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; font-weight: bold; transition: opacity 0.2s; }
        .btn-save:hover:not(:disabled) { background: #218838; }
        .btn-save:disabled { cursor: not-allowed; opacity: 0.5; }
        .btn-cancel { display: inline-block; background: #6c757d; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 4px; font-size: 1rem; margin-left: 0.5rem; }
        .btn-cancel:hover { background: #5a6268; }
        
        #icon_preview { width: 40px; height: 40px; color: #0056b3; display: flex; align-items: center; justify-content: center; }
        #icon_preview svg { width: 100%; height: 100%; fill: currentColor; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Add New Service</h1>
            <div class="nav-links">
                <a href="services.php">&larr; Back to Services</a>
            </div>
        </div>

        <form method="POST" id="serviceForm">
            <div class="form-group">
                <div class="label-row">
                    <label for="title">Title</label>
                    <div class="char-counter" id="title_counter">0 / 35</div>
                </div>
                <input type="text" id="title" name="title" class="val-field" data-max="35" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
                <span class="helper-text">Appears as the service card heading and modal title.</span>
            </div>
            
            <div class="form-group">
                <label for="icon">Service Icon</label>
                <div style="display:flex; align-items:center; gap: 1rem; margin-top:0.5rem;">
                    <select id="icon" name="icon" required style="flex-grow:1;">
                        <?php foreach(array_keys($SERVICE_ICONS) as $iconKey): ?>
                            <option value="<?php echo htmlspecialchars($iconKey); ?>" <?php echo (($_POST['icon'] ?? '') == $iconKey) ? 'selected' : ''; ?>>
                                <?php echo ucfirst($iconKey); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="icon_preview"></div>
                </div>
            </div>
            
            <div class="form-group">
                <div class="label-row">
                    <label for="card_description">Card Description</label>
                    <div class="char-counter" id="card_description_counter">0 / 150</div>
                </div>
                <textarea id="card_description" name="card_description" class="val-field" data-max="150" required><?php echo htmlspecialchars($_POST['card_description'] ?? ''); ?></textarea>
                <span class="helper-text">Appears on the service card preview.</span>
            </div>
            
            <div class="form-group">
                <div class="label-row">
                    <label for="modal_description">Modal Description</label>
                    <div class="char-counter" id="modal_description_counter">0 / 400</div>
                </div>
                <textarea id="modal_description" name="modal_description" class="val-field" data-max="400" style="min-height: 150px;" required><?php echo htmlspecialchars($_POST['modal_description'] ?? ''); ?></textarea>
                <span class="helper-text">Appears inside the service details modal.</span>
            </div>
            
            <div class="form-group">
                <div class="label-row">
                    <label>Ideal For</label>
                    <div class="char-counter capacity-counter" id="ideal_capacity">1 / 4 items</div>
                </div>
                <div class="dynamic-list-container" id="ideal_for_container">
                    <div id="ideal_for_list">
                        <?php foreach($posted_ideal_for as $val): ?>
                            <div class="dynamic-row">
                                <input type="text" name="ideal_for[]" class="val-list-ideal" maxlength="30" value="<?php echo htmlspecialchars($val); ?>" required>
                                <div class="char-counter">0 / 30</div>
                                <button type="button" class="btn-remove">Remove</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn-add-item" id="btn_add_ideal">+ Add Item</button>
                </div>
                <span class="helper-text" style="margin-top: 0.5rem;">Appears as audience tags in the service modal.</span>
            </div>
            
            <div class="form-group">
                <div class="label-row">
                    <label>Services Included</label>
                    <div class="char-counter capacity-counter" id="services_capacity">1 / 8 items</div>
                </div>
                <div class="dynamic-list-container" id="services_included_container">
                    <div id="services_included_list">
                        <?php foreach($posted_services_included as $val): ?>
                            <div class="dynamic-row">
                                <input type="text" name="services_included[]" class="val-list-services" maxlength="50" value="<?php echo htmlspecialchars($val); ?>" required>
                                <div class="char-counter">0 / 50</div>
                                <button type="button" class="btn-remove">Remove</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn-add-item" id="btn_add_service">+ Add Item</button>
                </div>
                <span class="helper-text" style="margin-top: 0.5rem;">Appears in the 'How We Help' section of the service modal.</span>
            </div>
            
            <div style="display: flex; gap: 2rem; margin-bottom: 1.5rem; margin-top: 2rem;">
                <div class="form-group" style="margin-bottom: 0; display: flex; align-items: flex-end; padding-bottom: 0.75rem;">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" value="1" <?php echo isset($_POST['is_active']) || !isset($_POST['title']) ? 'checked' : ''; ?>>
                        <strong>Service is Active</strong> (Visible to public)
                    </label>
                </div>
            </div>
            
            <div style="margin-top: 2rem; display: flex; align-items: center; gap: 1rem;">
                <button type="submit" id="submit_btn" class="btn-save">Add Service</button>
                <a href="services.php" class="btn-cancel">Cancel</a>
                <span id="save_validation_msg" style="color:#dc3545; font-weight:bold; display:none;">Please fix validation errors before saving</span>
            </div>
        </form>
    </div>

    <?php include __DIR__ . '/includes/toast.php'; ?>

    <script>
    const iconMap = <?php echo json_encode($SERVICE_ICONS); ?>;
    
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('serviceForm');
        const submitBtn = document.getElementById('submit_btn');
        const validationMsg = document.getElementById('save_validation_msg');
        
        // Icon Preview
        const iconSelect = document.getElementById('icon');
        const iconPreview = document.getElementById('icon_preview');
        function updateIcon() {
            iconPreview.innerHTML = iconMap[iconSelect.value] ? `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${iconMap[iconSelect.value]}</svg>` : '';
        }
        iconSelect.addEventListener('change', updateIcon);
        updateIcon();
        
        // Setup simple text fields
        const textFields = document.querySelectorAll('.val-field');
        textFields.forEach(field => {
            field.addEventListener('input', validateForm);
        });

        // Setup dynamic list logic
        function setupList(listId, addBtnId, capacityId, inputClass, maxItems, maxChars) {
            const listContainer = document.getElementById(listId);
            const addBtn = document.getElementById(addBtnId);
            const capacityEl = document.getElementById(capacityId);

            function updateList() {
                const rows = listContainer.querySelectorAll('.dynamic-row');
                
                rows.forEach((row, index) => {
                    // Show remove button only if > 1 items
                    const removeBtn = row.querySelector('.btn-remove');
                    if(removeBtn) {
                        removeBtn.style.display = rows.length > 1 ? 'block' : 'none';
                    }
                    
                    // Attach listeners if not already
                    const input = row.querySelector('input');
                    if (!input.dataset.bound) {
                        input.dataset.bound = "true";
                        input.addEventListener('input', validateForm);
                    }
                    
                    if (removeBtn && !removeBtn.dataset.bound) {
                        removeBtn.dataset.bound = "true";
                        removeBtn.addEventListener('click', () => {
                            row.remove();
                            updateList();
                            validateForm();
                        });
                    }
                });

                // Update Capacity Indicator
                capacityEl.textContent = `${rows.length} / ${maxItems} items`;
                if (rows.length >= maxItems) {
                    capacityEl.classList.add('counter-error');
                    addBtn.disabled = true;
                } else {
                    capacityEl.classList.remove('counter-error');
                    addBtn.disabled = false;
                }
            }

            addBtn.addEventListener('click', () => {
                const rows = listContainer.querySelectorAll('.dynamic-row');
                if (rows.length < maxItems) {
                    const newRow = document.createElement('div');
                    newRow.className = 'dynamic-row';
                    newRow.innerHTML = `
                        <input type="text" name="${inputClass === 'val-list-ideal' ? 'ideal_for[]' : 'services_included[]'}" class="${inputClass}" maxlength="${maxChars}" required>
                        <div class="char-counter">0 / ${maxChars}</div>
                        <button type="button" class="btn-remove">Remove</button>
                    `;
                    listContainer.appendChild(newRow);
                    updateList();
                    validateForm();
                }
            });

            // Initial bind
            updateList();
        }

        setupList('ideal_for_list', 'btn_add_ideal', 'ideal_capacity', 'val-list-ideal', 4, 30);
        setupList('services_included_list', 'btn_add_service', 'services_capacity', 'val-list-services', 8, 50);

        function updateCounterUI(field, maxChars) {
            const len = field.value.length;
            let counter = null;
            if(field.nextElementSibling && field.nextElementSibling.classList.contains('char-counter')) {
                counter = field.nextElementSibling;
            } else {
                counter = document.getElementById(field.id + '_counter');
            }
            if(counter) {
                counter.textContent = `${len} / ${maxChars}`;
                counter.classList.remove('counter-warning', 'counter-error');
                field.classList.remove('input-error');
                
                if (len > maxChars) {
                    counter.classList.add('counter-error');
                    field.classList.add('input-error');
                } else if (len >= maxChars * 0.8) {
                    counter.classList.add('counter-warning');
                }
            }
            return len <= maxChars && len > 0;
        }

        function validateForm() {
            let isValid = true;
            
            // Standard fields
            textFields.forEach(field => {
                const maxChars = parseInt(field.dataset.max);
                if (!updateCounterUI(field, maxChars)) isValid = false;
                if (field.value.trim() === '') isValid = false;
            });

            // Dynamic fields
            const idealInputs = document.querySelectorAll('.val-list-ideal');
            if(idealInputs.length < 1 || idealInputs.length > 4) isValid = false;
            idealInputs.forEach(input => {
                if(!updateCounterUI(input, 30)) isValid = false;
                if(input.value.trim() === '') isValid = false;
            });

            const serviceInputs = document.querySelectorAll('.val-list-services');
            if(serviceInputs.length < 1 || serviceInputs.length > 8) isValid = false;
            serviceInputs.forEach(input => {
                if(!updateCounterUI(input, 50)) isValid = false;
                if(input.value.trim() === '') isValid = false;
            });

            submitBtn.disabled = !isValid;
            validationMsg.style.display = isValid ? 'none' : 'inline-block';
        }

        // Run once on load to populate counters properly
        validateForm();
    });
    </script>
</body>
</html>
