<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/image_processor.php';
require_login();

$max_items = 75;
$stmt = $pdo->query("SELECT COUNT(*) FROM partnerships");
$total_items = $stmt->fetchColumn();

if ($total_items >= $max_items) {
    header("Location: partnerships.php?msg=" . urlencode("Maximum capacity reached."));
    exit;
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($name)) {
        $error_message = "Organization name is required.";
    } elseif (!isset($_FILES['logo']) || $_FILES['logo']['error'] === UPLOAD_ERR_NO_FILE) {
        $error_message = "Please upload a logo.";
    } else {
        // Generate a safe unique filename
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if ($ext === 'svg+xml') $ext = 'svg';
        // Enforce extension validation
        if (!in_array($ext, ['png', 'webp', 'svg'])) {
            $error_message = "Only PNG, WEBP, and SVG formats are allowed.";
        } else {
            $filename = uniqid('logo_') . '_' . time() . '.' . $ext;
            $destination = __DIR__ . '/../uploads/logos/' . $filename;
            
            $processResult = process_logo_upload($_FILES['logo'], $destination);
            
            if ($processResult['success']) {
                // Insert into DB
                // Put it at the end of the list
                $stmt = $pdo->query("SELECT MAX(sort_order) FROM partnerships");
                $max_sort = $stmt->fetchColumn();
                $sort_order = $max_sort ? $max_sort + 1 : 1;
                
                try {
                    $stmt = $pdo->prepare("INSERT INTO partnerships (name, logo_filename, is_active, sort_order) VALUES (:name, :logo, :active, :sort)");
                    $stmt->execute([
                        ':name' => $name,
                        ':logo' => $filename,
                        ':active' => $is_active,
                        ':sort' => $sort_order
                    ]);
                    
                    header("Location: partnerships.php?msg=" . urlencode("Partnership added successfully."));
                    exit;
                } catch (PDOException $e) {
                    $error_message = "Database error: " . $e->getMessage();
                }
            } else {
                $error_message = $processResult['error'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Partnership - Admin Dashboard</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f9; padding: 2rem; margin: 0; }
        .container { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 600px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 1rem; margin-bottom: 2rem; }
        .header h1 { margin: 0; font-size: 1.5rem; color: #333; }
        .nav-links a { color: #0056b3; text-decoration: none; margin-left: 1rem; }
        .nav-links a:hover { text-decoration: underline; }
        
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; font-weight: bold; color: #333; margin-bottom: 0.5rem; }
        .form-group input[type="text"], .form-group select { width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-family: sans-serif; font-size: 1rem; }
        
        .file-upload-wrapper { border: 2px dashed #ccc; padding: 2rem; text-align: center; border-radius: 4px; background: #fafafa; cursor: pointer; position: relative; }
        .file-upload-wrapper.dragover { border-color: #0056b3; background: #eef5ff; }
        .file-upload-wrapper input[type="file"] { position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
        
        .preview-area { display: none; margin-top: 1rem; text-align: center; }
        .preview-image { max-width: 100%; max-height: 200px; border-radius: 4px; border: 1px solid #eee; padding: 0.5rem; background: #fff; }
        .file-info { font-size: 0.85rem; color: #666; margin-top: 0.5rem; }
        
        .checkbox-label { display: flex; align-items: center; font-weight: normal !important; cursor: pointer; }
        .checkbox-label input { margin-right: 0.5rem; width: 18px; height: 18px; }
        
        .btn-save { background: #28a745; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; font-weight: bold; }
        .btn-save:hover { background: #218838; }
        .btn-cancel { display: inline-block; background: #6c757d; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 4px; font-size: 1rem; margin-left: 0.5rem; }
        .btn-cancel:hover { background: #5a6268; }
        
        .helper-text { font-size: 0.85rem; color: #666; margin-top: 0.4rem; display: block; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Add Partnership</h1>
            <div class="nav-links">
                <a href="partnerships.php">&larr; Back to Partnerships</a>
            </div>
        </div>

        <form method="POST" enctype="multipart/form-data" id="partnershipForm">
            <div class="form-group">
                <label for="name">Organization Name *</label>
                <input type="text" id="name" name="name" required>
            </div>
            
            <div class="form-group">
                <label>Organization Logo *</label>
                <div class="file-upload-wrapper" id="dropZone">
                    <span id="uploadPrompt">Drag & drop a logo here or click to browse</span><br>
                    <span style="font-size: 0.8rem; color: #888;">Supports PNG, WEBP, SVG. Max 1MB.</span>
                    <input type="file" id="logo" name="logo" accept=".png,.webp,.svg,image/png,image/webp,image/svg+xml" required>
                </div>
                
                <div class="preview-area" id="previewArea">
                    <img src="" alt="Preview" class="preview-image" id="previewImg">
                    <div class="file-info" id="fileInfo"></div>
                    <button type="button" id="replaceBtn" style="margin-top: 0.5rem; padding: 0.4rem 0.8rem; border-radius: 4px; border: 1px solid #ccc; cursor: pointer;">Replace Logo</button>
                </div>
            </div>

            <div class="form-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="is_active" value="1" checked>
                    Set as Active
                </label>
                <span class="helper-text">Inactive partners will not appear on the website.</span>
            </div>

            <div style="margin-top: 2rem;">
                <button type="submit" class="btn-save">Save Partnership</button>
                <a href="partnerships.php" class="btn-cancel">Cancel</a>
            </div>
        </form>
    </div>

    <?php include __DIR__ . '/includes/toast.php'; ?>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const fileInput = document.getElementById('logo');
        const dropZone = document.getElementById('dropZone');
        const previewArea = document.getElementById('previewArea');
        const previewImg = document.getElementById('previewImg');
        const fileInfo = document.getElementById('fileInfo');
        const replaceBtn = document.getElementById('replaceBtn');
        const form = document.getElementById('partnershipForm');
        
        // Client-side validation limits
        const MAX_FILE_SIZE = 1 * 1024 * 1024; // 1 MB
        const ALLOWED_TYPES = ['image/png', 'image/webp', 'image/svg+xml'];

        function handleFiles(files) {
            if (files.length === 0) return;
            const file = files[0];
            
            // Client validation
            if (!ALLOWED_TYPES.includes(file.type) && !file.name.toLowerCase().endsWith('.svg')) {
                showToast('Invalid file format. Only PNG, WEBP, and SVG allowed.', 'error');
                fileInput.value = '';
                return;
            }
            if (file.size > MAX_FILE_SIZE) {
                showToast('File too large. Maximum size is 1MB.', 'error');
                fileInput.value = '';
                return;
            }
            
            // Preview
            const reader = new FileReader();
            reader.onload = (e) => {
                previewImg.src = e.target.result;
                fileInfo.textContent = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
                dropZone.style.display = 'none';
                previewArea.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }

        fileInput.addEventListener('change', (e) => handleFiles(e.target.files));
        
        replaceBtn.addEventListener('click', () => {
            fileInput.value = '';
            dropZone.style.display = 'block';
            previewArea.style.display = 'none';
            fileInput.click();
        });

        // Drag & Drop
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults (e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => dropZone.classList.add('dragover'), false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => dropZone.classList.remove('dragover'), false);
        });

        dropZone.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            if(files.length > 0) {
                fileInput.files = files; // Assign to input
                handleFiles(files);
            }
        }, false);
    });
    </script>
</body>
</html>
