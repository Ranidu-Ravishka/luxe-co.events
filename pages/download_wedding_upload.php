<?php
require_once __DIR__ . '/../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Method not allowed.');
}
if (!isLoggedIn() && !isAdmin()) {
    http_response_code(401);
    exit('Authentication required.');
}

$planId = filter_input(INPUT_GET, 'plan_id', FILTER_VALIDATE_INT);
$fileType = (string) ($_GET['file_type'] ?? '');
if (!$planId || $planId < 1 || !in_array($fileType, ['guest_list', 'invitation'], true)) {
    http_response_code(400);
    exit('Invalid file reference.');
}

if (isAdmin()) {
    $stmt = $conn->prepare('SELECT guest_list_file, invitation_files FROM wedding_plans WHERE id = ?');
    $stmt->bind_param('i', $planId);
} else {
    $stmt = $conn->prepare(
        'SELECT guest_list_file, invitation_files FROM wedding_plans WHERE id = ? AND user_id = ?'
    );
    $stmt->bind_param('ii', $planId, $_SESSION['user_id']);
}
$stmt->execute();
$plan = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$plan) {
    http_response_code(404);
    exit('File not found.');
}

if ($fileType === 'guest_list') {
    $relativePath = (string) ($plan['guest_list_file'] ?? '');
    $expectedFolder = 'guest_lists';
} else {
    $index = filter_input(INPUT_GET, 'index', FILTER_VALIDATE_INT);
    $invitationFiles = json_decode((string) ($plan['invitation_files'] ?? ''), true);
    if (!is_array($invitationFiles) || $index === false || $index === null || !isset($invitationFiles[$index])) {
        http_response_code(404);
        exit('File not found.');
    }
    $relativePath = (string) $invitationFiles[$index];
    $expectedFolder = 'invitations';
}

$prefix = 'uploads/' . $expectedFolder . '/';
if (
    !str_starts_with($relativePath, $prefix)
    || !preg_match('#\Auploads/(?:guest_lists|invitations)/[A-Za-z0-9._-]+\z#', $relativePath)
) {
    http_response_code(404);
    exit('File not found.');
}

$uploadDirectory = realpath(__DIR__ . '/../uploads/' . $expectedFolder);
$filePath = realpath(__DIR__ . '/../' . $relativePath);
if (
    $uploadDirectory === false
    || $filePath === false
    || !str_starts_with($filePath, $uploadDirectory . DIRECTORY_SEPARATOR)
    || !is_file($filePath)
) {
    http_response_code(404);
    exit('File not found.');
}

$extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($filePath);
$allowedTypes = $fileType === 'guest_list'
    ? ['text/csv', 'text/plain', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip']
    : ['image/jpeg', 'image/png', 'application/pdf'];
if (!in_array($mimeType, $allowedTypes, true)) {
    http_response_code(415);
    exit('File type is not supported.');
}

header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="wedding-plan-' . $planId . '-' . $fileType . '.' . $extension . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($filePath);
