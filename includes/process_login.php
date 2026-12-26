<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

require_csrf_token();

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$errors = ['Email or password is incorrect.'];

if (filter_var($email, FILTER_VALIDATE_EMAIL) && $password !== '') {
    $rateLimited = auth_is_rate_limited('user', $email);
    if (!$rateLimited) {
        $stmt = $conn->prepare("SELECT id, username, email, full_name, password FROM users WHERE email = ? AND role = 'user' LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            auth_clear_rate_limit('user', $email);
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['logged_in'] = true;

            header('Location: ' . site_url('pages/account.php'));
            exit();
        }
        auth_record_failed_attempt('user', $email);
    }
}

$_SESSION['login_errors'] = $errors;
$_SESSION['login_email'] = $email;
header('Location: ' . site_url('includes/login & registration.php'));
exit();
