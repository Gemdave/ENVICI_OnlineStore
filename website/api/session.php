<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
start_app_session();
$user = current_user();
json_response([
    'user' => $user ? response_user($user) : null,
    'csrfToken' => $_SESSION['csrf_token'],
]);
