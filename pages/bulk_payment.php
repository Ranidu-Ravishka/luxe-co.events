<?php
require_once('../includes/config.php');
require_once('../includes/paypal_config.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get all pending bookings
$query = "SELECT b.*, GROUP_CONCAT(s.name) as service_names 
          FROM bookings b
          LEFT JOIN services s ON FIND_IN_SET(s.id, b.service_ids)
          WHERE b.user_id = ? AND b.status = 'pending'
          GROUP BY b.id";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$pending_bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calculate total amount
$total_amount = array_sum(array_column($pending_bookings, 'total_amount'));

$pageTitle = "Pay All Pending Bookings";
include_once('../includes/header.php');
?>

<?php if (paypal_is_configured() && $pending_bookings !== []): ?>
    <script src="https://www.paypal.com/sdk/js?client-id=<?= htmlspecialchars(PAYPAL_CLIENT_ID, ENT_QUOTES, 'UTF-8'); ?>&currency=<?= htmlspecialchars(PAYPAL_CURRENCY, ENT_QUOTES, 'UTF-8'); ?>&intent=capture"></script>
<?php endif; ?>

<style>
    .main-container {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: #f8f9fa;
    }
    .payment-container {
        background: white;
        width: 100%;
        max-width: 450px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .payment-header {
        padding: 15px 20px;
        border-bottom: 1px solid #eee;
        position: relative;
    }
    .payment-header h1 {
        font-size: 20px;
        margin: 0;
        font-weight: 500;
    }
    .payment-body {
        padding: 15px 20px;
    }
    .booking-list {
        margin-bottom: 15px;
    }
    .booking-item {
        padding: 10px 0;
        border-bottom: 1px solid #eee;
    }
    .booking-item:last-child {
        border-bottom: none;
    }
    .booking-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 5px;
    }
    .booking-title {
        font-weight: 500;
        color: #333;
    }
    .booking-amount {
        font-weight: 500;
        color: #333;
    }
    .booking-details {
        color: #666;
        font-size: 14px;
    }
    .booking-date {
        color: #666;
        font-size: 14px;
    }
    .total-section {
        padding-top: 15px;
        border-top: 2px solid #eee;
        margin-top: 10px;
    }
    .total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .total-label {
        font-size: 16px;
        font-weight: 500;
    }
    .total-amount {
        font-size: 20px;
        font-weight: 600;
    }
    #paypal-button-container {
        margin-top: 20px;
    }
    .close-btn {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        font-size: 24px;
        color: #666;
        cursor: pointer;
        padding: 5px;
        line-height: 1;
    }
    .close-btn:hover {
        color: #333;
    }
    .loading {
        pointer-events: none;
        opacity: 0.7;
    }
</style>

<div class="main-container">
    <div class="payment-container">
        <div class="payment-header">
            <h1>Pay All Pending Bookings</h1>
            <a href="account.php#bookings" class="close-btn">&times;</a>
        </div>
        <div class="payment-body">
            <?php if ($pending_bookings === []): ?>
                <p class="alert alert-info" role="status">There are no pending bookings to pay.</p>
            <?php elseif (!paypal_is_configured()): ?>
                <p class="alert alert-warning" role="status">Online payments are temporarily unavailable. Your bookings remain pending.</p>
            <?php endif; ?>
            <div class="booking-list">
                <?php foreach ($pending_bookings as $booking): ?>
                <div class="booking-item">
                    <div class="booking-row">
                        <div class="booking-title">Booking #<?php echo $booking['id']; ?></div>
                        <div class="booking-amount">$<?php echo number_format($booking['total_amount'], 2); ?></div>
                    </div>
                    <div class="booking-details"><?php echo htmlspecialchars($booking['service_names'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="booking-date">
                        <?php echo date('M d, Y', strtotime($booking['event_date'])); ?> • 
                        <?php echo $booking['guest_count']; ?> guests
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="total-section">
                <div class="total-row">
                    <div class="total-label">Total Amount</div>
                    <div class="total-amount">$<?php echo number_format($total_amount, 2); ?></div>
                </div>
            </div>

            <?php if (paypal_is_configured() && $pending_bookings !== []): ?>
                <div id="paypal-button-container"></div>
                <p id="payment-message" class="mt-3" role="status" aria-live="polite"></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (paypal_is_configured() && $pending_bookings !== []): ?>
<script>
    const csrfToken = <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const bookingIds = <?= json_encode(array_map('intval', array_column($pending_bookings, 'id'))); ?>;
    const message = document.getElementById('payment-message');
    const showMessage = (text, type = 'info') => {
        message.textContent = text;
        message.className = `mt-3 alert alert-${type}`;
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
                body: JSON.stringify({ booking_ids: bookingIds })
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to start payment.');
            }
            return result.order_id;
        },
        onApprove: async (data) => {
            document.querySelector('.payment-container').classList.add('loading');
            const form = new FormData();
            form.append('order_id', data.orderID);
            try {
                const response = await fetch(<?= json_encode(site_url('pages/verify_paypal_payment.php')); ?>, {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': csrfToken },
                    body: form
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Payment verification failed.');
                }
                showMessage('Payment confirmed. Returning to your bookings…', 'success');
                window.location.assign(<?= json_encode(site_url('pages/payment_success.php')); ?>);
            } catch (error) {
                showMessage(error.message || 'We could not verify payment. Your bookings remain pending.', 'danger');
            } finally {
                document.querySelector('.payment-container').classList.remove('loading');
            }
        },
        onCancel: () => showMessage('Payment was cancelled. Your bookings remain pending.', 'warning'),
        onError: () => showMessage('We could not complete payment. Please try again.', 'danger')
    }).render('#paypal-button-container');
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?> 