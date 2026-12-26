<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/upload_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}
require_csrf_token();

if (!isLoggedIn()) {
    $_SESSION['error'] = 'Please sign in to submit your wedding plan.';
    header('Location: ' . site_url('includes/login & registration.php'));
    exit();
}

$userId = (int) $_SESSION['user_id'];
$brideName = trim((string) ($_POST['brideName'] ?? ''));
$groomName = trim((string) ($_POST['groomName'] ?? ''));
$brideAge = filter_var($_POST['brideAge'] ?? null, FILTER_VALIDATE_INT);
$groomAge = filter_var($_POST['groomAge'] ?? null, FILTER_VALIDATE_INT);
$weddingDate = trim((string) ($_POST['weddingDate'] ?? ''));
$venuePreference = trim((string) ($_POST['venuePreference'] ?? ''));
$guestCount = filter_var($_POST['guestCount'] ?? null, FILTER_VALIDATE_INT);
$guestConsiderations = trim((string) ($_POST['guestConsiderations'] ?? ''));
$budgetRange = trim((string) ($_POST['budgetRange'] ?? ''));
$additionalNotes = trim((string) ($_POST['additionalNotes'] ?? ''));
$budgetRanges = ['10000-25000', '25000-50000', '50000-100000', '100000+'];
$date = DateTime::createFromFormat('!Y-m-d', $weddingDate);

if (
    strlen($brideName) < 1 || strlen($brideName) > 100
    || strlen($groomName) < 1 || strlen($groomName) > 100
    || $brideAge === false || $brideAge < 18 || $brideAge > 120
    || $groomAge === false || $groomAge < 18 || $groomAge > 120
    || !$date || $date->format('Y-m-d') !== $weddingDate || $date < new DateTime('today')
    || strlen($venuePreference) < 1 || strlen($venuePreference) > 255
    || $guestCount === false || $guestCount < 1 || $guestCount > 5000
    || !in_array($budgetRange, $budgetRanges, true)
    || strlen($guestConsiderations) > 5000 || strlen($additionalNotes) > 5000
) {
    $_SESSION['error'] = 'Please check the wedding details and try again.';
    header('Location: ' . site_url('pages/index.php#bridalInfoModal'));
    exit();
}

$uploadedFiles = [];
$transactionOpen = false;
try {
    $guestListFile = '';
    if (isset($_FILES['guestList']) && $_FILES['guestList']['error'] !== UPLOAD_ERR_NO_FILE) {
        $guestListName = store_validated_upload(
            $_FILES['guestList'],
            __DIR__ . '/../uploads/guest_lists',
            [
                'text/csv' => 'csv',
                'text/plain' => 'csv',
                'application/vnd.ms-excel' => 'xls',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            ],
            5 * 1024 * 1024
        );
        $guestListFile = 'uploads/guest_lists/' . $guestListName;
        $uploadedFiles[] = __DIR__ . '/../' . $guestListFile;
    }

    $invitationFiles = [];
    if (isset($_FILES['invitationFiles'])) {
        $files = $_FILES['invitationFiles'];
        if (!is_array($files['tmp_name']) || count($files['tmp_name']) > 5) {
            throw new RuntimeException('Too many invitation files were provided.');
        }
        foreach ($files['tmp_name'] as $index => $temporaryFile) {
            if ($files['error'][$index] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $file = [
                'error' => $files['error'][$index],
                'size' => $files['size'][$index],
                'tmp_name' => $temporaryFile,
            ];
            $filename = store_validated_upload(
                $file,
                __DIR__ . '/../uploads/invitations',
                [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'application/pdf' => 'pdf',
                ],
                5 * 1024 * 1024
            );
            $invitationFiles[] = 'uploads/invitations/' . $filename;
            $uploadedFiles[] = __DIR__ . '/../uploads/invitations/' . $filename;
        }
    }

    $conn->begin_transaction();
    $transactionOpen = true;
    $stmt = $conn->prepare(
        'INSERT INTO wedding_plans (
            user_id, bride_name, groom_name, bride_age, groom_age, wedding_date,
            venue_preference, guest_count, guest_list_file, guest_considerations,
            budget_range, invitation_files, additional_notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $invitationFilesJson = json_encode($invitationFiles);
    $stmt->bind_param(
        'issiississsss',
        $userId,
        $brideName,
        $groomName,
        $brideAge,
        $groomAge,
        $weddingDate,
        $venuePreference,
        $guestCount,
        $guestListFile,
        $guestConsiderations,
        $budgetRange,
        $invitationFilesJson,
        $additionalNotes
    );
    $stmt->execute();
    $stmt->close();
    $conn->commit();
    $transactionOpen = false;

    $_SESSION['success'] = 'Your wedding plan has been submitted successfully.';
    $_SESSION['close_modal'] = true;
} catch (Throwable $e) {
    if ($transactionOpen) {
        $conn->rollback();
    }
    foreach ($uploadedFiles as $uploadedFile) {
        if (is_file($uploadedFile)) {
            unlink($uploadedFile);
        }
    }
    error_log('Wedding plan submission failed: ' . $e->getMessage());
    $_SESSION['error'] = 'We could not submit your wedding plan. Please check uploaded files and try again.';
}

header('Location: ' . site_url('pages/index.php'));
exit();
