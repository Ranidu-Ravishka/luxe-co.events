<?php
require_once __DIR__ . '/../includes/config.php';

if (!isLoggedIn()) {
    header('Location: ' . site_url('includes/login & registration.php'));
    exit();
}

$receipt = $_SESSION['verified_payment_receipt'] ?? null;
unset($_SESSION['verified_payment_receipt']);
if (
    !is_array($receipt)
    || !isset($receipt['transaction_id'], $receipt['verified_at'])
    || time() - (int) $receipt['verified_at'] > 600
) {
    $_SESSION['error'] = 'No recently verified payment was available to display.';
    header('Location: ' . site_url('pages/account.php#bookings'));
    exit();
}

include __DIR__ . '/../includes/header.php';
?>

<section class="payment-result container py-5">
    <div class="payment-result__panel">
        <p class="eyebrow">Payment verified</p>
        <h1>Thank you. Your booking is confirmed.</h1>
        <p>Your payment was verified and recorded securely.</p>
        <p class="payment-result__reference">Transaction reference <strong><?= htmlspecialchars((string) $receipt['transaction_id'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
        <a class="btn btn-primary" href="<?= htmlspecialchars(site_url('pages/account.php#bookings'), ENT_QUOTES, 'UTF-8'); ?>">View your bookings</a>
    </div>
</section>

<style>
.payment-result { max-width: 58rem; }
.payment-result__panel { margin: 3rem auto; padding: clamp(2rem, 6vw, 4rem); border: 1px solid var(--border-soft); background: var(--soft-white); text-align: center; }
.payment-result__panel h1 { max-width: 14ch; margin: .5rem auto 1rem; font-size: clamp(2.6rem, 6vw, 4.5rem); }
.payment-result__reference { margin: 1.5rem 0 2rem; color: var(--stone); overflow-wrap: anywhere; }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
