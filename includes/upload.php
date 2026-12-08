<?php
/**
 * GlobeTrek — Package Photo Upload Helper
 * Handles both file upload and Unsplash URL
 */

function handlePackagePhoto($conn, $file_input = 'photo_file', $url_input = 'image_url', $old_image = '') {
    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/globetrek/uploads/packages/';
    $upload_url = '/globetrek/uploads/packages/';

    // Priority 1: File upload
    if (isset($_FILES[$file_input]) && $_FILES[$file_input]['error'] === UPLOAD_ERR_OK) {
        $file     = $_FILES[$file_input];
        $allowed  = ['image/jpeg','image/jpg','image/png','image/webp','image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB

        if (!in_array($file['type'], $allowed)) {
            return ['error' => 'Only JPG, PNG, WEBP, or GIF images are allowed.'];
        }
        if ($file['size'] > $max_size) {
            return ['error' => 'Image size must be under 5MB.'];
        }

        // Delete old uploaded file if exists (not Unsplash URL)
        if (!empty($old_image) && strpos($old_image, 'http') === false) {
            $old_path = $_SERVER['DOCUMENT_ROOT'] . $old_image;
            if (file_exists($old_path)) @unlink($old_path);
        }

        // Generate unique filename
        $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'pkg_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
        $dest     = $upload_dir . $filename;

        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

        if (move_uploaded_file($file['tmp_name'], $dest)) {
            return ['url' => $upload_url . $filename];
        } else {
            return ['error' => 'Failed to save uploaded file. Check folder permissions.'];
        }
    }

    // Priority 2: Unsplash / external URL
    $url = trim($_POST[$url_input] ?? '');
    if (!empty($url)) {
        return ['url' => $url];
    }

    // Priority 3: Keep existing
    return ['url' => $old_image];
}
