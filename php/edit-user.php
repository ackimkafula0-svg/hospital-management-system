<?php

require_once __DIR__ . '/auth.php';

requireRole(['admin']);

// Determine the request method
$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET' && $method !== 'POST') {
    http_response_code(405);
    exit("Method not allowed.");
}

// Retrieve and validate the user ID
$id = filter_var(
    $method === 'POST'
        ? ($_POST['id'] ?? null)
        : ($_GET['id'] ?? null),
    FILTER_VALIDATE_INT
);

if ($id === false || $id < 1) {
    http_response_code(400);
    exit("Invalid user ID.");
}

// Retrieve the existing user
$stmt = $pdo->prepare(
    "SELECT id, full_name, username, role
     FROM users WHERE id = ?"
);

$stmt->execute([$id]);

$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    exit("User not found.");
}

// Process submitted changes
if ($method === 'POST') {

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
    foreach (['full_name', 'username', 'role'] as $field) {

        if (!is_string($_POST[$field] ?? null)) {
            exit("Invalid form data.");
        }

    }

    // Retrieve submitted values
    $fullName = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $role = $_POST['role'];

    $allowedRoles = [
        'admin',
        'receptionist',
        'doctor'
    ];

    // Validate information
    if ($fullName === '' || $username === '') {
        exit("All fields are required.");
    }

    if (
        strlen($fullName) > 100 ||
        strlen($username) > 50
    ) {
        exit("Name or username is too long.");
    }

    if (!in_array($role, $allowedRoles, true)) {
        exit("Invalid staff role.");
    }

    // Protect administrator roles
    if ($user['role'] === 'admin' && $role !== 'admin') {
        exit("Administrator roles cannot be changed.");
    }

    // HMS LINKED DOCTOR ROLE GUARD
    if ($role !== 'doctor') {
        $profileCheck = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
        $profileCheck->execute([$id]);
        if ($profileCheck->fetch()) {
            exit("A staff account with a linked doctor profile must retain the doctor role.");
        }
    }

    // Check for duplicate usernames
    $stmt = $pdo->prepare(
        "SELECT id FROM users
         WHERE username = ? AND id != ?"
    );

    $stmt->execute([$username, $id]);

    if ($stmt->fetch()) {
        exit("Username already exists.");
    }

    // Update the user
    $sql = "UPDATE users
            SET full_name = ?,
                username = ?,
                role = ?
            WHERE id = ?";

    try {

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $fullName,
            $username,
            $role,
            $id
        ]);

    } catch (PDOException $e) {

        error_log($e->getMessage());

        http_response_code(500);
        exit("Unable to update staff account.");

    }

    $_SESSION['success_message'] =
        "Staff information updated successfully!";

    header("Location: users.php");
    exit;

}

// Load HTML template
$template = file_get_contents(
    __DIR__ . '/../html/edit-user-form.html'
);

// Prepare template values
$replacements = [

    '{{ID}}' => (int) $user['id'],

    '{{FULL_NAME}}' =>
        htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8'),

    '{{USERNAME}}' =>
        htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'),

    '{{CSRF_TOKEN}}' =>
        htmlspecialchars($_SESSION['csrf_token']),

    '{{ADMIN_SELECTED}}' =>
        $user['role'] === 'admin' ? 'selected' : '',

    '{{RECEPTIONIST_SELECTED}}' =>
        $user['role'] === 'receptionist' ? 'selected' : '',

    '{{DOCTOR_SELECTED}}' =>
        $user['role'] === 'doctor' ? 'selected' : ''

];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>HMS | Edit User</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

    <header class="dashboard-header">

        <h2>Edit Staff Account</h2>

        <a href="users.php" class="nav-btn">
            Back to Users
        </a>

    </header>

    <main class="dashboard-content">

        <?= strtr($template, $replacements) ?>

    </main>

</body>

</html>