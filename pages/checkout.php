<?php
require_once __DIR__ . '/../includes/config.php';

if (!isLoggedIn()) {
    header('Location: ' . site_url('includes/login & registration.php'));
    exit();
}

function checkout_price_to_cents(string $price): int
{
    if (!preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $price)) {
        throw new RuntimeException('A service price is invalid.');
    }
    [$whole, $fraction] = array_pad(explode('.', $price, 2), 2, '0');
    return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $eventDate = trim((string) ($_POST['event_date'] ?? ''));
    $guestCount = filter_var($_POST['guest_count'] ?? null, FILTER_VALIDATE_INT);
    $specialRequests = trim((string) ($_POST['special_requests'] ?? ''));
    $parsedDate = DateTime::createFromFormat('!Y-m-d', $eventDate);

    if (
        !$parsedDate
        || $parsedDate->format('Y-m-d') !== $eventDate
        || $parsedDate <= new DateTime('today')
        || $guestCount === false
        || $guestCount < 1
        || $guestCount > 1000
        || strlen($specialRequests) > 2000
    ) {
        $_SESSION['error'] = 'Please enter a future event date, a guest count from 1 to 1,000, and shorter notes.';
        header('Location: ' . site_url('pages/checkout.php'));
        exit();
    }

    $transactionOpen = false;
    try {
        $conn->begin_transaction();
        $transactionOpen = true;
        $cartStmt = $conn->prepare(
            "SELECT c.id AS cart_id, s.id AS service_id, s.name, s.price
             FROM cart c
             JOIN services s ON s.id = c.service_id
             WHERE c.user_id = ? AND s.status = 'active'
             ORDER BY c.id
             FOR UPDATE"
        );
        $cartStmt->bind_param('i', $_SESSION['user_id']);
        $cartStmt->execute();
        $cartRows = $cartStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $cartStmt->close();
        if ($cartRows === []) {
            throw new RuntimeException('There are no available services in the cart.');
        }

        $services = [];
        $totalCents = 0;
        foreach ($cartRows as $row) {
            $serviceId = (int) $row['service_id'];
            $priceCents = checkout_price_to_cents((string) $row['price']);
            $totalCents += $priceCents;
            if ($totalCents > 9999999999) {
                throw new RuntimeException('The cart total exceeds the booking limit.');
            }
            if (!isset($services[$serviceId])) {
                $services[$serviceId] = [
                    'quantity' => 0,
                    'price_cents' => $priceCents,
                ];
            }
            $services[$serviceId]['quantity']++;
        }

        $serviceIds = array_keys($services);
        $serviceQuantities = array_column($services, 'quantity');
        $servicePrices = array_map(
            static fn(array $service): string => number_format($service['price_cents'] / 100, 2, '.', ''),
            array_values($services)
        );
        $firstServiceId = (int) $serviceIds[0];
        $totalAmount = number_format($totalCents / 100, 2, '.', '');
        $bookingDate = date('Y-m-d');
        $serviceIdsValue = implode(',', $serviceIds);
        $serviceQuantitiesValue = implode(',', $serviceQuantities);
        $servicePricesValue = implode(',', $servicePrices);
        $insert = $conn->prepare(
            "INSERT INTO bookings (
                user_id, service_id, booking_date, event_date, guest_count, status,
                total_amount, service_ids, service_quantities, service_prices, special_requests
             ) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?)"
        );
        $insert->bind_param(
            'iississsss',
            $_SESSION['user_id'],
            $firstServiceId,
            $bookingDate,
            $eventDate,
            $guestCount,
            $totalAmount,
            $serviceIdsValue,
            $serviceQuantitiesValue,
            $servicePricesValue,
            $specialRequests
        );
        $insert->execute();
        $insert->close();

        $delete = $conn->prepare(
            "DELETE c FROM cart c
             JOIN services s ON s.id = c.service_id
             WHERE c.user_id = ? AND s.status = 'active'"
        );
        $delete->bind_param('i', $_SESSION['user_id']);
        $delete->execute();
        $delete->close();
        $conn->commit();
        $transactionOpen = false;

        $_SESSION['success'] = 'Your booking request has been created. You can complete payment from your account.';
        header('Location: ' . site_url('pages/account.php#bookings'));
        exit();
    } catch (Throwable $e) {
        if ($transactionOpen) {
            $conn->rollback();
        }
        error_log('Checkout booking creation failed: ' . $e->getMessage());
        $_SESSION['error'] = 'We could not create this booking. Please review your cart and try again.';
        header('Location: ' . site_url('pages/cart.php'));
        exit();
    }
}

$stmt = $conn->prepare(
    '    SELECT c.id AS cart_id, s.name, s.description, s.price, s.image, s.status, sc.name AS category_name
     FROM cart c
     JOIN services s ON s.id = c.service_id
     LEFT JOIN service_categories sc ON sc.id = s.category_id
     WHERE c.user_id = ?
     ORDER BY c.created_at DESC'
);
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$cartItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$availableCartItems = array_values(array_filter(
    $cartItems,
    static fn(array $item): bool => $item['status'] === 'active'
));
$unavailableCartCount = count($cartItems) - count($availableCartItems);
$subtotalCents = 0;
foreach ($availableCartItems as $item) {
    $subtotalCents += checkout_price_to_cents((string) $item['price']);
}

include __DIR__ . '/../includes/header.php';
?>

<section class="checkout-page container py-5">
    <div class="checkout-heading">
        <p class="eyebrow">Your celebration</p>
        <h1>Review your booking</h1>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <p class="alert alert-danger" role="alert"><?= htmlspecialchars((string) $_SESSION['error'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if ($unavailableCartCount > 0): ?>
        <p class="alert alert-warning" role="status"><?= $unavailableCartCount; ?> unavailable service<?= $unavailableCartCount === 1 ? ' is' : 's are'; ?> in your cart. Return to the cart to remove them.</p>
    <?php endif; ?>

    <?php if ($availableCartItems === []): ?>
        <div class="checkout-empty">
            <p>Your cart is empty.</p>
            <a class="btn btn-primary" href="<?= htmlspecialchars(site_url('pages/services.php'), ENT_QUOTES, 'UTF-8'); ?>">Explore services</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-7">
                <form id="checkoutForm" method="post" action="<?= htmlspecialchars(site_url('pages/checkout.php'), ENT_QUOTES, 'UTF-8'); ?>">
                    <?= csrf_field(); ?>
                    <div class="checkout-panel">
                        <h2>Event details</h2>
                        <div class="mb-3">
                            <label class="form-label" for="event_date">Event date</label>
                            <input class="form-control" type="date" id="event_date" name="event_date" required min="<?= date('Y-m-d', strtotime('+1 day')); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="guest_count">Expected guests</label>
                            <input class="form-control" type="number" id="guest_count" name="guest_count" required min="1" max="1000" inputmode="numeric">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="special_requests">Notes for your booking <span class="text-muted">(optional)</span></label>
                            <textarea class="form-control" id="special_requests" name="special_requests" rows="4" maxlength="2000"></textarea>
                        </div>
                    </div>
                </form>

                <div class="checkout-panel mt-4">
                    <h2>Selected services</h2>
                    <?php foreach ($availableCartItems as $item): ?>
                        <div class="checkout-item">
                            <div>
                                <h3><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <p><?= htmlspecialchars($item['category_name'] ?? 'Wedding service', ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <span>$<?= number_format((float) $item['price'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <aside class="col-lg-5">
                <div class="checkout-panel checkout-summary">
                    <h2>Booking summary</h2>
                    <div class="checkout-item">
                        <span>Services</span>
                        <span>$<?= number_format($subtotalCents / 100, 2); ?></span>
                    </div>
                    <div class="checkout-item checkout-total">
                        <strong>Total due</strong>
                        <strong>$<?= number_format($subtotalCents / 100, 2); ?></strong>
                    </div>
                    <p class="text-muted">Payment is completed separately after your booking request is created.</p>
                    <button class="btn btn-primary w-100" type="submit" form="checkoutForm">Create booking request</button>
                    <a class="btn btn-outline-primary w-100 mt-2" href="<?= htmlspecialchars(site_url('pages/cart.php'), ENT_QUOTES, 'UTF-8'); ?>">Return to cart</a>
                </div>
            </aside>
        </div>
    <?php endif; ?>
</section>

<style>
.checkout-page { max-width: 74rem; }
.checkout-heading { margin: 1rem 0 2.5rem; }
.checkout-heading h1 { font-size: clamp(2.8rem, 6vw, 5rem); }
.checkout-panel, .checkout-empty { padding: clamp(1.25rem, 3vw, 2rem); border: 1px solid var(--border-soft); background: var(--soft-white); }
.checkout-panel h2 { margin-bottom: 1.5rem; font-size: 2rem; }
.checkout-item { display: flex; justify-content: space-between; gap: 1rem; padding: 1rem 0; border-top: 1px solid var(--border-soft); }
.checkout-item h3 { margin: 0; font-family: "DM Sans", sans-serif; font-size: .95rem; font-weight: 500; letter-spacing: 0; }
.checkout-item p { margin: .3rem 0 0; font-size: .85rem; }
.checkout-total { margin-top: .5rem; font-size: 1.1rem; }
.checkout-summary { position: sticky; top: 6rem; }
@media (max-width: 991px) { .checkout-summary { position: static; } }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
