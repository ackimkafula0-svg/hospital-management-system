<?php

require_once __DIR__ . '/module-helpers.php';

// Only administrators can reset staff passwords
requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    hms_post_guard();

    $id = hms_id($_POST['user_id'] ?? null);

    $adminPassword = $_POST['admin_password'] ?? '';
    $password = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate submitted passwords
    if (
        !is_string($adminPassword) ||
        !is_string($password) ||
        !is_string($confirmPassword)
    ) {
        hms_fail("Invalid form data.");
    }

    if (
        strlen($password) < 12 ||
        strlen($password) > 72 ||
        strpos($password, chr(0)) !== false
    ) {
        hms_fail("Password must be between 12 and 72 bytes and contain no null characters.");
    }

    if ($password !== $confirmPassword) {
        hms_fail("Passwords do not match.");
    }

    // Verify the administrator's current password
    $stmt = $pdo->prepare(
        "SELECT password FROM users
         WHERE id = ?
         AND role = 'admin'
         AND is_active = 1"
    );

    $stmt->execute([$_SESSION['user_id']]);

    $adminHash = $stmt->fetchColumn();

    if (
        !$adminHash ||
        !password_verify($adminPassword, $adminHash)
    ) {
        hms_fail("Incorrect administrator password.", 403);
    }

    // Hash the new password
    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Update only doctor or receptionist accounts
    $stmt = $pdo->prepare(
        "UPDATE users
         SET password = ?
         WHERE id = ?
         AND role IN ('doctor', 'receptionist')"
    );

    $stmt->execute([$hashedPassword, $id]);

    if ($stmt->rowCount() !== 1) {
        hms_fail("Staff account not found.", 404);
    }

    hms_redirect(
        'users.php',
        'Staff password reset successfully!'
    );
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    hms_fail("Method not allowed.", 405);
}

// Retrieve staff accounts
$users = $pdo->query(
    "SELECT id, full_name, username, role
     FROM users
     WHERE role IN ('doctor', 'receptionist')
     ORDER BY full_name"
)->fetchAll();

$options = '<option value="">Select staff account</option>';

foreach ($users as $user) {

    $options .= hms_option(
        $user['id'],
        $user['full_name'] . ' (' .
        $user['username'] . ' - ' .
        $user['role'] . ')'
    );

}

hms_begin('Reset Staff Password');

hms_template('reset-password-form.html', [

    '{{CSRF}}' => hms_e($_SESSION['csrf_token']),

    '{{OPTIONS}}' => $options

]);

hms_end();