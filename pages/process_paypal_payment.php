<?php
require_once __DIR__ . '/../includes/paypal_config.php';

header('Content-Type: application/json; charset=utf-8');

function paypal_order_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    paypal_order_response(405, ['success' => false, 'message' => 'Method not allowed.']);
}
if (!isLoggedIn()) {
    paypal_order_response(401, ['success' => false, 'message' => 'Please sign in to continue.']);
}
require_csrf_token();

if (!paypal_is_configured()) {
    paypal_order_response(503, ['success' => false, 'message' => 'PayPal is not configured.']);
}

$payload = json_decode(file_get_contents('php://input'), true);
$bookingIds = is_array($payload) ? ($payload['booking_ids'] ?? null) : null;
if (!is_array($bookingIds) || $bookingIds === [] || count($bookingIds) > 20) {
    paypal_order_response(422, ['success' => false, 'message' => 'Select valid pending bookings.']);
}

$validatedBookingIds = [];
foreach ($bookingIds as $bookingId) {
    if (
        (!is_int($bookingId) && (!is_string($bookingId) || !ctype_digit($bookingId)))
        || (int) $bookingId < 1
    ) {
        paypal_order_response(422, ['success' => false, 'message' => 'Select valid pending bookings.']);
    }
    $validatedBookingIds[] = (int) $bookingId;
}
$bookingIds = array_values(array_unique($validatedBookingIds));
if ($bookingIds === []) {
    paypal_order_response(422, ['success' => false, 'message' => 'Select valid pending bookings.']);
}

$tokenRequest = curl_init(PAYPAL_API_BASE . '/v1/oauth2/token');
curl_setopt_array($tokenRequest, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_USERPWD => PAYPAL_CLIENT_ID . ':' . PAYPAL_CLIENT_SECRET,
    CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
    CURLOPT_HTTPHEADER => ['Accept: application/json'],
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 30,
]);
$tokenBody = curl_exec($tokenRequest);
$tokenStatus = curl_getinfo($tokenRequest, CURLINFO_HTTP_CODE);
$tokenError = curl_error($tokenRequest);
curl_close($tokenRequest);
$tokenData = is_string($tokenBody) ? json_decode($tokenBody, true) : null;
if ($tokenError !== '' || $tokenStatus !== 200 || !is_array($tokenData)
    || empty($tokenData['access_token'])) {
    paypal_order_response(502, ['success' => false, 'message' => 'Payment service is temporarily unavailable.']);
}
$accessToken = $tokenData['access_token'];

$transactionOpen = false;
try {
    $conn->begin_transaction();
    $transactionOpen = true;
    $bookingStmt = $conn->prepare(
        "SELECT total_amount FROM bookings WHERE id = ? AND user_id = ? AND status = 'pending' FOR UPDATE"
    );
    $amountCents = 0;
    foreach ($bookingIds as $bookingId) {
        $bookingStmt->bind_param('ii', $bookingId, $_SESSION['user_id']);
        $bookingStmt->execute();
        $booking = $bookingStmt->get_result()->fetch_assoc();
        if (!$booking) {
            throw new RuntimeException('A booking is unavailable for payment.');
        }
        $amountCents += (int) round((float) $booking['total_amount'] * 100);
    }
    $bookingStmt->close();

    if ($amountCents <= 0) {
        paypal_order_response(422, ['success' => false, 'message' => 'The booking total is invalid.']);
    }

    $inFlightStmt = $conn->prepare(
        "SELECT order_id, booking_ids FROM paypal_processing
         WHERE user_id = ? AND status <> 'completed' FOR UPDATE"
    );
    $inFlightStmt->bind_param('i', $_SESSION['user_id']);
    $inFlightStmt->execute();
    $inFlightOrders = $inFlightStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $inFlightStmt->close();
    foreach ($inFlightOrders as $inFlightOrder) {
        $existingIds = json_decode((string) $inFlightOrder['booking_ids'], true);
        if (!is_array($existingIds)) {
            continue;
        }
        $existingIds = array_values(array_unique(array_map('intval', $existingIds)));
        $overlap = array_intersect($bookingIds, $existingIds);
        if ($overlap === []) {
            continue;
        }

        $requestedSorted = $bookingIds;
        $existingSorted = $existingIds;
        sort($requestedSorted);
        sort($existingSorted);
        if ($requestedSorted === $existingSorted) {
            $conn->commit();
            $transactionOpen = false;
            paypal_order_response(200, [
                'success' => true,
                'order_id' => $inFlightOrder['order_id'],
            ]);
        }
        throw new DomainException('Some selected bookings already have a payment in progress.');
    }

    $orderPayload = [
        'intent' => 'CAPTURE',
        'purchase_units' => [[
            'custom_id' => implode(',', $bookingIds),
            'amount' => [
                'currency_code' => PAYPAL_CURRENCY,
                'value' => number_format($amountCents / 100, 2, '.', ''),
            ],
            'description' => 'Wedding planning booking payment',
        ]],
    ];
    $orderRequest = curl_init(PAYPAL_API_BASE . '/v2/checkout/orders');
    curl_setopt_array($orderRequest, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken,
        ],
        CURLOPT_POSTFIELDS => json_encode($orderPayload),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);
    $orderBody = curl_exec($orderRequest);
    $orderStatus = curl_getinfo($orderRequest, CURLINFO_HTTP_CODE);
    $orderError = curl_error($orderRequest);
    curl_close($orderRequest);
    $orderData = is_string($orderBody) ? json_decode($orderBody, true) : null;
    if ($orderError !== '' || $orderStatus !== 201 || !is_array($orderData)
        || empty($orderData['id'])) {
        throw new RuntimeException('PayPal could not create the payment order.');
    }

    $bookingIdsJson = json_encode($bookingIds);
    $orderId = $orderData['id'];
    $insert = $conn->prepare(
        "INSERT INTO paypal_processing (order_id, user_id, booking_ids, status, attempts) VALUES (?, ?, ?, 'processing', 0)"
    );
    $insert->bind_param('sis', $orderId, $_SESSION['user_id'], $bookingIdsJson);
    $insert->execute();
    $insert->close();
    $conn->commit();
    $transactionOpen = false;

    paypal_order_response(200, ['success' => true, 'order_id' => $orderId]);
} catch (DomainException $e) {
    if ($transactionOpen) {
        $conn->rollback();
    }
    paypal_order_response(409, ['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    if ($transactionOpen) {
        $conn->rollback();
    }
    error_log('PayPal order creation failed: ' . $e->getMessage());
    paypal_order_response(502, ['success' => false, 'message' => 'Unable to start payment. Please try again.']);
}
