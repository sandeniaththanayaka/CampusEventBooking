
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}

function is_logged_in(): bool {
    return !empty($_SESSION['user']);
}

function current_user(): array {
    return $_SESSION['user'] ?? [];
}

function is_admin(): bool {
    return is_logged_in() && current_user()['role'] === 'admin';
}

function require_login(): void {
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}

function require_admin(): void {
    require_login();

    if (!is_admin()) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function get_flash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function verify_csrf(): void {
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST' &&
        !hash_equals(
            $_SESSION['csrf'] ?? '',
            $_POST['csrf'] ?? ''
        )
    ) {
        http_response_code(419);
        exit('Your form session expired. Please go back and try again.');
    }
}

function get_events(PDO $pdo, bool $upcomingOnly = false): array {

    $sql = "SELECT e.*,
            (e.seat_limit - COALESCE(
                SUM(
                    CASE
                        WHEN b.status = 'confirmed' THEN b.seats
                        ELSE 0
                    END
                ), 0
            )) AS seats_left

            FROM events e

            LEFT JOIN bookings b
            ON b.event_id = e.event_id";

    if ($upcomingOnly) {
        $sql .= " WHERE e.event_date >= CURDATE()";
    }

    $sql .= " GROUP BY e.event_id
              ORDER BY e.event_date ASC, e.start_time ASC";

    return $pdo->query($sql)->fetchAll();
}

function render_event_card(array $event): void {

    $colors = ['lavender', 'peach', 'mint', 'blue'];

    $eventId = (int)$event['event_id'];

    $color = $colors[$eventId % count($colors)];

    $date = strtotime($event['event_date']);

    ?>

    <article class="event-card">

        <div class="event-cover <?= $color ?>">

            <span class="cover-decoration">
                <?= ['✿', '✦', '☼', '♡'][$eventId % 4] ?>
            </span>

            <span class="cover-category">
                <?= e($event['category']) ?>
            </span>

            <span class="cover-date">
                <?= date('d', $date) ?>
                <small><?= date('M', $date) ?></small>
            </span>

        </div>

        <div class="event-card-body">

            <div class="event-meta">

                <span>
                    <i class="bi bi-clock"></i>
                    <?= date('g:i A', strtotime($event['start_time'])) ?>
                </span>

                <span>
                    <i class="bi bi-geo-alt"></i>
                    <?= e($event['venue']) ?>
                </span>

            </div>

            <h3><?= e($event['title']) ?></h3>

            <p>
                <?= e(mb_strimwidth(
                    $event['description'] ?? '',
                    0,
                    105,
                    '…'
                )) ?>
            </p>

            <div class="event-card-bottom">

                <span class="seat-label">
                    <?= (int)$event['seats_left'] ?> seats left
                </span>

                <a
                    class="btn btn-outline-primary btn-sm"
                    href="event.php?id=<?= $eventId ?>"
                >
                    View event
                    <i class="bi bi-arrow-up-right"></i>
                </a>

            </div>

        </div>

    </article>

    <?php
}
