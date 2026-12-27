
<?php

require_once __DIR__.'/includes/functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];

$name = '';
$email = '';
$student_no = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $student_no = trim($_POST['student_no'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Validate full name.
    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Please enter a valid full name.';
    }

    // Validate email.
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 100
    ) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Validate student number.
    if (mb_strlen($student_no) > 20) {
        $errors[] = 'Student number is too long.';
    }

    // Validate password.
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Password must contain between 8 and 72 bytes.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    // Check duplicate email.
    if (empty($errors)) {

        $check = $pdo->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->execute([$email]);

        if ($check->fetch()) {
            $errors[] = 'This email is already registered.';
        }
    }

    // Check duplicate student ID.
    if (empty($errors) && $student_no !== '') {

        $check = $pdo->prepare(
            "SELECT user_id FROM users WHERE student_id = ?"
        );

        $check->execute([$student_no]);

        if ($check->fetch()) {
            $errors[] = 'This student ID is already registered.';
        }
    }

    // Create student account.
    if (empty($errors)) {

        try {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare(
                "INSERT INTO users
                (full_name, student_id, email, password, role)
                VALUES (?, ?, ?, ?, 'student')"
            );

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

        } catch (PDOException $ex) {

            if ($ex->getCode() === '23000') {
                $errors[] = 'Email or student ID already exists.';
            } else {
                error_log($ex->getMessage());
                $errors[] = 'Unable to create account.';
            }

        } catch (ValueError $ex) {

            $errors[] = 'Please enter a valid password.';
        }
    }
}

$pageTitle = 'Create your account';

require __DIR__.'/includes/header.php';

?>

<div class="auth-wrap">

    <div class="auth-card">

        <span class="eyebrow">
            WELCOME TO THE COMMUNITY
        </span>

        <h1>
            Let's get you in!
            <span style="color:#e58ab0">&#9825;</span>
        </h1>

        <p>
            Create your student account to start booking.
        </p>

        <?php foreach ($errors as $error): ?>

            <div class="alert alert-danger py-2">
                <?= e($error) ?>
            </div>

        <?php endforeach; ?>

        <form method="post" id="registerForm">

            <input type="hidden"
                   name="csrf"
                   value="<?= e(csrf_token()) ?>">

            <div class="mb-3">

                <label class="form-label">Full name</label>

                <input class="form-control"
                       name="name"
                       maxlength="100"
                       required
                       value="<?= e($name) ?>"
                       placeholder="Your full name">

            </div>

            <div class="mb-3">

                <label class="form-label">Email address</label>

                <input class="form-control"
                       type="email"
                       name="email"
                       maxlength="100"
                       required
                       value="<?= e($email) ?>"
                       placeholder="you@example.com">

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Student number
                    <span class="muted">(optional)</span>
                </label>

                <input class="form-control"
                       name="student_no"
                       maxlength="20"
                       value="<?= e($student_no) ?>"
                       placeholder="Your student ID">

            </div>

            <div class="mb-3">

                <label class="form-label">Password</label>

                <input class="form-control"
                       type="password"
                       id="password"
                       name="password"
                       minlength="8"
                       maxlength="72"
                       autocomplete="new-password"
                       required
                       placeholder="At least 8 characters">

            </div>

            <div class="mb-4">

                <label class="form-label">
                    Confirm password
                </label>

                <input class="form-control"
                       type="password"
                       id="confirm_password"
                       name="confirm_password"
                       autocomplete="new-password"
                       required
                       placeholder="Enter password again">

                <small id="passwordError"
                       class="text-danger">
                </small>

            </div>

            <button type="submit"
                    class="btn btn-primary w-100">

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

<script>

const form = document.getElementById('registerForm');
const password = document.getElementById('password');
const confirmPassword =
    document.getElementById('confirm_password');

const passwordError =
    document.getElementById('passwordError');

// JavaScript form validation.
form.addEventListener('submit', function(event) {

    if (password.value !== confirmPassword.value) {

        event.preventDefault();

        passwordError.textContent =
            'Passwords do not match.';

        confirmPassword.focus();

    } else {

        passwordError.textContent = '';
    }

});

confirmPassword.addEventListener('input', function() {

    passwordError.textContent = '';

});

</script>

<?php require __DIR__.'/includes/footer.php'; ?>
