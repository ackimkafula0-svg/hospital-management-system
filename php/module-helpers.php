<?php

// Shared presentation and validation functions for the management modules.
require_once __DIR__ . '/auth.php';

date_default_timezone_set('Africa/Lusaka');

function hms_e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function hms_role() {
    return $_SESSION['role'];
}

function hms_can_manage_patients() {
    return in_array(hms_role(), ['admin', 'receptionist'], true);
}

function hms_doctor_id($pdo) {
    $stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return (int) $stmt->fetchColumn();
}

function hms_begin($title) {
    $links = [
        'dashboard.php' => 'Dashboard',
        'patients.php' => 'Patients',
        'doctors.php' => 'Doctors',
        'appointments.php' => 'Appointments'
    ];
    if (hms_role() !== 'receptionist') {
        $links['prescriptions.php'] = 'Prescriptions';
    }
    if (hms_role() === 'admin') {
        $links['users.php'] = 'Staff accounts';
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>HMS | <?= hms_e($title) ?></title>
        <link rel="stylesheet" href="../css/style.css">
        <link rel="stylesheet" href="../css/modules.css">
    </head>
    <body class="hms">
        <header class="hms-top">
            <a class="hms-brand" href="dashboard.php">+ HMS</a>
            <div class="hms-account">
                <span><?= hms_e($_SESSION['full_name']) ?> · <?= hms_e(ucfirst(hms_role())) ?></span>
                <form action="logout.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= hms_e($_SESSION['csrf_token']) ?>">
                    <button class="logout-btn" type="submit">Logout</button>
                </form>
            </div>
        </header>
        <nav class="hms-nav" aria-label="Main navigation">
            <?php foreach ($links as $file => $label): ?>
                <a href="<?= hms_e($file) ?>" <?= basename($_SERVER['SCRIPT_NAME']) === $file ? 'aria-current="page"' : '' ?>>
                    <?= hms_e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <main class="hms-main">
            <h1><?= hms_e($title) ?></h1>
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="success-message" role="status"><?= hms_e($_SESSION['success_message']) ?></div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
    <?php
}

function hms_end() {
    ?>
        </main>
        <script src="../js/modules.js"></script>
    </body>
    </html>
    <?php
}

function hms_fail($message, $status = 400) {
    http_response_code($status);
    hms_begin('Unable to complete request');
    echo '<div class="hms-error" role="alert">' . hms_e($message) . '</div>';
    echo '<p><a class="hms-button" href="dashboard.php">Return to dashboard</a></p>';
    hms_end();
    exit;
}

function hms_post_guard() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        hms_fail('Method not allowed.', 405);
    }
    if (!isset($_SESSION['csrf_token']) ||
        !is_string($_POST['csrf_token'] ?? null) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        hms_fail('Invalid security token. Reload the form and try again.', 403);
    }
}

function hms_id($value) {
    $id = filter_var($value, FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        hms_fail('Invalid record ID.');
    }
    return $id;
}

function hms_text($key, $max, $required = true) {
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        hms_fail('Invalid form data.');
    }
    $value = trim($value);
    if (($required && $value === '') || strlen($value) > $max || strpos($value, chr(0)) !== false) {
        hms_fail('Invalid or missing ' . str_replace('_', ' ', $key) . '.');
    }
    return $value;
}

function hms_valid_date($value) {
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}

function hms_valid_time($value) {
    $time = DateTime::createFromFormat('!H:i', $value);
    return $time && $time->format('H:i') === $value;
}

function hms_redirect($page, $message) {
    $_SESSION['success_message'] = $message;
    header('Location: ' . $page, true, 303);
    exit;
}

function hms_template($filename, $values) {
    $template = file_get_contents(__DIR__ . '/../html/' . $filename);
    if ($template === false) {
        hms_fail('The form template could not be loaded.', 500);
    }
    echo strtr($template, $values);
}

function hms_db_error($e, $message = 'The record could not be saved.') {
    error_log($e->getMessage());
    hms_fail($message, 500);
}

function hms_option($id, $label, $selected = false) {
    return '<option value="' . (int) $id . '"' . ($selected ? ' selected' : '') . '>'
        . hms_e($label) . '</option>';
}

function hms_search() {
    $search = $_GET['search'] ?? '';
    if (!is_string($search) || strlen($search) > 100) {
        hms_fail('Invalid search value.');
    }
    return trim($search);
}
