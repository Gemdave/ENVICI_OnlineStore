<?php
declare(strict_types=1);

const SESSION_IDLE_LIMIT = 43200;

function app_config(): array
{
    static $config = null;
    if ($config !== null) return $config;
    $path = getenv('ENVICI_CONFIG_PATH') ?: dirname(__DIR__) . '/config.php';
    if (!is_file($path)) {
        json_response(['error' => 'The application has not been configured yet.'], 503);
    }
    $config = require $path;
    if (!is_array($config)) json_response(['error' => 'Application configuration is invalid.'], 503);
    return $config;
}

ini_set('display_errors', '0');
ini_set('log_errors', '1');

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $config = app_config()['db'] ?? [];
    foreach (['host', 'name', 'user', 'password'] as $key) {
        if (!isset($config[$key]) || $config[$key] === '' || str_starts_with((string)$config[$key], 'YOUR_')) {
            json_response(['error' => 'The database connection is not configured yet.'], 503);
        }
    }
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $config['host'], $config['name'], $config['charset'] ?? 'utf8mb4');
    try {
        $pdo = new PDO($dsn, $config['user'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (Throwable $error) {
        error_log('ENVICI database connection failed: ' . $error->getMessage());
        json_response(['error' => 'The database could not be reached. Check the application configuration.'], 503);
    }
    return $pdo;
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    $secure = (bool)(app_config()['secure_cookies'] ?? true);
    session_name('ENVICI_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function request_json(): array
{
    $length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($length > 1024 * 1024) json_response(['error' => 'The request is too large.'], 413);
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') return [];
    $data = json_decode($raw, true);
    if (!is_array($data)) json_response(['error' => 'The request body is invalid.'], 400);
    return $data;
}

function require_method(string ...$methods): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        json_response(['error' => 'Method not allowed.'], 405);
    }
}

function require_same_origin(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $secure = (bool)(app_config()['secure_cookies'] ?? true);
    $scheme = $secure || (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
    $originParts = parse_url($origin);
    $requestParts = parse_url($scheme . '://' . ($_SERVER['HTTP_HOST'] ?? ''));
    if (!$originParts || !$requestParts) json_response(['error' => 'Request origin could not be verified.'], 403);
    $originScheme = strtolower((string)($originParts['scheme'] ?? ''));
    $originHost = strtolower((string)($originParts['host'] ?? ''));
    $requestHost = strtolower((string)($requestParts['host'] ?? ''));
    $originPort = (int)($originParts['port'] ?? ($originScheme === 'https' ? 443 : 80));
    $requestPort = (int)($requestParts['port'] ?? ($scheme === 'https' ? 443 : 80));
    if ($originScheme !== $scheme || $originHost === '' || !hash_equals($requestHost, $originHost) || $originPort !== $requestPort) {
        json_response(['error' => 'Request origin could not be verified.'], 403);
    }
}

function require_csrf(): void
{
    $received = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    if ($received === '' || $expected === '' || !hash_equals($expected, $received)) {
        json_response(['error' => 'Your session token expired. Refresh the page and try again.'], 403);
    }
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['authenticated_at'])) return null;
    if (time() - (int)$_SESSION['authenticated_at'] > SESSION_IDLE_LIMIT) {
        unset($_SESSION['user_id'], $_SESSION['authenticated_at']);
        return null;
    }
    $query = db()->prepare('SELECT id, email, full_name, role FROM users WHERE id = ? LIMIT 1');
    $query->execute([(int)$_SESSION['user_id']]);
    $user = $query->fetch();
    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['authenticated_at']);
        return null;
    }
    return $user;
}

function require_user(): array
{
    $user = current_user();
    if (!$user) json_response(['error' => 'Sign in is required.'], 401);
    return $user;
}

function require_admin(): array
{
    $user = require_user();
    if ($user['role'] !== 'admin') json_response(['error' => 'Administrator access is required.'], 403);
    return $user;
}

function establish_user_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['authenticated_at'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function response_user(array $user): array
{
    return [
        'id' => (int)$user['id'],
        'email' => $user['email'],
        'full_name' => $user['full_name'],
        'role' => $user['role'],
    ];
}

function input_string(array $data, string $key, int $maxLength, bool $required = true): string
{
    $value = trim((string)($data[$key] ?? ''));
    if ($required && $value === '') json_response(['error' => 'Complete all required fields.'], 422);
    $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    if ($length > $maxLength) json_response(['error' => 'One of the fields is too long.'], 422);
    return $value;
}

function app_encryption_key(): string
{
    $encoded = (string)(app_config()['encryption_key'] ?? '');
    $key = base64_decode($encoded, true);
    if ($key === false || strlen($key) !== 32) {
        json_response(['error' => 'The application encryption key is not configured.'], 503);
    }
    if (!function_exists('openssl_encrypt')) json_response(['error' => 'OpenSSL support is required on the hosting account.'], 503);
    return $key;
}

function encrypt_secret(string $plaintext): array
{
    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', app_encryption_key(), OPENSSL_RAW_DATA, $iv, $tag, 'ENVICI supplier API credential', 16);
    if ($ciphertext === false || strlen($tag) !== 16) json_response(['error' => 'The API credential could not be encrypted.'], 500);
    return [$ciphertext, $iv, $tag];
}
