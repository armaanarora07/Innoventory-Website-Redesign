<?php

/**
 * Validates and processes an uploaded image (PNG, WEBP, SVG).
 * - SVG is moved as-is.
 * - PNG/WEBP are resized to max 400px longest side and saved securely.
 * 
 * @param array $file The $_FILES['input_name'] array
 * @param string $destination The absolute path to save the final file
 * @return array ['success' => bool, 'error' => string|null]
 */
function process_logo_upload($file, $destination) {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'error' => 'No file uploaded or upload failed.'];
    }

    if ($file['size'] > 1048576) { // 1 MB
        return ['success' => false, 'error' => 'File size exceeds 1MB limit.'];
    }

    // Detect true MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = ['image/png', 'image/webp', 'image/svg+xml', 'image/svg'];
    
    if (!in_array($mimeType, $allowedMimes)) {
        return ['success' => false, 'error' => 'Invalid file format. Only PNG, WEBP, and SVG are allowed. Found: ' . $mimeType];
    }

    // SVG - direct copy after basic validation
    if (strpos($mimeType, 'svg') !== false) {
        $content = file_get_contents($file['tmp_name']);
        // Basic SVG sanitization/check to prevent XSS (very rudimentary)
        if (stripos($content, '<script') !== false) {
             return ['success' => false, 'error' => 'SVG file contains script tags, which are not allowed.'];
        }
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return ['success' => true];
        } else {
            return ['success' => false, 'error' => 'Failed to move uploaded SVG.'];
        }
    }

    // Fallback: If GD extension is not loaded, skip processing and just save the file
    if (!extension_loaded('gd')) {
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return ['success' => true, 'warning' => 'GD extension missing. Logo saved without resizing/optimization.'];
        } else {
            return ['success' => false, 'error' => 'Failed to move uploaded file.'];
        }
    }

    // PNG / WEBP processing
    $maxSize = 400;
    
    switch ($mimeType) {
        case 'image/png':
            $image = @imagecreatefrompng($file['tmp_name']);
            break;
        case 'image/webp':
            $image = @imagecreatefromwebp($file['tmp_name']);
            break;
        default:
            return ['success' => false, 'error' => 'Unsupported image type.'];
    }

    if (!$image) {
        return ['success' => false, 'error' => 'Failed to parse image. File may be corrupted.'];
    }

    $origWidth = imagesx($image);
    $origHeight = imagesy($image);

    if ($origWidth > $maxSize || $origHeight > $maxSize) {
        // Resize needed
        if ($origWidth > $origHeight) {
            $newWidth = $maxSize;
            $newHeight = (int)($origHeight * ($maxSize / $origWidth));
        } else {
            $newHeight = $maxSize;
            $newWidth = (int)($origWidth * ($maxSize / $origHeight));
        }

        $newImage = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preserve transparency
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
        $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
        imagefilledrectangle($newImage, 0, 0, $newWidth, $newHeight, $transparent);
        
        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
        
        imagedestroy($image);
        $image = $newImage;
    } else {
        // Preserve transparency on original if no resize
        imagealphablending($image, false);
        imagesavealpha($image, true);
    }

    // Save output
    $success = false;
    if ($mimeType === 'image/png') {
        $success = imagepng($image, $destination, 9); // Max compression
    } else {
        $success = imagewebp($image, $destination, 85); // 85% quality
    }
    
    imagedestroy($image);

    if ($success) {
        return ['success' => true];
    } else {
        return ['success' => false, 'error' => 'Failed to save processed image.'];
    }
}
