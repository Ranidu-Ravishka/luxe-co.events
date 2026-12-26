<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

require_csrf_token();

$fullName = trim((string) ($_POST['full_name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');
$fullNameLength = preg_match_all('/./us', $fullName);
$errors = [];

if ($fullNameLength === false || $fullNameLength < 2 || $fullNameLength > 100) {
    $errors[] = 'Please enter a name between 2 and 100 characters.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $errors[] = 'Please enter a valid email address.';
}
if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters long.';
}
if ($password !== $confirmPassword) {
    $errors[] = 'Passwords do not match.';
}
if (!isset($_POST['agree_terms'])) {
    $errors[] = 'You must agree to the Terms & Conditions.';
}

if ($errors === []) {
    try {
        $check = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'An account with that email already exists.';
        }
        $check->close();

        if ($errors === []) {
            $baseUsername = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $fullName));
            $baseUsername = substr($baseUsername, 0, 40);
            if ($baseUsername === '') {
                $baseUsername = 'couple';
            }
            $username = $baseUsername . random_int(10000, 99999);
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare(
                "INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, 'user')"
            );
            $insert->bind_param('ssss', $username, $email, $passwordHash, $fullName);
            $insert->execute();
            $insert->close();

            $_SESSION['registration_success'] = 'Registration successful. You can now sign in.';
            header('Location: ' . site_url('includes/login & registration.php'));
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        error_log('Registration database operation failed: ' . $e->getMessage());
        $errors[] = 'We could not complete registration. Please try again.';
    }
}

$_SESSION['registration_errors'] = $errors;
$_SESSION['registration_data'] = [
    'full_name' => $fullName,
    'email' => $email,
];
header('Location: ' . site_url('includes/login & registration.php'));
exit();
