<?php
require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $conn->query('SELECT 1');
    echo json_encode(['status' => 'ok']);
} catch (Throwable $e) {
    error_log('Health check database query failed: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['status' => 'unavailable']);
}
