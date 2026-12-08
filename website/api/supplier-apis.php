<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
start_app_session();
require_admin();
require_method('GET', 'POST', 'PUT', 'DELETE');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $query = $pdo->query('SELECT id, name, provider, base_url, is_enabled, (api_key_ciphertext IS NOT NULL) AS has_credential, created_at, updated_at FROM supplier_apis ORDER BY created_at DESC');
    json_response(['connections' => $query->fetchAll()]);
}

require_same_origin();
require_csrf();
$data = request_json();
$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if (!$id) json_response(['error' => 'Connection ID is invalid.'], 422);
    $delete = $pdo->prepare('DELETE FROM supplier_apis WHERE id = ?');
    $delete->execute([$id]);
    if ($delete->rowCount() === 0) json_response(['error' => 'API access was not found.'], 404);
    json_response(['ok' => true]);
}

$name = input_string($data, 'name', 100);
$provider = input_string($data, 'provider', 100);
$baseUrl = input_string($data, 'baseUrl', 500);
if (!filter_var($baseUrl, FILTER_VALIDATE_URL) || strtolower((string)parse_url($baseUrl, PHP_URL_SCHEME)) !== 'https') {
    json_response(['error' => 'Enter a valid HTTPS API base URL.'], 422);
}
$apiKey = (string)($data['apiKey'] ?? '');
if (strlen($apiKey) > 4096) json_response(['error' => 'The API credential is too long.'], 422);
$enabled = (int)(bool)($data['isEnabled'] ?? false);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($apiKey === '') json_response(['error' => 'Enter the API key or token for this connection.'], 422);
    [$ciphertext, $iv, $tag] = encrypt_secret($apiKey);
    $insert = $pdo->prepare('INSERT INTO supplier_apis (name, provider, base_url, api_key_ciphertext, api_key_iv, api_key_tag, is_enabled) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $insert->execute([$name, $provider, $baseUrl, $ciphertext, $iv, $tag, $enabled]);
    json_response(['id' => (int)$pdo->lastInsertId()], 201);
}

if (!$id) json_response(['error' => 'Connection ID is invalid.'], 422);
if ($apiKey !== '') {
    [$ciphertext, $iv, $tag] = encrypt_secret($apiKey);
    $update = $pdo->prepare('UPDATE supplier_apis SET name = ?, provider = ?, base_url = ?, api_key_ciphertext = ?, api_key_iv = ?, api_key_tag = ?, is_enabled = ? WHERE id = ?');
    $update->execute([$name, $provider, $baseUrl, $ciphertext, $iv, $tag, $enabled, $id]);
} else {
    $update = $pdo->prepare('UPDATE supplier_apis SET name = ?, provider = ?, base_url = ?, is_enabled = ? WHERE id = ?');
    $update->execute([$name, $provider, $baseUrl, $enabled, $id]);
}
if ($update->rowCount() === 0) {
    $exists = $pdo->prepare('SELECT id FROM supplier_apis WHERE id = ?');
    $exists->execute([$id]);
    if (!$exists->fetch()) json_response(['error' => 'API access was not found.'], 404);
}
json_response(['ok' => true]);
