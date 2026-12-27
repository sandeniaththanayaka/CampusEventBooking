
<?php

require_once __DIR__.'/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

// Retrieve event details.
$stmt = $pdo->prepare(
    "SELECT e.*,

    e.seat_limit - COALESCE(
        (
            SELECT SUM(seats)
            FROM bookings
            WHERE event_id = e.event_id
            AND status = 'confirmed'
        ), 0
    ) AS seats_left

    FROM events e

    WHERE e.event_id = ?"
);

$stmt->execute([$id]);

$event = $stmt->fetch();

if (!$event) {

    http_response_code(404);

    exit('Event not found.');
}

$seatsLeft = max(0, (int)$event['seats_left']);

$timezone = new DateTimeZone('Asia/Colombo');

$eventStart = new DateTimeImmutable(
    $event['event_date'].' '.$event['start_time'],
    $timezone
);

$bookingClosed = $eventStart <=
    new DateTimeImmutable('now', $timezone);

$pageTitle = $event['title'];

require __DIR__.'/includes/header.php';

?>

<div class="content-container">

    <div class="page-heading">

        <a href="events.php" class="text-link">

            <i class="bi bi-arrow-left"></i>

            Back to events

        </a>

    </div>

    <div class="row g-4">

        <div class="col-lg-7">

            <div class="detail-hero">

                ✿ ✦ ♡

            </div>

            <div class="pt-4">

                <span class="eyebrow">

                    <?= e($event['category']) ?>

                </span>

                <h1 class="detail-title mt-2">

                    <?= e($event['title']) ?>

                </h1>

                <p class="muted lh-lg">

                    <?= nl2br(e($event['description'])) ?>

                </p>

            </div>

        </div>

        <div class="col-lg-5">

            <div class="detail-panel">

                <h4 class="fw-bold mb-4">

                    Event details

                </h4>

                <p>

                    <i class="bi bi-calendar-heart text-primary me-2"></i>

                    <?= date(
                        'l, d F Y',
                        strtotime($event['event_date'])
                    ) ?>

                </p>

                <p>

                    <i class="bi bi-clock text-primary me-2"></i>

                    <?= date(
                        'g:i A',
                        strtotime($event['start_time'])
                    ) ?>

                    &ndash;

                    <?= date(
                        'g:i A',
                        strtotime($event['end_time'])
                    ) ?>

                </p>

                <p>

                    <i class="bi bi-geo-alt text-primary me-2"></i>

                    <?= e($event['venue']) ?>

                </p>

                <p>

                    <i class="bi bi-ticket-perforated text-primary me-2"></i>

                    <?= $seatsLeft ?> seats available

                </p>

                <hr>

                <p class="muted small">

                    Price per seat

                </p>

                <h3 class="fw-bold mb-3">

                    <?= number_format(
                        (float)$event['price'], 2
                    ) ?> LKR

                </h3>

                <?php if ($bookingClosed): ?>

                    <button class="btn btn-secondary w-100"
                            disabled>

                        Booking closed

                    </button>

                <?php elseif ($seatsLeft <= 0): ?>

                    <button class="btn btn-secondary w-100"
                            disabled>

                        Sold out

                    </button>

                <?php elseif (is_admin()): ?>

                    <div class="alert alert-info">

                        Admin accounts cannot make student bookings.

                    </div>

                <?php elseif (is_logged_in()): ?>

                    <form method="post"
                          action="book.php">

                        <input type="hidden"
                               name="csrf"
                               value="<?= e(csrf_token()) ?>">

                        <input type="hidden"
                               name="event_id"
                               value="<?= $id ?>">

                        <label class="form-label">

                            Number of seats

                        </label>

                        <input type="number"
                               class="form-control mb-3"
                               id="seats"
                               name="seats"
                               min="1"
                               max="<?= $seatsLeft ?>"
                               value="1"
                               required>

                        <!-- Live price summary -->

                        <div class="content-card mb-3">

                            <div class="d-flex justify-content-between mb-2">

                                <span>Subtotal</span>

                                <strong id="subtotal">0.00 LKR</strong>

                            </div>

                            <div class="d-flex justify-content-between mb-2">

                                <span>Group discount</span>

                                <strong id="discount">0%</strong>

                            </div>

                            <div class="d-flex justify-content-between mb-2">

                                <span>Discount amount</span>

                                <strong id="discountAmount">
                                    0.00 LKR
                                </strong>

                            </div>

                            <hr>

                            <div class="d-flex justify-content-between">

                                <strong>Total amount</strong>

                                <strong id="total"
                                        class="text-primary">
                                    0.00 LKR
                                </strong>

                            </div>

                        </div>

                        <button type="submit"
                                id="bookingButton"
                                class="btn btn-primary w-100">

                            Book my seats

                            <i class="bi bi-heart-fill"></i>

                        </button>

                        <small class="muted d-block mt-2">

                            3–4 seats: 10% discount

                            <br>

                            5 or more seats: 15% discount

                        </small>

                    </form>

                <?php else: ?>

                    <a class="btn btn-primary w-100"
                       href="login.php">

                        Log in to book

                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

<?php if (
    is_logged_in() &&
    !is_admin() &&
    !$bookingClosed &&
    $seatsLeft > 0
): ?>

<script>

// Ticket price from PHP.
const unitPrice = <?= json_encode(
    (float)$event['price']
) ?>;

const availableSeats = <?= $seatsLeft ?>;

const seatInput = document.getElementById('seats');

const bookingButton =
    document.getElementById('bookingButton');

// Calculate booking total.
function calculateTotal() {

    const seats = Number(seatInput.value);

    const valid =

        Number.isInteger(seats) &&

        seats >= 1 &&

        seats <= availableSeats;

    bookingButton.disabled = !valid;

    let discount = 0;

    if (valid) {

        if (seats >= 5) {

            discount = 15;

        } else if (seats >= 3) {

            discount = 10;
        }
    }

    const subtotal = valid ? unitPrice * seats : 0;

    const total = Math.round(
        subtotal * (100 - discount)
    ) / 100;

    const discountAmount = subtotal - total;

    document.getElementById('subtotal').textContent =

        subtotal.toFixed(2) + ' LKR';

    document.getElementById('discount').textContent =

        discount + '%';

    document.getElementById('discountAmount').textContent =

        discountAmount.toFixed(2) + ' LKR';

    document.getElementById('total').textContent =

        total.toFixed(2) + ' LKR';
}

// Recalculate when seat quantity changes.
seatInput.addEventListener(
    'input',
    calculateTotal
);

// Calculate initial amount.
calculateTotal();

</script>

<?php endif; ?>

<?php require __DIR__.'/includes/footer.php'; ?>
