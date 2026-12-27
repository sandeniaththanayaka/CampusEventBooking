
<?php

require_once __DIR__.'/includes/functions.php';

require_login();

// Only students can make bookings.
if ((current_user()['role'] ?? '') !== 'student') {

    http_response_code(403);

    exit('Only student accounts can make bookings.');
}

// Allow POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    redirect('events.php');
}

verify_csrf();

// Validate booking inputs.
$eventId = filter_var(
    $_POST['event_id'] ?? '',
    FILTER_VALIDATE_INT
);

$seats = filter_var(
    $_POST['seats'] ?? '',
    FILTER_VALIDATE_INT
);

if (
    $eventId === false ||
    $seats === false ||
    $eventId < 1 ||
    $seats < 1
) {

    set_flash(
        'danger',
        'Please select a valid event and number of seats.'
    );

    redirect('events.php');
}

try {

    // Start database transaction.
    $pdo->beginTransaction();

    // Lock selected event.
    $stmt = $pdo->prepare(
        "SELECT * FROM events
         WHERE event_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$eventId]);

    $event = $stmt->fetch();

    if (!$event) {

        throw new DomainException(
            'Event not found.'
        );
    }

    // Check event start time.
    $timezone = new DateTimeZone('Asia/Colombo');

    $eventStart = new DateTimeImmutable(
        $event['event_date'].' '.$event['start_time'],
        $timezone
    );

    $now = new DateTimeImmutable('now', $timezone);

    if ($eventStart <= $now) {

        throw new DomainException(
            'Booking is closed for this event.'
        );
    }

    // Calculate already booked seats.
    $count = $pdo->prepare(
        "SELECT COALESCE(SUM(seats), 0)
         FROM bookings
         WHERE event_id = ?
         AND status = 'confirmed'"
    );

    $count->execute([$eventId]);

    $taken = (int)$count->fetchColumn();

    // Calculate available seats.
    $left = (int)$event['seat_limit'] - $taken;

    // Prevent sold-out event bookings.
    if ($left <= 0) {

        throw new DomainException(
            'This event is sold out.'
        );
    }

    // Prevent overbooking.
    if ($seats > $left) {

        throw new DomainException(
            'Only '.$left.' seats are available.'
        );
    }

    // Calculate group discount.
    $discount = 0;

    if ($seats >= 5) {

        $discount = 15;

    } elseif ($seats >= 3) {

        $discount = 10;
    }

    // Calculate total booking amount.
    $unitPrice = (float)$event['price'];

    $subtotal = $unitPrice * $seats;

    $total = round(
        $subtotal * (1 - $discount / 100),
        2
    );

    if ($unitPrice < 0 || $total > 99999999.99) {

        throw new DomainException(
            'Invalid booking amount.'
        );
    }

    // Save booking.
    $insert = $pdo->prepare(
        "INSERT INTO bookings
        (
            user_id,
            event_id,
            seats,
            unit_price,
            discount_percent,
            total_amount,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, 'confirmed')"
    );

    $insert->execute([

        current_user()['user_id'],

        $eventId,

        $seats,

        $unitPrice,

        $discount,

        $total

    ]);

    // Complete transaction.
    $pdo->commit();

    set_flash(
        'success',
        'Your booking is confirmed!'
    );

    redirect('my_bookings.php');

} catch (Throwable $ex) {

    // Cancel transaction if an error occurs.
    if ($pdo->inTransaction()) {

        $pdo->rollBack();
    }

    if ($ex instanceof DomainException) {

        set_flash(
            'danger',
            $ex->getMessage()
        );

    } else {

        error_log($ex->getMessage());

        set_flash(
            'danger',
            'Unable to complete your booking.'
        );
    }

    redirect('event.php?id='.$eventId);
}
