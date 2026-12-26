<?php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

$respond = static function (int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    $respond(405, ['success' => false, 'message' => 'Method not allowed.']);
}

$serviceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!is_int($serviceId) || $serviceId < 1) {
    $respond(400, ['success' => false, 'message' => 'A valid service ID is required.']);
}

try {
    $statement = $conn->prepare(
        'SELECT name, description, price, image
         FROM services
         WHERE id = ? AND status = \'active\'
         LIMIT 1'
    );
    $statement->bind_param('i', $serviceId);
    $statement->execute();
    $service = $statement->get_result()->fetch_assoc();
    $statement->close();
} catch (Throwable $exception) {
    error_log('Service detail request failed: ' . $exception->getMessage());
    $respond(500, ['success' => false, 'message' => 'Service details are temporarily unavailable.']);
}

if (!$service) {
    $respond(404, ['success' => false, 'message' => 'Service not found.']);
}

$image = '';
$storedImage = ltrim(str_replace('\\', '/', (string) ($service['image'] ?? '')), '/');
if (
    preg_match('#\Auploads/services/[A-Za-z0-9._-]+\z#', $storedImage)
    && is_file(__DIR__ . '/../' . $storedImage)
) {
    $image = '../' . $storedImage;
}

$respond(200, [
    'success' => true,
    'service' => [
        'name' => (string) $service['name'],
        'description' => (string) ($service['description'] ?? ''),
        'price' => (float) $service['price'],
        'image' => $image,
    ],
]);
