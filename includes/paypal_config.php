<?php

require_once __DIR__ . '/config.php';

$paypalMode = app_env('PAYPAL_MODE', 'sandbox');
if (!in_array($paypalMode, ['sandbox', 'live'], true)) {
    error_log('PayPal configuration error: PAYPAL_MODE must be sandbox or live.');
    http_response_code(503);
    exit('Payment service temporarily unavailable.');
}

$paypalCurrency = strtoupper(app_env('PAYPAL_CURRENCY', 'USD'));
if (!preg_match('/\A[A-Z]{3}\z/', $paypalCurrency)) {
    error_log('PayPal configuration error: PAYPAL_CURRENCY is invalid.');
    http_response_code(503);
    exit('Payment service temporarily unavailable.');
}

define('PAYPAL_CLIENT_ID', app_env('PAYPAL_CLIENT_ID', ''));
define('PAYPAL_CLIENT_SECRET', app_env('PAYPAL_CLIENT_SECRET', ''));
define('PAYPAL_MODE', $paypalMode);
define('PAYPAL_CURRENCY', $paypalCurrency);
define('PAYPAL_SUCCESS_URL', site_url('pages/payment_success.php'));
define('PAYPAL_CANCEL_URL', site_url('pages/payment_cancel.php'));
define(
    'PAYPAL_API_BASE',
    PAYPAL_MODE === 'sandbox'
        ? 'https://api-m.sandbox.paypal.com'
        : 'https://api-m.paypal.com'
);

function paypal_is_configured(): bool
{
    return PAYPAL_CLIENT_ID !== '' && PAYPAL_CLIENT_SECRET !== '';
}
