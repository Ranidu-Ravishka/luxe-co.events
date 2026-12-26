<?php
require_once __DIR__ . '/../includes/paypal_config.php';

if (!isLoggedIn()) {
    header('Location: ' . site_url('includes/login & registration.php'));
    exit();
}

$bookingId = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);
if (!$bookingId || $bookingId < 1) {
    header('Location: ' . site_url('pages/account.php#bookings'));
    exit();
}

$stmt = $conn->prepare(
    "SELECT id, total_amount FROM bookings WHERE id = ? AND user_id = ? AND status = 'pending' LIMIT 1"
);
$stmt->bind_param('ii', $bookingId, $_SESSION['user_id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$booking) {
    $_SESSION['error'] = 'That booking is not available for payment.';
    header('Location: ' . site_url('pages/account.php#bookings'));
    exit();
}

include __DIR__ . '/../includes/header.php';
?>

<section class="payment-page container py-5">
    <div class="payment-panel">
        <p class="eyebrow">Secure checkout</p>
        <h1>Complete your booking</h1>
        <p class="text-muted">Booking #<?= (int) $booking['id']; ?></p>
        <p class="payment-total">$<?= number_format((float) $booking['total_amount'], 2); ?></p>

        <?php if (paypal_is_configured()): ?>
            <div id="paypal-button-container" aria-label="PayPal checkout"></div>
            <p id="payment-message" class="mt-3" role="status" aria-live="polite"></p>
            <script src="https://www.paypal.com/sdk/js?client-id=<?= htmlspecialchars(PAYPAL_CLIENT_ID, ENT_QUOTES, 'UTF-8'); ?>&currency=<?= htmlspecialchars(PAYPAL_CURRENCY, ENT_QUOTES, 'UTF-8'); ?>&intent=capture"></script>
            <script>
                const csrfToken = <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
                const message = document.getElementById('payment-message');
                const showMessage = (text, isError = false) => {
                    message.textContent = text;
                    message.className = isError ? 'mt-3 text-danger' : 'mt-3 text-success';
                };

                paypal.Buttons({
                    style: { layout: 'vertical', color: 'gold', shape: 'rect', label: 'paypal' },
                    createOrder: async () => {
                        const response = await fetch(<?= json_encode(site_url('pages/process_paypal_payment.php')); ?>, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-Token': csrfToken
                            },
                            body: JSON.stringify({ booking_ids: [<?= (int) $booking['id']; ?>] })
                        });
                        const result = await response.json();
                        if (!response.ok || !result.success) {
                            throw new Error(result.message || 'Unable to start payment.');
                        }
                        return result.order_id;
                    },
                    onApprove: async (data) => {
                        const form = new FormData();
                        form.append('order_id', data.orderID);
                        const response = await fetch(<?= json_encode(site_url('pages/verify_paypal_payment.php')); ?>, {
                            method: 'POST',
                            headers: { 'X-CSRF-Token': csrfToken },
                            body: form
                        });
                        const result = await response.json();
                        if (!response.ok || !result.success) {
                            throw new Error(result.message || 'Payment verification failed.');
                        }
                        showMessage('Payment confirmed. Returning to your bookings…');
                        window.location.assign(<?= json_encode(site_url('pages/payment_success.php')); ?>);
                    },
                    onCancel: () => showMessage('Payment was cancelled. Your booking is still pending.', true),
                    onError: () => showMessage('We could not complete payment. Your booking remains pending; please try again.', true)
                }).render('#paypal-button-container');
            </script>
        <?php else: ?>
            <p class="alert alert-warning" role="status">Online payments are temporarily unavailable. Your booking remains pending.</p>
        <?php endif; ?>

        <a class="btn btn-link mt-3" href="<?= htmlspecialchars(site_url('pages/account.php#bookings'), ENT_QUOTES, 'UTF-8'); ?>">Return to bookings</a>
    </div>
</section>

<style>
.payment-page { max-width: 52rem; }
.payment-panel { max-width: 36rem; margin: 2rem auto; padding: clamp(1.5rem, 5vw, 3rem); border: 1px solid var(--border-soft); background: var(--soft-white); }
.payment-panel h1 { font-size: clamp(2.5rem, 6vw, 4rem); }
.payment-total { margin: 1.5rem 0; color: var(--charcoal); font-size: 2rem; }
.payment-page .eyebrow { color: var(--stone); text-transform: uppercase; letter-spacing: .14em; font-size: .75rem; }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
