<?php

session_start();

require_once __DIR__ . '/db.php';

// Accept only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.html");
    exit;
}

// Retrieve submitted information
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validate the input
if (empty($username) || empty($password)) {
    exit("Please enter your username and password.");
}

// Find the user in the database
$sql = "SELECT * FROM users WHERE username = ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([$username]);

$user = $stmt->fetch();

// Verify credentials and account status
if (
    $user &&
    $user['is_active'] == 1 &&
    password_verify($password, $user['password'])
) {

    session_regenerate_id(true);

    // Store user information in the session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];

    // Create a security token
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // Redirect to dashboard
    header("Location: dashboard.php");
    exit;

} else {

    http_response_code(401);

    echo "Invalid username or password.";
    echo '<br><a href="../index.html">Try again</a>';

}