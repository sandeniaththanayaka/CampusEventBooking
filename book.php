
<?php

require_once __DIR__ . '/includes/functions.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('events.php');
}

verify_csrf();

$eventId = (int)($_POST['event_id'] ?? 0);
$seats = (int)($_POST['seats'] ?? 0);

if ($eventId < 1 || $seats < 1) {
    set_flash('danger', 'Please select a valid event and seats.');
    redirect('events.php');
}

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT *
        FROM events
        WHERE event_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$eventId]);
    $event = $stmt->fetch();

    if (!$event) {
        throw new Exception('Event not found.');
    }

    $count = $pdo->prepare("
        SELECT COALESCE(SUM(seats), 0)
        FROM bookings
        WHERE event_id = ?
        AND status = 'confirmed'
    ");

    $count->execute([$eventId]);

    $taken = (int)$count->fetchColumn();
    $left = (int)$event['seat_limit'] - $taken;

    if ($left <= 0 || $seats > $left) {
        throw new Exception('Not enough seats available.');
    }

    if ($event['event_date'] < date('Y-m-d')) {
        throw new Exception('This event has already passed.');
    }

    $discount = 0;

    if ($seats >= 5) {
        $discount = 15;
    } elseif ($seats >= 3) {
        $discount = 10;
    }

    $unitPrice = (float)$event['price'];

    $subtotal = $unitPrice * $seats;

    $total = round(
        $subtotal * (1 - $discount / 100),
        2
    );

    $insert = $pdo->prepare("
        INSERT INTO bookings
        (user_id, event_id, seats, unit_price,
         discount_percent, total_amount, status)
        VALUES (?, ?, ?, ?, ?, ?, 'confirmed')
    ");

    $insert->execute([
        current_user()['user_id'],
        $eventId,
        $seats,
        $unitPrice,
        $discount,
        $total
    ]);

    $pdo->commit();

    set_flash('success', 'Your booking is confirmed!');

    redirect('my_bookings.php');

} catch (Throwable $ex) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    set_flash('danger', $ex->getMessage());

    redirect('event.php?id=' . $eventId);
}
