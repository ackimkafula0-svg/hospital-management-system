<?php

require_once __DIR__ . '/auth.php';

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

// Validate user ID
$id = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    exit("Invalid user ID.");
}

// Prevent self-deactivation
if ($id === (int) $_SESSION['user_id']) {
    exit("You cannot deactivate your own account.");
}

// Find the user
$stmt = $pdo->prepare(
    "SELECT id, role, is_active
     FROM users WHERE id = ?"
);

$stmt->execute([$id]);

$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    exit("User not found.");
}

// Protect administrator accounts
if ($user['role'] === 'admin') {
    exit("Administrator accounts cannot be deactivated.");
}

// Toggle account status
$newStatus = $user['is_active'] == 1 ? 0 : 1;

$stmt = $pdo->prepare(
    "UPDATE users
     SET is_active = ?
     WHERE id = ? AND role != 'admin'"
);

$stmt->execute([$newStatus, $id]);

$_SESSION['success_message'] = $stmt->rowCount() === 1
    ? "Account status updated successfully!"
    : "Account status was not changed.";

header("Location: users.php");
exit;