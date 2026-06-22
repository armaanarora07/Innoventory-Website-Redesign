<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: testimonials.php");
    exit;
}

$id = (int)$_GET['id'];
$error_message = '';

// Fetch existing testimonial
$stmt = $pdo->prepare("SELECT * FROM testimonials WHERE id = :id");
$stmt->execute([':id' => $id]);
$testimonial = $stmt->fetch();

if (!$testimonial) {
    header("Location: testimonials.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $author = trim($_POST['author'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $quote = trim($_POST['quote'] ?? '');
    $featured = isset($_POST['featured']) ? 1 : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Check min active rule if disabling
    if ($testimonial['is_active'] == 1 && $is_active == 0) {
        $active_count_stmt = $pdo->query("SELECT COUNT(*) FROM testimonials WHERE is_active = 1");
        $active_count = (int)$active_count_stmt->fetchColumn();
        if ($active_count <= 3) {
            $is_active = 1; // Force it to remain active
            $error_message = "Cannot disable. A minimum of 3 active testimonials is required.";
        }
    }

    if (!$error_message) {
        // Server-side validation
        $errors = [];
        if (empty($author)) {
            $errors[] = "Author is required.";
        } elseif (strlen($author) > 50) {
            $errors[] = "Author must be under 50 characters.";
        }
        
        if (empty($title) && empty($company)) {
            $errors[] = "At least one of Title or Company must be provided.";
        }
        
        if (strlen($title) > 60) $errors[] = "Title must be under 60 characters.";
        if (strlen($company) > 60) $errors[] = "Company must be under 60 characters.";
        
        if (empty($category)) {
            $errors[] = "Category is required.";
        } elseif (strlen($category) > 40) {
            $errors[] = "Category must be under 40 characters.";
        }
        
        if (empty($quote)) {
            $errors[] = "Quote is required.";
        } elseif (strlen($quote) > 600) {
            $errors[] = "Quote must be under 600 characters.";
        }
        
        if (empty($errors)) {
            $sql = "UPDATE testimonials 
                    SET author = :author, 
                        title = :title, 
                        company = :company, 
                        quote = :quote, 
                        category = :category, 
                        featured = :featured, 
                        is_active = :is_active 
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $success = $stmt->execute([
                ':author' => $author,
                ':title' => $title,
                ':company' => $company,
                ':quote' => $quote,
                ':category' => $category,
                ':featured' => $featured,
                ':is_active' => $is_active,
                ':id' => $id
            ]);
            
            if ($success) {
                header("Location: testimonials.php?msg=" . urlencode("Testimonial saved successfully."));
                exit;
            } else {
                $error_message = "Database error. Failed to update testimonial.";
            }
        } else {
            $error_message = implode("\n", $errors);
        }
    }
    
    // Re-populate the array so the form shows the user's attempted values if error occurs
    $testimonial['author'] = $author;
    $testimonial['title'] = $title;
    $testimonial['company'] = $company;
    $testimonial['category'] = $category;
    $testimonial['quote'] = $quote;
    $testimonial['featured'] = $featured;
    $testimonial['is_active'] = $is_active;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Testimonial - Admin Dashboard</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f9; padding: 2rem; margin: 0; }
        .container { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 800px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 1rem; margin-bottom: 2rem; }
        .header h1 { margin: 0; font-size: 1.5rem; color: #333; }
        .nav-links a { margin-left: 1rem; color: #0056b3; text-decoration: none; }
        
        .form-group { margin-bottom: 1.5rem; }
        .label-row { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 0.5rem; }
        .form-group label { display: block; margin-bottom: 0; font-weight: bold; color: #333; }
        .form-group input[type="text"], .form-group textarea { width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 4px; font-family: inherit; font-size: 1rem; box-sizing: border-box; }
        .form-group textarea { resize: vertical; min-height: 100px; }
        
        .char-counter { font-size: 0.85rem; color: #6c757d; font-weight: bold; }
        .counter-warning { color: #fd7e14 !important; }
        .counter-error { color: #dc3545 !important; }
        .input-error { border-color: #dc3545 !important; background-color: #f8d7da; }
        
        .helper-text { font-size: 0.85rem; color: #666; margin-top: 0.4rem; display: block; font-style: italic; }
        
        .btn-submit { background: #007bff; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; font-size: 1rem; cursor: pointer; font-weight: bold; }
        .btn-submit:hover { background: #0056b3; }
        .btn-submit:disabled { background: #6c757d; cursor: not-allowed; }
        
        .error-msg { background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; border: 1px solid #f5c6cb; }
        
        .checkbox-label { display: flex; align-items: center; gap: 0.5rem; font-weight: normal; cursor: pointer; }
        .checkbox-label input { width: 1.2rem; height: 1.2rem; cursor: pointer; }
        
        .or-divider { text-align: center; font-weight: bold; color: #999; margin: -0.5rem 0 1rem 0; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Edit Testimonial</h1>
            <div class="nav-links">
                <a href="testimonials.php">&larr; Back to Testimonials</a>
            </div>
        </div>



        <form method="POST" id="testimonialForm">
            
            <div class="form-group">
                <div class="label-row">
                    <label for="category">Category *</label>
                    <span class="char-counter" id="category_counter">0 / 40</span>
                </div>
                <input type="text" id="category" name="category" required value="<?php echo htmlspecialchars($testimonial['category']); ?>" data-max="40">
                <span class="helper-text">Appears as the heading on the testimonial card.</span>
            </div>
            
            <div class="form-group">
                <div class="label-row">
                    <label for="quote">Quote *</label>
                    <span class="char-counter" id="quote_counter">0 / 600</span>
                </div>
                <textarea id="quote" name="quote" required data-max="600"><?php echo htmlspecialchars($testimonial['quote']); ?></textarea>
                <span class="helper-text">Appears on the card preview and full modal.</span>
            </div>
            
            <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 6px; border: 1px solid #eee; margin-bottom: 1.5rem;">
                <h3 style="margin-top: 0; margin-bottom: 1rem; font-size: 1.1rem;">Author Details</h3>
                
                <div class="form-group">
                    <div class="label-row">
                        <label for="author">Author Name *</label>
                        <span class="char-counter" id="author_counter">0 / 50</span>
                    </div>
                    <input type="text" id="author" name="author" required value="<?php echo htmlspecialchars($testimonial['author']); ?>" data-max="50">
                    <span class="helper-text">Appears on both the card and modal.</span>
                </div>
                
                <div class="or-divider">AND AT LEAST ONE OF:</div>
                
                <div style="display: flex; gap: 1rem;">
                    <div class="form-group" style="flex: 1;">
                        <div class="label-row">
                            <label for="company">Company</label>
                            <span class="char-counter" id="company_counter">0 / 60</span>
                        </div>
                        <input type="text" id="company" name="company" value="<?php echo htmlspecialchars($testimonial['company']); ?>" data-max="60">
                        <span class="helper-text">Appears beneath the author on the card.</span>
                    </div>
                    
                    <div class="form-group" style="flex: 1;">
                        <div class="label-row">
                            <label for="title">Job Title</label>
                            <span class="char-counter" id="title_counter">0 / 60</span>
                        </div>
                        <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($testimonial['title']); ?>" data-max="60">
                        <span class="helper-text">Appears beneath the author in the modal.</span>
                    </div>
                </div>
            </div>
            
            <div style="display: flex; gap: 2rem; margin-bottom: 1.5rem; margin-top: 2rem;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="checkbox-label">
                        <input type="checkbox" name="featured" value="1" <?php echo $testimonial['featured'] ? 'checked' : ''; ?>>
                        <strong>Featured Testimonial</strong>
                    </label>
                    <span class="helper-text" style="margin-left: 1.7rem;">Flags this testimonial for future marketing highlights.</span>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" value="1" <?php echo $testimonial['is_active'] ? 'checked' : ''; ?>>
                        <strong>Active Status</strong>
                    </label>
                    <span class="helper-text" style="margin-left: 1.7rem;">Visible to public.</span>
                </div>
            </div>

            <button type="submit" class="btn-submit" id="submitBtn">Update Testimonial</button>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('testimonialForm');
        const submitBtn = document.getElementById('submitBtn');
        const titleInput = document.getElementById('title');
        const companyInput = document.getElementById('company');
        
        const inputs = form.querySelectorAll('input[type="text"], textarea');
        
        function updateCounter(input) {
            const max = parseInt(input.getAttribute('data-max'), 10);
            if(!max) return;
            const counter = document.getElementById(input.id + '_counter');
            if(!counter) return;
            
            const len = input.value.length;
            counter.textContent = `${len} / ${max}`;
            
            counter.classList.remove('counter-warning', 'counter-error');
            input.classList.remove('input-error');
            
            if (len > max) {
                counter.classList.add('counter-error');
                input.classList.add('input-error');
            } else if (len >= max * 0.8) {
                counter.classList.add('counter-warning');
            }
        }
        
        function validateForm() {
            let isValid = true;
            
            // Check cross-field requirement
            if (titleInput.value.trim() === '' && companyInput.value.trim() === '') {
                isValid = false;
                titleInput.style.borderColor = '#dc3545';
                companyInput.style.borderColor = '#dc3545';
            } else {
                if(!titleInput.classList.contains('input-error')) titleInput.style.borderColor = '';
                if(!companyInput.classList.contains('input-error')) companyInput.style.borderColor = '';
            }
            
            // Check character limits
            inputs.forEach(input => {
                const max = parseInt(input.getAttribute('data-max'), 10);
                if (max && input.value.length > max) {
                    isValid = false;
                }
            });
            
            submitBtn.disabled = !isValid;
        }

        inputs.forEach(input => {
            // Initial call
            updateCounter(input);
            
            input.addEventListener('input', () => {
                updateCounter(input);
                validateForm();
            });
        });
        
        // Initial cross-field validation
        validateForm();
    });
    </script>
    <?php include_once __DIR__ . '/includes/toast.php'; ?>
</body>
</html>
