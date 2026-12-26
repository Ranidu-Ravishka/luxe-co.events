<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/upload_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}
if (!isLoggedIn() || empty($_SESSION['logged_in'])) {
    header('Location: ' . site_url('includes/login & registration.php'));
    exit();
}
require_csrf_token();

$userId = (int) $_SESSION['user_id'];
$fullName = trim((string) ($_POST['full_name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$phone = trim((string) ($_POST['phone'] ?? ''));

if (strlen($fullName) < 2 || strlen($fullName) > 100
    || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100
    || strlen($phone) > 20 || ($phone !== '' && !preg_match('/\A[0-9+().\-\s]+\z/', $phone))) {
    $_SESSION['error'] = 'Please check your name, email, and phone number.';
    header('Location: ' . site_url('pages/account.php#profile'));
    exit();
}

$profileImage = null;
$uploadedPath = null;
if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
    $uploadDirectory = __DIR__ . '/../uploads/profile_images';
    try {
        $profileImage = store_validated_upload(
            $_FILES['profile_image'],
            $uploadDirectory,
            ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
            5 * 1024 * 1024
        );
        $uploadedPath = $uploadDirectory . '/' . $profileImage;
    } catch (RuntimeException $e) {
        $_SESSION['error'] = 'Profile images must be JPEG, PNG, or WebP under 5 MB.';
        header('Location: ' . site_url('pages/account.php#profile'));
        exit();
    }
}

try {
    $emailCheck = $conn->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
    $emailCheck->bind_param('si', $email, $userId);
    $emailCheck->execute();
    $emailExists = $emailCheck->get_result()->num_rows > 0;
    $emailCheck->close();
    if ($emailExists) {
        throw new DomainException('An account with that email already exists.');
    }

    if ($profileImage !== null) {
        $update = $conn->prepare(
            'UPDATE users SET full_name = ?, email = ?, phone = ?, profile_image = ? WHERE id = ?'
        );
        $update->bind_param('ssssi', $fullName, $email, $phone, $profileImage, $userId);
    } else {
        $update = $conn->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?');
        $update->bind_param('sssi', $fullName, $email, $phone, $userId);
    }
    $update->execute();
    $update->close();

    $_SESSION['full_name'] = $fullName;
    $_SESSION['email'] = $email;
    $_SESSION['success'] = 'Your profile has been updated.';
} catch (DomainException $e) {
    if ($uploadedPath !== null && is_file($uploadedPath)) {
        unlink($uploadedPath);
    }
    $_SESSION['error'] = $e->getMessage();
} catch (Throwable $e) {
    if ($uploadedPath !== null && is_file($uploadedPath)) {
        unlink($uploadedPath);
    }
    error_log('Profile update failed: ' . $e->getMessage());
    $_SESSION['error'] = 'We could not update your profile. Please try again.';
}

header('Location: ' . site_url('pages/account.php#profile'));
exit();
