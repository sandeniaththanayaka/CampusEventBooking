
<?php

require_once __DIR__.'/../includes/functions.php';

require_admin();

$sql = "
    SELECT
        b.booking_id,
        b.seats,
        b.unit_price,
        b.discount_percent,
        b.total_amount,
        b.status,
        b.booked_at,
        u.full_name,
        u.student_id,
        e.title,
        e.event_date
    FROM bookings b
    INNER JOIN users u
        ON b.user_id = u.user_id
    INNER JOIN events e
        ON b.event_id = e.event_id
    ORDER BY b.booked_at DESC
";

$bookings = $pdo->query($sql)->fetchAll();

$pageTitle = 'Manage bookings';

require __DIR__.'/../includes/header.php';

?>

<div class="content-container">

    <div class="page-heading">

        <span class="eyebrow">ADMIN TOOLS</span>

        <h1>Manage bookings</h1>

        <p>View all student bookings and reservations.</p>

        <a class="btn btn-soft"
           href="dashboard.php">
            Back to dashboard
        </a>

    </div>

    <?php if (empty($bookings)): ?>

        <div class="alert alert-info">
            No bookings available.
        </div>

    <?php else: ?>

        <div class="table-wrap table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Student</th>
                        <th>Event</th>
                        <th>Seats</th>
                        <th>Discount</th>
                        <th>Total (LKR)</th>
                        <th>Status</th>
                        <th>Booked Date</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($bookings as $b): ?>

                    <tr>

                        <td>#<?= (int)$b['booking_id'] ?></td>

                        <td>
                            <?= e($b['full_name']) ?>
                            <div class="small text-muted">
                                <?= e($b['student_id'] ?? '') ?>
                            </div>
                        </td>

                        <td>

                            <?= e($b['title']) ?>

                            <div class="small text-muted">
                                <?= e($b['event_date']) ?>
                            </div>

                        </td>

                        <td><?= (int)$b['seats'] ?></td>

                        <td><?= (int)$b['discount_percent'] ?>%</td>

                        <td>
                            <?= number_format(
                                (float)$b['total_amount'], 2
                            ) ?>
                        </td>

                        <td>

                            <span class="badge bg-<?= 
                                $b['status'] === 'confirmed'
                                ? 'success' : 'secondary' ?>">

                                <?= e(ucfirst($b['status'])) ?>

                            </span>

                        </td>

                        <td>
                            <?= e($b['booked_at']) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__.'/../includes/footer.php'; ?>
