
<?php

require_once __DIR__.'/includes/functions.php';

require_login();

// Restrict this page to students.
if ((current_user()['role'] ?? '') !== 'student') {

    http_response_code(403);

    exit('This page is for student accounts only.');
}

$user = current_user();

$timezone = new DateTimeZone('Asia/Colombo');


// Handle booking cancellation.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $bookingId = filter_var(
        $_POST['booking_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if ($bookingId === false || $bookingId < 1) {

        set_flash('danger', 'Invalid booking.');

        redirect('my_bookings.php');
    }

    try {

        // Check booking ownership.
        $lookup = $pdo->prepare(
            "SELECT event_id
             FROM bookings
             WHERE booking_id = ?
             AND user_id = ?"
        );

        $lookup->execute([
            $bookingId,
            $user['user_id']
        ]);

        $eventId = $lookup->fetchColumn();

        if (!$eventId) {

            throw new DomainException(
                'Booking not found.'
            );
        }

        $pdo->beginTransaction();

        // Lock the related event.
        $lock = $pdo->prepare(
            "SELECT event_date, start_time
             FROM events
             WHERE event_id = ?
             FOR UPDATE"
        );

        $lock->execute([$eventId]);

        $event = $lock->fetch();

        if (!$event) {

            throw new DomainException(
                'Event not found.'
            );
        }

        // Prevent cancellation after the event starts.
        $eventStart = new DateTimeImmutable(
            $event['event_date'].' '.$event['start_time'],
            $timezone
        );

        $now = new DateTimeImmutable('now', $timezone);

        if ($eventStart <= $now) {

            throw new DomainException(
                'Cancellation is closed for this event.'
            );
        }

        // Update confirmed booking status.
        $update = $pdo->prepare(
            "UPDATE bookings
             SET status = 'cancelled'
             WHERE booking_id = ?
             AND user_id = ?
             AND event_id = ?
             AND status = 'confirmed'"
        );

        $update->execute([
            $bookingId,
            $user['user_id'],
            $eventId
        ]);

        if ($update->rowCount() !== 1) {

            throw new DomainException(
                'This booking has already been cancelled.'
            );
        }

        $pdo->commit();

        set_flash(
            'success',
            'Booking cancelled successfully.'
        );

    } catch (Throwable $ex) {

        if ($pdo->inTransaction()) {

            $pdo->rollBack();
        }

        if ($ex instanceof DomainException) {

            set_flash('danger', $ex->getMessage());

        } else {

            error_log($ex->getMessage());

            set_flash(
                'danger',
                'Unable to cancel booking.'
            );
        }
    }

    redirect('my_bookings.php');
}


// Retrieve bookings for the current student.
$stmt = $pdo->prepare(
    "SELECT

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

    INNER JOIN events e

        ON e.event_id = b.event_id

    WHERE b.user_id = ?

    ORDER BY b.booked_at DESC"
);

$stmt->execute([$user['user_id']]);

$bookings = $stmt->fetchAll();

$pageTitle = 'My bookings';

require __DIR__.'/includes/header.php';

?>

<div class="content-container">

    <div class="page-heading">

        <span class="eyebrow">

            YOUR LITTLE ADVENTURES

        </span>

        <h1>My bookings &#9825;</h1>

        <p>View and manage your campus event bookings.</p>

    </div>

    <?php if (empty($bookings)): ?>

        <div class="empty-state">

            <div class="empty-icon">

                &#9825;

            </div>

            <h3>No bookings yet</h3>

            <p>You haven't booked an event yet.</p>

            <a href="events.php"
               class="btn btn-primary mt-2">

                Explore events

            </a>

        </div>

    <?php else: ?>

        <div class="table-wrap table-responsive">

            <table class="table">

                <thead>

                    <tr>

                        <th>Booking ID</th>

                        <th>Event</th>

                        <th>Date</th>

                        <th>Seats</th>

                        <th>Discount</th>

                        <th>Total</th>

                        <th>Status</th>

                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($bookings as $b): ?>

                        <?php

                        $eventStart = new DateTimeImmutable(
                            $b['event_date'].' '.$b['start_time'],
                            $timezone
                        );

                        $canCancel =

                            $b['status'] === 'confirmed' &&

                            $eventStart >
                            new DateTimeImmutable('now', $timezone);

                        ?>

                        <tr>

                            <td>

                                #<?= (int)$b['booking_id'] ?>

                            </td>

                            <td class="fw-bold">

                                <?= e($b['title']) ?>

                                <div class="small muted">

                                    <?= e($b['venue']) ?>

                                </div>

                            </td>

                            <td>

                                <?= date(
                                    'd M Y',
                                    strtotime($b['event_date'])
                                ) ?>

                            </td>

                            <td>

                                <?= (int)$b['seats'] ?>

                            </td>

                            <td>

                                <?= (int)$b['discount_percent'] ?>%

                            </td>

                            <td>

                                <?= number_format(
                                    (float)$b['total_amount'], 2
                                ) ?> LKR

                            </td>

                            <td>

                                <span class="badge bg-<?=
                                    $b['status'] === 'confirmed'
                                    ? 'success' : 'secondary'
                                ?>">

                                    <?= e(ucfirst($b['status'])) ?>

                                </span>

                            </td>

                            <td>

                                <?php if ($canCancel): ?>

                                    <form method="post"

                                          onsubmit="return confirm('Are you sure you want to cancel this booking?');">

                                        <input type="hidden"
                                               name="csrf"
                                               value="<?= e(csrf_token()) ?>">

                                        <input type="hidden"
                                               name="booking_id"
                                               value="<?= (int)$b['booking_id'] ?>">

                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger">

                                            Cancel

                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="text-muted">

                                        &mdash;

                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__.'/includes/footer.php'; ?>
