
<?php

require_once __DIR__.'/../includes/functions.php';

require_admin();

$id = (int)($_GET['id'] ?? 0);

$categories = [
    'Workshop',
    'Sports',
    'Music',
    'Technology',
    'Community',
    'Career',
    'Other'
];

$event = [
    'title' => '',
    'description' => '',
    'category' => 'Workshop',
    'venue' => '',
    'event_date' => '',
    'start_time' => '09:00',
    'end_time' => '12:00',
    'seat_limit' => 30,
    'price' => '0.00'
];

$errors = [];

// Load existing event when editing.
if ($id > 0) {

    $stmt = $pdo->prepare(
        "SELECT * FROM events WHERE event_id = ?"
    );

    $stmt->execute([$id]);

    $event = $stmt->fetch();

    if (!$event) {
        exit('Event not found.');
    }
}

// Process the submitted form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    foreach (array_keys($event) as $field) {

        if (isset($_POST[$field])) {
            $event[$field] = trim($_POST[$field]);
        }
    }

    // Validate required fields.
    if (
        $event['title'] === '' ||
        $event['description'] === '' ||
        $event['venue'] === '' ||
        $event['event_date'] === '' ||
        $event['start_time'] === '' ||
        $event['end_time'] === ''
    ) {
        $errors[] = 'Please complete all required fields.';
    }

    // Validate text lengths.
    if (mb_strlen($event['title']) > 150 ||
        mb_strlen($event['venue']) > 100) {

        $errors[] = 'Event title or venue is too long.';
    }

    // Validate category.
    if (!in_array($event['category'], $categories, true)) {
        $errors[] = 'Please select a valid category.';
    }

    // Validate date.
    $date = DateTime::createFromFormat(
        '!Y-m-d', $event['event_date']
    );

    if (!$date ||
        $date->format('Y-m-d') !== $event['event_date']) {

        $errors[] = 'Please select a valid event date.';
    }

    // Validate time.
    $timePattern = '/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/';

    if (
        !preg_match($timePattern, $event['start_time']) ||
        !preg_match($timePattern, $event['end_time'])
    ) {
        $errors[] = 'Please enter valid event times.';

    } elseif (
        strtotime($event['end_time']) <=
        strtotime($event['start_time'])
    ) {
        $errors[] = 'End time must be after start time.';
    }

    // Validate seat limit.
    if (
        filter_var(
            $event['seat_limit'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1,
                           'max_range' => 2147483647]]
        ) === false
    ) {
        $errors[] = 'Seat limit must be a positive whole number.';
    }

    // Validate ticket price.
    if (
        !is_numeric($event['price']) ||
        (float)$event['price'] < 0 ||
        (float)$event['price'] > 99999999.99
    ) {
        $errors[] = 'Please enter a valid ticket price.';
    }

    // Save event if there are no errors.
    if (empty($errors)) {

        try {

            $pdo->beginTransaction();

            if ($id > 0) {

                // Lock the event before checking bookings.
                $lock = $pdo->prepare(
                    "SELECT event_id FROM events
                     WHERE event_id = ? FOR UPDATE"
                );

                $lock->execute([$id]);

                if (!$lock->fetch()) {
                    throw new DomainException('Event not found.');
                }

                $check = $pdo->prepare(
                    "SELECT COALESCE(SUM(seats), 0)
                     FROM bookings
                     WHERE event_id = ?
                     AND status = 'confirmed'"
                );

                $check->execute([$id]);

                $bookedSeats = (int)$check->fetchColumn();

                if ((int)$event['seat_limit'] < $bookedSeats) {

                    throw new DomainException(
                        'Seat limit cannot be lower than '
                        . $bookedSeats . ' booked seats.'
                    );
                }
            }

            $values = [
                $event['title'],
                $event['description'],
                $event['category'],
                $event['venue'],
                $event['event_date'],
                $event['start_time'],
                $event['end_time'],
                (int)$event['seat_limit'],
                (float)$event['price']
            ];

            if ($id > 0) {

                // Update an existing event.
                $values[] = $id;

                $stmt = $pdo->prepare(
                    "UPDATE events SET
                        title = ?,
                        description = ?,
                        category = ?,
                        venue = ?,
                        event_date = ?,
                        start_time = ?,
                        end_time = ?,
                        seat_limit = ?,
                        price = ?
                     WHERE event_id = ?"
                );

            } else {

                // Insert a new event.
                $stmt = $pdo->prepare(
                    "INSERT INTO events
                    (
                        title,
                        description,
                        category,
                        venue,
                        event_date,
                        start_time,
                        end_time,
                        seat_limit,
                        price
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
            }

            $stmt->execute($values);

            $pdo->commit();

            set_flash(
                'success',
                $id > 0
                    ? 'Event updated successfully.'
                    : 'New event created successfully.'
            );

            redirect('events.php');

        } catch (Throwable $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($ex instanceof DomainException) {
                $errors[] = $ex->getMessage();
            } else {
                error_log($ex->getMessage());
                $errors[] = 'Unable to save event.';
            }
        }
    }
}

$pageTitle = $id > 0 ? 'Edit event' : 'Add event';

require __DIR__.'/../includes/header.php';

?>

<div class="content-container">

    <div class="page-heading">

        <a href="events.php" class="text-link">
            &larr; Back to events
        </a>

        <h1>
            <?= $id > 0 ? 'Edit event' : 'Add a new event' ?>
        </h1>

        <p>Enter the campus event details below.</p>

    </div>

    <div class="content-card">

        <?php foreach ($errors as $error): ?>

            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>

        <?php endforeach; ?>

        <form method="post">

            <input type="hidden"
                   name="csrf"
                   value="<?= e(csrf_token()) ?>">

            <div class="row g-3">

                <div class="col-md-8">

                    <label class="form-label">
                        Event title *
                    </label>

                    <input type="text"
                           class="form-control"
                           name="title"
                           maxlength="150"
                           required
                           value="<?= e($event['title']) ?>">

                </div>

                <div class="col-md-4">

                    <label class="form-label">
                        Category
                    </label>

                    <select class="form-select"
                            name="category"
                            required>

                        <?php foreach ($categories as $cat): ?>

                            <option value="<?= e($cat) ?>"
                                <?= $event['category'] === $cat
                                    ? 'selected' : '' ?>>

                                <?= e($cat) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-12">

                    <label class="form-label">
                        Description *
                    </label>

                    <textarea class="form-control"
                              name="description"
                              rows="4"
                              required><?= e($event['description']) ?></textarea>

                </div>

                <div class="col-md-6">

                    <label class="form-label">
                        Venue *
                    </label>

                    <input type="text"
                           class="form-control"
                           name="venue"
                           maxlength="100"
                           required
                           value="<?= e($event['venue']) ?>">

                </div>

                <div class="col-md-6">

                    <label class="form-label">
                        Event date *
                    </label>

                    <input type="date"
                           class="form-control"
                           name="event_date"
                           required
                           value="<?= e($event['event_date']) ?>">

                </div>

                <div class="col-md-4">

                    <label class="form-label">
                        Start time *
                    </label>

                    <input type="time"
                           class="form-control"
                           name="start_time"
                           required
                           value="<?= e(substr($event['start_time'], 0, 5)) ?>">

                </div>

                <div class="col-md-4">

                    <label class="form-label">
                        End time *
                    </label>

                    <input type="time"
                           class="form-control"
                           name="end_time"
                           required
                           value="<?= e(substr($event['end_time'], 0, 5)) ?>">

                </div>

                <div class="col-md-4">

                    <label class="form-label">
                        Seat limit *
                    </label>

                    <input type="number"
                           class="form-control"
                           name="seat_limit"
                           min="1"
                           required
                           value="<?= e($event['seat_limit']) ?>">

                </div>

                <div class="col-md-4">

                    <label class="form-label">
                        Price per seat (LKR)
                    </label>

                    <input type="number"
                           class="form-control"
                           name="price"
                           min="0"
                           step="0.01"
                           required
                           value="<?= e($event['price']) ?>">

                </div>

                <div class="col-12">

                    <button type="submit"
                            class="btn btn-primary">

                        <?= $id > 0
                            ? 'Save changes'
                            : 'Create event' ?>

                    </button>

                    <a href="events.php"
                       class="btn btn-soft">
                        Cancel
                    </a>

                </div>

            </div>

        </form>

    </div>

</div>

<?php require __DIR__.'/../includes/footer.php'; ?>
