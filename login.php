
<?php

require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("
        SELECT *
        FROM users
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->execute([$email]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'user_id'   => (int)$user['user_id'],
            'full_name' => $user['full_name'],
            'student_id'=> $user['student_id'],
            'email'     => $user['email'],
            'role'      => $user['role']
        ];

        if ($user['role'] === 'admin') {
            redirect('admin/dashboard.php');
        } else {
            redirect('my_bookings.php');
        }

    } else {

        $error = 'Email or password is incorrect.';

    }
}

$pageTitle = 'Log in';

require __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">

    <div class="auth-card">

        <span class="eyebrow">YOUR CAMPUS AWAITS</span>

        <h1>Welcome back! ✨</h1>

        <p>Log in to pick up where the fun begins.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrf_token()) ?>"
            >

            <div class="mb-3">

                <label class="form-label">Email address</label>

                <input
                    class="form-control"
                    type="email"
                    name="email"
                    required
                    placeholder="you@example.com"
                >

            </div>

            <div class="mb-4">

                <label class="form-label">Password</label>

                <input
                    class="form-control"
                    type="password"
                    name="password"
                    required
                    placeholder="Your password"
                >

            </div>

            <button class="btn btn-primary w-100">
                Log in
                <i class="bi bi-arrow-right"></i>
            </button>

        </form>

        <div class="auth-foot">
            New around here?
            <a href="register.php">Create an account</a>
        </div>

    </div>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
