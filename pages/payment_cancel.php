<?php
require_once __DIR__ . '/../includes/config.php';

if (!isLoggedIn()) {
    header('Location: ' . site_url('includes/login & registration.php'));
    exit();
}

include __DIR__ . '/../includes/header.php';
?>

<section class="payment-result container py-5">
    <div class="payment-result__panel">
        <p class="eyebrow">Payment not completed</p>
        <h1>Your booking is still waiting.</h1>
        <p>The payment flow ended before we recorded a verified payment. Check your bookings before trying again.</p>
        <a class="btn btn-primary" href="<?= htmlspecialchars(site_url('pages/account.php#bookings'), ENT_QUOTES, 'UTF-8'); ?>">Return to your bookings</a>
    </div>
</section>

<style>
.payment-result { max-width: 58rem; }
.payment-result__panel { margin: 3rem auto; padding: clamp(2rem, 6vw, 4rem); border: 1px solid var(--border-soft); background: var(--soft-white); text-align: center; }
.payment-result__panel h1 { max-width: 14ch; margin: .5rem auto 1rem; font-size: clamp(2.6rem, 6vw, 4.5rem); }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
