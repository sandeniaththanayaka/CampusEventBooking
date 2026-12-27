
<?php

require_once __DIR__.'/../includes/functions.php';

require_admin();

// Handle event deletion.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $id = (int)($_POST['delete_id'] ?? 0);

    try {

        $pdo->beginTransaction();

        // Check whether the event exists.
        $lock = $pdo->prepare(
            "SELECT event_id FROM events
             WHERE event_id = ?
             FOR UPDATE"
        );

        $lock->execute([$id]);

        if (!$lock->fetch()) {

            throw new DomainException(
                'Event not found.'
            );
        }

        // Check whether the event has bookings.
        $check = $pdo->prepare(
            "SELECT COUNT(*) FROM bookings
             WHERE event_id = ?"
        );

        $check->execute([$id]);

        $bookingCount = (int)$check->fetchColumn();

        // Prevent deleting events that have bookings.
        if ($bookingCount > 0) {

            throw new DomainException(
                'This event has bookings and cannot be deleted.'
            );
        }

        // Delete the event.
        $delete = $pdo->prepare(
            "DELETE FROM events
             WHERE event_id = ?"
        );

        $delete->execute([$id]);

        $pdo->commit();

        set_flash(
            'success',
            'Event deleted successfully.'
        );

    } catch (Throwable $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Display an appropriate error message.
        if ($ex instanceof DomainException) {

            set_flash(
                'danger',
                $ex->getMessage()
            );

        } else {

            error_log($ex->getMessage());

            set_flash(
                'danger',
                'Unable to delete this event.'
            );
        }
    }

    redirect('events.php');
}

// Load all events.
$events = get_events($pdo, false);

$pageTitle = 'Manage events';

require __DIR__.'/../includes/header.php';

?>

<div class="content-container">

    <div class="page-heading d-flex justify-content-between
                align-items-end flex-wrap gap-3">

        <div>

            <span class="eyebrow">ADMIN TOOLS</span>

            <h1>Manage events</h1>

            <p>Create and update your campus events.</p>

        </div>

        <a class="btn btn-primary"
           href="event_form.php">

            + Add event

        </a>

    </div>

    <div class="table-wrap table-responsive">

        <table class="table">

            <thead>

                <tr>

                    <th>Event</th>
                    <th>Date</th>
                    <th>Venue</th>
                    <th>Seats left</th>
                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

            <?php if (empty($events)): ?>

                <tr>

                    <td colspan="5"
                        class="text-center text-muted">

                        No events available.

                    </td>

                </tr>

            <?php endif; ?>

            <?php foreach ($events as $ev): ?>

                <tr>

                    <td class="fw-bold">

                        <?= e($ev['title']) ?>

                    </td>

                    <td>

                        <?= date(
                            'd M Y',
                            strtotime($ev['event_date'])
                        ) ?>

                    </td>

                    <td>

                        <?= e($ev['venue']) ?>

                    </td>

                    <td>

                        <?= (int)$ev['seats_left'] ?>

                        /

                        <?= (int)$ev['seat_limit'] ?>

                    </td>

                    <td>

                        <a class="btn btn-sm btn-soft"
                           href="event_form.php?id=<?= (int)$ev['event_id'] ?>">

                            Edit

                        </a>

                        <form method="post"
                              class="d-inline"
                              onsubmit="return confirm('Are you sure you want to delete this event?');">

                            <input type="hidden"
                                   name="csrf"
                                   value="<?= e(csrf_token()) ?>">

                            <input type="hidden"
                                   name="delete_id"
                                   value="<?= (int)$ev['event_id'] ?>">

                            <button type="submit"
                                    class="btn btn-sm btn-outline-danger">

                                Delete

                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>

<?php

require __DIR__.'/../includes/footer.php';

?>
