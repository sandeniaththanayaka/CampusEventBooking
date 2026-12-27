
<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT 
        e.*,
        e.seat_limit - COALESCE(
            (
                SELECT SUM(seats)
                FROM bookings
                WHERE event_id = e.event_id
                AND status = 'confirmed'
            ), 0
        ) AS seats_left
    FROM events e
    WHERE e.event_id = ?
");

$stmt->execute([$id]);
$event = $stmt->fetch();

if (!$event) {
    http_response_code(404);
    exit('Event not found.');
}

$pageTitle = $event['title'];
require __DIR__ . '/includes/header.php';
?>

<div class="content-container">
    <div class="page-heading">
        <a href="events.php" class="text-link">
            <i class="bi bi-arrow-left"></i> Back to events
        </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="detail-hero">✿ ✦ ♡</div>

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
                <h4 class="fw-bold mb-4">Event details</h4>

                <p>
                    <i class="bi bi-calendar-heart text-primary me-2"></i>
                    <?= date('l, d F Y', strtotime($event['event_date'])) ?>
                </p>

                <p>
                    <i class="bi bi-clock text-primary me-2"></i>
                    <?= date('g:i A', strtotime($event['start_time'])) ?>
                    <?= $event['end_time']
                        ? ' – ' . date('g:i A', strtotime($event['end_time']))
                        : '' ?>
                </p>

                <p>
                    <i class="bi bi-geo-alt text-primary me-2"></i>
                    <?= e($event['venue']) ?>
                </p>

                <p>
                    <i class="bi bi-ticket-perforated text-primary me-2"></i>
                    <?= (int)$event['seats_left'] ?> seats available
                </p>

                <hr>

                <p class="muted small">Price per seat</p>

                <h3 class="fw-bold mb-3">
                    <?= number_format((float)$event['price'], 2) ?> LKR
                </h3>

                <?php if ((int)$event['seats_left'] <= 0): ?>

                    <button class="btn btn-secondary w-100" disabled>
                        Sold out
                    </button>

                <?php elseif (is_admin()): ?>

                    <div class="alert alert-info">
                        Admin accounts manage events and cannot make student bookings.
                    </div>

                <?php elseif (is_logged_in()): ?>

                    <form method="post" action="book.php">

                        <input
                            type="hidden"
                            name="csrf"
                            value="<?= e(csrf_token()) ?>"
                        >

                        <input
                            type="hidden"
                            name="event_id"
                            value="<?= $id ?>"
                        >

                        <label class="form-label">Number of seats</label>

                        <input
                            class="form-control mb-3"
                            type="number"
                            name="seats"
                            min="1"
                            max="<?= (int)$event['seats_left'] ?>"
                            value="1"
                            required
                        >

                        <button class="btn btn-primary w-100">
                            Book my seats
                            <i class="bi bi-heart-fill"></i>
                        </button>

                        <small class="muted d-block mt-2">
                            Discounts may apply to larger bookings.
                        </small>

                    </form>

                <?php else: ?>

                    <a class="btn btn-primary w-100" href="login.php">
                        Log in to book
                    </a>

                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
