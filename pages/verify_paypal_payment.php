<?php
require_once __DIR__ . '/../includes/paypal_config.php';

header('Content-Type: application/json; charset=utf-8');

function paypal_verification_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body);
    exit();
}

function remember_verified_paypal_payment(string $transactionId): void
{
    $_SESSION['verified_payment_receipt'] = [
        'transaction_id' => $transactionId,
        'verified_at' => time(),
    ];
}

function paypal_access_token(): string
{
    $request = curl_init(PAYPAL_API_BASE . '/v1/oauth2/token');
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_USERPWD => PAYPAL_CLIENT_ID . ':' . PAYPAL_CLIENT_SECRET,
        CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_HTTP_CODE);
    $error = curl_error($request);
    curl_close($request);
    $data = is_string($response) ? json_decode($response, true) : null;

    if ($error !== '' || $status !== 200 || !is_array($data) || empty($data['access_token'])) {
        throw new RuntimeException('PayPal authentication failed.');
    }

    return $data['access_token'];
}

function paypal_api_get(string $url, string $accessToken): array
{
    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Authorization: Bearer ' . $accessToken,
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_HTTP_CODE);
    $error = curl_error($request);
    curl_close($request);
    $data = is_string($response) ? json_decode($response, true) : null;

    if ($error !== '' || $status !== 200 || !is_array($data)) {
        throw new RuntimeException('PayPal order lookup failed.');
    }

    return $data;
}

function paypal_capture_order(string $orderId, string $accessToken): array
{
    $request = curl_init(PAYPAL_API_BASE . '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture');
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken,
        ],
        CURLOPT_POSTFIELDS => '{}',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_HTTP_CODE);
    $error = curl_error($request);
    curl_close($request);
    $data = is_string($response) ? json_decode($response, true) : null;

    if ($error !== '' || !in_array($status, [200, 201], true) || !is_array($data)) {
        throw new RuntimeException('PayPal capture failed.');
    }

    return $data;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    paypal_verification_response(405, ['success' => false, 'message' => 'Method not allowed.']);
}
if (!isLoggedIn()) {
    paypal_verification_response(401, ['success' => false, 'message' => 'Please sign in to continue.']);
}
require_csrf_token();

if (!paypal_is_configured()) {
    paypal_verification_response(503, ['success' => false, 'message' => 'PayPal is not configured.']);
}

$orderId = trim((string) ($_POST['order_id'] ?? ''));
if ($orderId === '' || strlen($orderId) > 255) {
    paypal_verification_response(422, ['success' => false, 'message' => 'Invalid payment order.']);
}

$transactionOpen = false;
try {
    $conn->begin_transaction();
    $transactionOpen = true;
    $processingStmt = $conn->prepare(
        'SELECT user_id, booking_ids, status, transaction_id FROM paypal_processing WHERE order_id = ? FOR UPDATE'
    );
    $processingStmt->bind_param('s', $orderId);
    $processingStmt->execute();
    $processing = $processingStmt->get_result()->fetch_assoc();
    $processingStmt->close();

    if (!$processing || (int) $processing['user_id'] !== (int) $_SESSION['user_id']) {
        throw new RuntimeException('Payment order is not associated with this account.');
    }
    if ($processing['status'] === 'completed') {
        $conn->commit();
        $transactionOpen = false;
        remember_verified_paypal_payment((string) $processing['transaction_id']);
        paypal_verification_response(200, [
            'success' => true,
            'transaction_id' => $processing['transaction_id'],
        ]);
    }

    $bookingIds = json_decode((string) $processing['booking_ids'], true);
    if (!is_array($bookingIds) || $bookingIds === [] || count($bookingIds) > 20) {
        throw new RuntimeException('Payment order has invalid booking data.');
    }
    $bookingIds = array_values(array_unique(array_map('intval', $bookingIds)));
    if (in_array(0, $bookingIds, true)) {
        throw new RuntimeException('Payment order has invalid booking data.');
    }
    $attemptStmt = $conn->prepare(
        "UPDATE paypal_processing SET attempts = attempts + 1, last_attempt = NOW() WHERE order_id = ?"
    );
    $attemptStmt->bind_param('s', $orderId);
    $attemptStmt->execute();
    $attemptStmt->close();
    $conn->commit();
    $transactionOpen = false;

    $expectedCents = 0;
    $bookingStmt = $conn->prepare(
        "SELECT total_amount FROM bookings WHERE id = ? AND user_id = ? AND status = 'pending'"
    );
    foreach ($bookingIds as $bookingId) {
        $bookingStmt->bind_param('ii', $bookingId, $_SESSION['user_id']);
        $bookingStmt->execute();
        $booking = $bookingStmt->get_result()->fetch_assoc();
        if (!$booking) {
            throw new RuntimeException('Booking is not eligible for payment.');
        }
        $expectedCents += (int) round((float) $booking['total_amount'] * 100);
    }
    $bookingStmt->close();
    $expectedAmount = number_format($expectedCents / 100, 2, '.', '');

    $accessToken = paypal_access_token();
    $order = paypal_api_get(
        PAYPAL_API_BASE . '/v2/checkout/orders/' . rawurlencode($orderId),
        $accessToken
    );
    $orderUnit = $order['purchase_units'][0] ?? null;
    $expectedCustomId = implode(',', $bookingIds);
    if (
        !is_array($orderUnit)
        || ($orderUnit['custom_id'] ?? '') !== $expectedCustomId
        || ($orderUnit['amount']['currency_code'] ?? '') !== PAYPAL_CURRENCY
        || ($orderUnit['amount']['value'] ?? '') !== $expectedAmount
    ) {
        throw new RuntimeException('PayPal order details do not match the pending bookings.');
    }

    $capture = ($order['status'] ?? '') === 'COMPLETED'
        ? $order
        : paypal_capture_order($orderId, $accessToken);
    $captureUnit = $capture['purchase_units'][0] ?? null;
    $captureRecord = $captureUnit['payments']['captures'][0] ?? null;
    if (
        ($capture['status'] ?? '') !== 'COMPLETED'
        || !is_array($captureRecord)
        || ($captureRecord['status'] ?? '') !== 'COMPLETED'
        || ($captureRecord['amount']['currency_code'] ?? '') !== PAYPAL_CURRENCY
        || ($captureRecord['amount']['value'] ?? '') !== $expectedAmount
        || empty($captureRecord['id'])
    ) {
        throw new RuntimeException('PayPal capture details could not be verified.');
    }

    $transactionId = (string) $captureRecord['id'];
    $conn->begin_transaction();
    $transactionOpen = true;
    $lockStmt = $conn->prepare(
        'SELECT status, transaction_id FROM paypal_processing WHERE order_id = ? AND user_id = ? FOR UPDATE'
    );
    $lockStmt->bind_param('si', $orderId, $_SESSION['user_id']);
    $lockStmt->execute();
    $lockedProcessing = $lockStmt->get_result()->fetch_assoc();
    $lockStmt->close();
    if (!$lockedProcessing) {
        throw new RuntimeException('Payment order is no longer available.');
    }
    if ($lockedProcessing['status'] === 'completed') {
        $conn->commit();
        $transactionOpen = false;
        remember_verified_paypal_payment((string) $lockedProcessing['transaction_id']);
        paypal_verification_response(200, [
            'success' => true,
            'transaction_id' => $lockedProcessing['transaction_id'],
        ]);
    }

    $bookingLock = $conn->prepare(
        'SELECT total_amount, status FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE'
    );
    $existingPayment = $conn->prepare(
        'SELECT id FROM payments WHERE booking_id = ? AND paypal_order_id = ? LIMIT 1'
    );
    $confirmBooking = $conn->prepare(
        "UPDATE bookings SET status = 'confirmed' WHERE id = ? AND user_id = ? AND status = 'pending'"
    );
    $insertPayment = $conn->prepare(
        "INSERT INTO payments (booking_id, amount, payment_method, transaction_id, status, payment_date, paypal_order_id)
         VALUES (?, ?, 'paypal', ?, 'completed', NOW(), ?)"
    );

    foreach ($bookingIds as $bookingId) {
        $bookingLock->bind_param('ii', $bookingId, $_SESSION['user_id']);
        $bookingLock->execute();
        $booking = $bookingLock->get_result()->fetch_assoc();
        if (!$booking || (int) round((float) $booking['total_amount'] * 100) <= 0) {
            throw new RuntimeException('Booking is not available to confirm.');
        }

        $existingPayment->bind_param('is', $bookingId, $orderId);
        $existingPayment->execute();
        if ($existingPayment->get_result()->num_rows > 0) {
            continue;
        }
        if ($booking['status'] !== 'pending') {
            throw new RuntimeException('Booking is not available to confirm.');
        }

        $confirmBooking->bind_param('ii', $bookingId, $_SESSION['user_id']);
        $confirmBooking->execute();
        if ($confirmBooking->affected_rows !== 1) {
            throw new RuntimeException('Booking could not be confirmed.');
        }
        $amount = number_format((float) $booking['total_amount'], 2, '.', '');
        $insertPayment->bind_param('isss', $bookingId, $amount, $transactionId, $orderId);
        $insertPayment->execute();
    }

    $completeStmt = $conn->prepare(
        "UPDATE paypal_processing SET status = 'completed', completed_at = NOW(), transaction_id = ?, error_message = NULL
         WHERE order_id = ? AND user_id = ?"
    );
    $completeStmt->bind_param('ssi', $transactionId, $orderId, $_SESSION['user_id']);
    $completeStmt->execute();
    $completeStmt->close();
    $conn->commit();
    $transactionOpen = false;

    remember_verified_paypal_payment($transactionId);
    paypal_verification_response(200, [
        'success' => true,
        'transaction_id' => $transactionId,
    ]);
} catch (Throwable $e) {
    if ($transactionOpen) {
        $conn->rollback();
    }

    error_log('PayPal verification failed: ' . $e->getMessage());
    if ($orderId !== '') {
        try {
            $failedStmt = $conn->prepare(
                "UPDATE paypal_processing SET status = 'failed', error_message = 'Verification failed' WHERE order_id = ? AND user_id = ? AND status <> 'completed'"
            );
            $failedStmt->bind_param('si', $orderId, $_SESSION['user_id']);
            $failedStmt->execute();
            $failedStmt->close();
        } catch (Throwable $updateError) {
            error_log('Could not update PayPal processing status.');
        }
    }

    paypal_verification_response(502, [
        'success' => false,
        'message' => 'We could not verify this payment. No booking confirmation was recorded; contact support with your PayPal transaction reference.',
    ]);
}
