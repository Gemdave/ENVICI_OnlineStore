<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require_method('GET');
$query = db()->query('SELECT id, name, category, summary, description, image_url FROM products WHERE is_published = 1 ORDER BY created_at DESC');
json_response(['products' => $query->fetchAll()]);
