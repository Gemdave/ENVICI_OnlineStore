<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
start_app_session();
require_admin();
require_method('GET', 'POST', 'PUT', 'PATCH');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $query = $pdo->query('SELECT id, name, category, summary, description, image_url, is_published, created_at, updated_at FROM products ORDER BY created_at DESC');
    json_response(['products' => $query->fetchAll()]);
}

require_same_origin();
require_csrf();
$data = request_json();

if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
    $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id || !array_key_exists('isPublished', $data)) json_response(['error' => 'Product status update is invalid.'], 422);
    $update = $pdo->prepare('UPDATE products SET is_published = ? WHERE id = ?');
    $update->execute([(int)(bool)$data['isPublished'], $id]);
    if ($update->rowCount() === 0) {
        $exists = $pdo->prepare('SELECT id FROM products WHERE id = ?');
        $exists->execute([$id]);
        if (!$exists->fetch()) json_response(['error' => 'Product not found.'], 404);
    }
    json_response(['ok' => true]);
}

$name = input_string($data, 'name', 140);
$category = input_string($data, 'category', 80);
$summary = input_string($data, 'summary', 220);
$description = input_string($data, 'description', 20000, false);
$imageUrl = input_string($data, 'imageUrl', 500, false);
if ($imageUrl !== '' && !preg_match('#^/uploads/products/[a-f0-9]{32}\.(png|jpg|webp)$#', $imageUrl)) {
    json_response(['error' => 'Choose a valid product image upload.'], 422);
}
$published = (int)(bool)($data['isPublished'] ?? false);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $insert = $pdo->prepare('INSERT INTO products (name, category, summary, description, image_url, is_published) VALUES (?, ?, ?, ?, ?, ?)');
    $insert->execute([$name, $category, $summary, $description, $imageUrl ?: null, $published]);
    json_response(['id' => (int)$pdo->lastInsertId()], 201);
}

$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) json_response(['error' => 'Product ID is invalid.'], 422);
$update = $pdo->prepare('UPDATE products SET name = ?, category = ?, summary = ?, description = ?, image_url = ?, is_published = ? WHERE id = ?');
$update->execute([$name, $category, $summary, $description, $imageUrl ?: null, $published, $id]);
if ($update->rowCount() === 0) {
    $exists = $pdo->prepare('SELECT id FROM products WHERE id = ?');
    $exists->execute([$id]);
    if (!$exists->fetch()) json_response(['error' => 'Product not found.'], 404);
}
json_response(['ok' => true]);
