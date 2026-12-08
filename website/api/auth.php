<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require_method('POST');
start_app_session();
require_same_origin();
require_csrf();
$data = request_json();
$action = (string)($data['action'] ?? '');
$pdo = db();

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'],
        ]);
    }
    session_destroy();
    json_response(['ok' => true]);
}

$email = strtolower(input_string($data, 'email', 254));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_response(['error' => 'Enter a valid email address.'], 422);
$password = (string)($data['password'] ?? '');
if ($password === '' || strlen($password) > 1024) json_response(['error' => 'Enter a valid password.'], 422);

if ($action === 'signup') {
    if (strlen($password) < 12) json_response(['error' => 'Use a password with at least 12 characters.'], 422);
    $fullName = input_string($data, 'fullName', 140);
    $signupIpHash = hash_hmac('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), app_encryption_key());
    $signupLimit = $pdo->prepare('SELECT COUNT(*) FROM auth_attempts WHERE ip_hash = ? AND attempted_at > (NOW() - INTERVAL 1 HOUR)');
    $signupLimit->execute([$signupIpHash]);
    if ((int)$signupLimit->fetchColumn() >= 10) json_response(['error' => 'Too many accounts were created from this connection. Try again later.'], 429);
    $signupEmailHash = hash_hmac('sha256', $email, app_encryption_key());
    $pdo->prepare('INSERT INTO auth_attempts (email_hash, ip_hash) VALUES (?, ?)')->execute([$signupEmailHash, $signupIpHash]);
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $insert = $pdo->prepare("INSERT INTO users (email, full_name, password_hash, role) VALUES (?, ?, ?, 'customer')");
        $insert->execute([$email, $fullName, $passwordHash]);
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') json_response(['error' => 'An account with that email already exists.'], 409);
        error_log('ENVICI signup failed: ' . $error->getMessage());
        json_response(['error' => 'The account could not be created.'], 500);
    }
    $user = ['id' => (int)$pdo->lastInsertId(), 'email' => $email, 'full_name' => $fullName, 'role' => 'customer'];
    establish_user_session($user);
    json_response(['user' => response_user($user), 'csrfToken' => $_SESSION['csrf_token']]);
}

if ($action !== 'login') json_response(['error' => 'Unsupported account action.'], 400);

$config = app_config();
$emailHash = hash_hmac('sha256', $email, app_encryption_key());
$ipHash = hash_hmac('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), app_encryption_key());
$pdo->exec('DELETE FROM auth_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
$limit = $pdo->prepare('SELECT COUNT(*) FROM auth_attempts WHERE email_hash = ? AND ip_hash = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)');
$limit->execute([$emailHash, $ipHash]);
if ((int)$limit->fetchColumn() >= 8) json_response(['error' => 'Too many sign-in attempts. Wait 15 minutes and try again.'], 429);

$lookup = $pdo->prepare('SELECT id, email, full_name, password_hash, role FROM users WHERE email = ? LIMIT 1');
$lookup->execute([$email]);
$user = $lookup->fetch();
if (!$user || !password_verify($password, $user['password_hash'])) {
    $attempt = $pdo->prepare('INSERT INTO auth_attempts (email_hash, ip_hash) VALUES (?, ?)');
    $attempt->execute([$emailHash, $ipHash]);
    json_response(['error' => 'Email or password was not recognised.'], 401);
}
$pdo->prepare('DELETE FROM auth_attempts WHERE email_hash = ? AND ip_hash = ?')->execute([$emailHash, $ipHash]);
if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
}
establish_user_session($user);
json_response(['user' => response_user($user), 'csrfToken' => $_SESSION['csrf_token']]);
