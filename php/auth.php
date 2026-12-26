<?php

session_start();

require_once __DIR__ . '/db.php';

// Prevent protected pages from being cached
header("Cache-Control: no-store");

// Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.html");
    exit;
}

// Verify that the account is still active
$stmt = $pdo->prepare(
    "SELECT full_name, username, role, is_active
     FROM users WHERE id = ?"
);

$stmt->execute([$_SESSION['user_id']]);

$currentUser = $stmt->fetch();

if (!$currentUser || $currentUser['is_active'] != 1) {
    $_SESSION = [];
    session_destroy();

    header("Location: ../index.html");
    exit;
}

// Refresh session information
$_SESSION['role'] = $currentUser['role'];
$_SESSION['full_name'] = $currentUser['full_name'];
$_SESSION['username'] = $currentUser['username'];

// Function for checking user roles
function requireRole($allowedRoles) {

    if (!in_array($_SESSION['role'], $allowedRoles, true)) {

        http_response_code(403);

        require __DIR__ . '/../html/access-denied.html';

        exit;

    }

}