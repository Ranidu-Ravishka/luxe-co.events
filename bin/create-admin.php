<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../includes/config.php';

$username = trim((string) getenv('ADMIN_BOOTSTRAP_USERNAME'));
$email = strtolower(trim((string) getenv('ADMIN_BOOTSTRAP_EMAIL')));
$fullName = trim((string) getenv('ADMIN_BOOTSTRAP_NAME'));
$password = (string) getenv('ADMIN_BOOTSTRAP_PASSWORD');

if (
    $username === ''
    || !preg_match('/\A[a-zA-Z0-9_.-]{3,50}\z/', $username)
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 100
    || strlen($fullName) < 2
    || strlen($fullName) > 100
    || strlen($password) < 12
) {
    fwrite(STDERR, "Set valid ADMIN_BOOTSTRAP_USERNAME, ADMIN_BOOTSTRAP_EMAIL, ADMIN_BOOTSTRAP_NAME, and ADMIN_BOOTSTRAP_PASSWORD environment variables. Passwords must be at least 12 characters.\n");
    exit(1);
}

$check = $conn->prepare('SELECT id FROM admin_users WHERE username = ? OR email = ? LIMIT 1');
$check->bind_param('ss', $username, $email);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    fwrite(STDERR, "An administrator with that username or email already exists; no account was changed.\n");
    exit(1);
}
$check->close();

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$insert = $conn->prepare(
    'INSERT INTO admin_users (username, email, password, full_name, is_active) VALUES (?, ?, ?, ?, 1)'
);
$insert->bind_param('ssss', $username, $email, $passwordHash, $fullName);
$insert->execute();
$insert->close();

fwrite(STDOUT, "Administrator account created.\n");
