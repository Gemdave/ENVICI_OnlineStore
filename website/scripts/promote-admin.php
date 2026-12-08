<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$configPath = dirname(__DIR__) . '/config.php';
if (!is_file($configPath)) {
    fwrite(STDERR, "Create config.php before running this command.\n");
    exit(1);
}
$config = require $configPath;
$db = $config['db'] ?? [];
$email = strtolower(trim((string)($argv[1] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php scripts/promote-admin.php email@example.com\n");
    exit(1);
}
try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['name'], $db['charset'] ?? 'utf8mb4');
    $pdo = new PDO($dsn, $db['user'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $statement = $pdo->prepare("UPDATE users SET role = 'admin' WHERE email = ?");
    $statement->execute([$email]);
    if ($statement->rowCount() !== 1) {
        fwrite(STDERR, "No account was changed. Sign up with that email first, then run this command.\n");
        exit(1);
    }
    fwrite(STDOUT, "Administrator access granted to {$email}. Sign out and sign in again.\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Could not update the account: {$error->getMessage()}\n");
    exit(1);
}
