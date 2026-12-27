
<?php

require_once __DIR__ . '/includes/functions.php';

require_login();

$user = current_user();

$stmt = $pdo->prepare("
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
        e.event_date,
        e.start_time,
        e.end_time,
        e.venue,
        e.category
    FROM bookings b
    JOIN events e
        ON e.event_id = b.event_id
    WHERE b.user_id = ?
    ORDER BY b.booked_at DESC
");

$stmt->execute([$user['user_id']]);

$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'My bookings';

require __DIR__ . '/includes/header.php';
?>

<div class="content-container">

    <div class="page-heading">
        <span class="eyebrow">YOUR LITTLE ADVENTURES</span>

        <h1>My bookings ♡</h1>

        <p>All your saved campus moments, in one place.</p>
    </div>

    <?php if (!$bookings): ?>

        <div class="empty-state">

            <div class="empty-icon">♡</div>

            <h3>Your story is waiting to begin.</h3>

            <p>You haven't booked an event yet.</p>

            <a href="events.php" class="btn btn-primary mt-2">
                Explore events
            </a>

        </div>

    <?php else: ?>

        <div class="table-wrap">

            <table class="table">

                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Seats</th>
                        <th>Discount</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($bookings as $b): ?>

                        <tr>

                            <td class="fw-bold">

                                <?= e($b['title']) ?>

                                <div class="small muted">
                                    <?= e($b['venue']) ?>
                                </div>

                            </td>

                            <td>
                                <?= date('d M Y', strtotime($b['event_date'])) ?>
                            </td>

                            <td>
                                <?= (int)$b['seats'] ?>
                            </td>

                            <td>
                                <?= (int)$b['discount_percent'] ?>%
                            </td>

                            <td>
                                <?= number_format((float)$b['total_amount'], 2) ?> LKR
                            </td>

                            <td>

                                <span class="badge-soft">
                                    <?= e(ucfirst($b['status'])) ?>
                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
