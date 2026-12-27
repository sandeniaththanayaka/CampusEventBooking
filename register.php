
<?php

require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $student_no = trim($_POST['student_no'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Validate name
    if ($name === '') {
        $errors[] = 'Please enter your full name.';
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Validate password
    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    // Check duplicate email
    if (!$errors) {

        $check = $pdo->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->execute([$email]);

        if ($check->fetch()) {
            $errors[] = 'This email is already registered.';
        }
    }

    // Check duplicate student ID
    if (!$errors && $student_no !== '') {

        $check = $pdo->prepare(
            "SELECT user_id FROM users WHERE student_id = ?"
        );

        $check->execute([$student_no]);

        if ($check->fetch()) {
            $errors[] = 'This student ID is already registered.';
        }
    }

    // Insert new student
    if (!$errors) {

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $stmt = $pdo->prepare("
            INSERT INTO users
            (full_name, student_id, email, password, role)
            VALUES (?, ?, ?, ?, 'student')
        ");

        $stmt->execute([
            $name,
            $student_no !== '' ? $student_no : null,
            $email,
            $hashedPassword
        ]);

        set_flash(
            'success',
            'Your account is ready! Please log in.'
        );

        redirect('login.php');
    }
}

$pageTitle = 'Create your account';

require __DIR__ . '/includes/header.php';

?>

<div class="auth-wrap">

    <div class="auth-card">

        <span class="eyebrow">
            WELCOME TO THE COMMUNITY
        </span>

        <h1>
            Let's get you in!
            <span style="color:#e58ab0">♡</span>
        </h1>

        <p>
            Create your student account to start booking.
        </p>

        <?php foreach ($errors as $err): ?>

            <div class="alert alert-danger py-2">
                <?= e($err) ?>
            </div>

        <?php endforeach; ?>

        <form method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrf_token()) ?>"
            >

            <div class="mb-3">

                <label class="form-label">
                    Full name
                </label>

                <input
                    class="form-control"
                    name="name"
                    required
                    value="<?= e($_POST['name'] ?? '') ?>"
                    placeholder="Your full name"
                >

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Email address
                </label>

                <input
                    class="form-control"
                    type="email"
                    name="email"
                    required
                    value="<?= e($_POST['email'] ?? '') ?>"
                    placeholder="you@example.com"
                >

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Student number
                    <span class="muted">(optional)</span>
                </label>

                <input
                    class="form-control"
                    name="student_no"
                    value="<?= e($_POST['student_no'] ?? '') ?>"
                    placeholder="Your student ID"
                >

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Password
                </label>

                <input
                    class="form-control"
                    type="password"
                    name="password"
                    minlength="8"
                    required
                    placeholder="At least 8 characters"
                >

            </div>

            <div class="mb-4">

                <label class="form-label">
                    Confirm password
                </label>

                <input
                    class="form-control"
                    type="password"
                    name="confirm_password"
                    required
                    placeholder="Enter password again"
                >

            </div>

            <button class="btn btn-primary w-100">

                Create account
                <i class="bi bi-arrow-right"></i>

            </button>

        </form>

        <div class="auth-foot">

            Already have an account?
            <a href="login.php">Log in</a>

        </div>

    </div>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
