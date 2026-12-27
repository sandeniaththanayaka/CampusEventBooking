
<?php
require_once __DIR__ . '/includes/functions.php';

require_login();

$user = current_user();

$sql = "
    SELECT
        b.booking_id,
        b.seats,
        b.unit_price,
        b.discount_percent,
        b.total_amount,
        b.status,
        b.booked_at,
        e.event_id,
        e.title,
        e.category,
        e.venue,
        e.event_date,
        e.start_time,
        e.end_time
    FROM bookings b
    INNER JOIN events e
        ON b.event_id = e.event_id
    WHERE b.user_id = ?
    ORDER BY b.booked_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user['user_id']]);
$bookings = $stmt->fetchAll();

$pageTitle = 'My Bookings';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-5">

    <h1 class="mb-2">My Bookings ♡</h1>
    <p class="text-muted mb-4">
        View your campus event bookings.
    </p>

    <?php if (empty($bookings)): ?>

        <div class="alert alert-info">
            You haven't booked any events yet.
            <a href="index.php">Explore events</a>
        </div>

    <?php else: ?>

        <div class="row g-4">

            <?php foreach ($bookings as $booking): ?>

                <div class="col-md-6">

                    <div class="card shadow-sm h-100">
                        <div class="card-body">

                            <h4>
                                <?= e($booking['title']) ?>
                            </h4>

                            <p class="text-muted">
                                <?= e($booking['category']) ?>
                            </p>

                            <p>
                                <strong>Date:</strong>
                                <?= e($booking['event_date']) ?>
                            </p>

                            <p>
                                <strong>Time:</strong>
                                <?= date('g:i A', strtotime($booking['start_time'])) ?>
                            </p>

                            <p>
                                <strong>Venue:</strong>
                                <?= e($booking['venue']) ?>
                            </p>

                            <hr>

                            <p>
                                <strong>Seats:</strong>
                                <?= (int)$booking['seats'] ?>
                            </p>

                            <p>
                                <strong>Unit Price:</strong>
                                Rs. <?= number_format((float)$booking['unit_price'], 2) ?>
                            </p>

                            <p>
                                <strong>Discount:</strong>
                                <?= (int)$booking['discount_percent'] ?>%
                            </p>

                            <h5>
                                Total: Rs.
                                <?= number_format((float)$booking['total_amount'], 2) ?>
                            </h5>

                            <span class="badge bg-<?= $booking['status'] === 'confirmed' ? 'success' : 'secondary' ?>">
                                <?= e(ucfirst($booking['status'])) ?>
                            </span>

                        </div>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
