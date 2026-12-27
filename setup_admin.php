
<?php

// Allow execution through the terminal only.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/config/database.php';

// Check whether an admin already exists.
$check = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
);

if ($check->fetchColumn() > 0) {
    exit("An administrator account already exists.\n");
}

// Read administrator details.
$name = trim(readline("Enter admin name: "));
$email = strtolower(trim(readline("Enter admin email: ")));
$password = readline("Enter admin password: ");

// Validate input.
if (
    $name === '' ||
    strlen($name) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 100 ||
    strlen($password) < 8
) {
    exit("Invalid details. Please try again.\n");
}

// Check duplicate email.
$check = $pdo->prepare(
    "SELECT user_id FROM users WHERE email = ?"
);

$check->execute([$email]);

if ($check->fetch()) {
    exit("This email already exists.\n");
}

// Secure password hashing.
$hashedPassword = password_hash(
    $password,
    PASSWORD_DEFAULT
);

// Create administrator account.
$stmt = $pdo->prepare(
    "INSERT INTO users
    (full_name, email, password, role)
    VALUES (?, ?, ?, 'admin')"
);

$stmt->execute([
    $name,
    $email,
    $hashedPassword
]);

echo "\nAdmin account created successfully!\n";


