<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
start_app_session();
require_admin();
require_method('POST');
require_same_origin();
require_csrf();

if (empty($_FILES['image']) || !is_uploaded_file($_FILES['image']['tmp_name'])) json_response(['error' => 'Choose an image to upload.'], 422);
$file = $_FILES['image'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) json_response(['error' => 'The image upload did not complete.'], 422);
if ((int)$file['size'] > 5 * 1024 * 1024) json_response(['error' => 'Product images must be 5 MB or smaller.'], 413);
if (!class_exists('finfo')) json_response(['error' => 'The PHP Fileinfo extension is required for image uploads.'], 503);
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
$extensions = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
if (!isset($extensions[$mime])) json_response(['error' => 'Choose a PNG, JPG or WebP image.'], 422);

$directory = dirname(__DIR__) . '/uploads/products';
if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
    json_response(['error' => 'The product image folder could not be created.'], 500);
}
$filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
    json_response(['error' => 'The image could not be saved. Check the upload folder permissions.'], 500);
}
json_response(['imageUrl' => '/uploads/products/' . $filename], 201);
