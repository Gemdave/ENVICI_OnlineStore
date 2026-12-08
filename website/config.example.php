<?php
// Copy this file to config.php and fill in values from Binary Dynamics.
// Keep config.php private and never commit it to source control.
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'YOUR_MYSQL_DATABASE',
        'user' => 'YOUR_MYSQL_USERNAME',
        'password' => 'YOUR_MYSQL_PASSWORD',
        'charset' => 'utf8mb4',
    ],
    // Generate with: php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
    // Keep this key outside the database and back it up securely.
    'encryption_key' => 'REPLACE_WITH_BASE64_ENCODED_32_BYTE_KEY',
    // Keep true on the production HTTPS site. Set false only for local HTTP development.
    'secure_cookies' => true,
];
