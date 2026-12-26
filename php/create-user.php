<?php

require_once __DIR__ . '/auth.php';

// Only administrators can register staff
requireRole(['admin']);

// Accept only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);
    exit("Method not allowed.");

}

// Verify CSRF token
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token'] ?? null) ||
    !hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token']
    )
) {

    http_response_code(403);
    exit("Invalid security token.");

}

// Validate input types
foreach (['full_name', 'username', 'password', 'role'] as $field) {

    if (!is_string($_POST[$field] ?? null)) {

        http_response_code(400);
        exit("Invalid form data.");

    }

}

// Retrieve form data
$fullName = trim($_POST['full_name']);
$username = trim($_POST['username']);
$password = $_POST['password'];
$role = $_POST['role'];

// Allowed staff roles
$allowedRoles = ['admin', 'receptionist', 'doctor'];

// Validate required fields
if ($fullName === '' || $username === '' || $password === '') {

    exit("All fields are required.");

}

// Validate field lengths
if (
    strlen($fullName) > 100 ||
    strlen($username) > 50
) {

    exit("Name or username is too long.");

}

// Validate password length
if (strlen($password) < 12 || strlen($password) > 72) {

    exit("Password must contain between 12 and 72 bytes.");

}

// Validate role
if (!in_array($role, $allowedRoles, true)) {

    exit("Invalid staff role.");

}

// Check whether username already exists
$stmt = $pdo->prepare(
    "SELECT id FROM users WHERE username = ?"
);

$stmt->execute([$username]);

if ($stmt->fetch()) {

    exit("Username already exists.");

}

// Hash the password
$hashedPassword = password_hash(
    $password,
    PASSWORD_DEFAULT
);

// Prepare registration query
$sql = "INSERT INTO users
        (full_name, username, password, role)
        VALUES (?, ?, ?, ?)";

try {

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $fullName,
        $username,
        $hashedPassword,
        $role
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit("Unable to register staff member.");

}

// Return to user management
header("Location: users.php?success=1");
exit;