<?php

require_once __DIR__ . '/module-helpers.php';
requireRole(['admin', 'receptionist', 'doctor']);

$isDoctor = hms_role() === 'doctor';
$doctorId = $isDoctor ? hms_doctor_id($pdo) : 0;

// Use the same local clock for booking and dashboard calculations.
$today = date('Y-m-d');
$now = date('H:i:s');
$future = "a.status = 'Scheduled' AND
    (a.appointment_date > ? OR (a.appointment_date = ? AND a.appointment_time >= ?))";
$futureParams = [$today, $today, $now];

$doctorCount = (int) $pdo->query('SELECT COUNT(*) FROM doctors')->fetchColumn();

if ($isDoctor) {
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT patient_id) FROM appointments
        WHERE doctor_id = ? AND status != 'Cancelled'");
    $stmt->execute([$doctorId]);
    $patientCount = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM prescriptions r
        INNER JOIN appointments a ON a.id = r.appointment_id WHERE a.doctor_id = ?");
    $stmt->execute([$doctorId]);
    $prescriptionCount = (int) $stmt->fetchColumn();
} else {
    $patientCount = (int) $pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn();
    $prescriptionCount = (int) $pdo->query('SELECT COUNT(*) FROM prescriptions')->fetchColumn();
}

$scope = $isDoctor ? ' AND a.doctor_id = ?' : '';
if ($isDoctor) {
    $futureParams[] = $doctorId;
}
$stmt = $pdo->prepare('SELECT COUNT(*) FROM appointments a WHERE ' . $future . $scope);
$stmt->execute($futureParams);
$upcomingCount = (int) $stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT a.appointment_date, a.appointment_time,
    p.full_name AS patient_name, u.full_name AS doctor_name
    FROM appointments a
    INNER JOIN patients p ON p.id = a.patient_id
    INNER JOIN doctors d ON d.id = a.doctor_id
    INNER JOIN users u ON u.id = d.user_id
    WHERE " . $future . $scope . ' ORDER BY a.appointment_date, a.appointment_time LIMIT 8');
$stmt->execute($futureParams);
$upcoming = $stmt->fetchAll();

hms_begin('Dashboard');
?>

<p class="hms-note">Welcome, <?= hms_e($_SESSION['full_name']) ?>.</p>

<?php if ($isDoctor && $doctorId === 0): ?>
    <div class="hms-error">Your doctor account is not linked to a profile yet. Contact the administrator.</div>
<?php endif; ?>

<div class="hms-stats">
    <a class="hms-stat" href="patients.php"><span><?= $isDoctor ? 'My patients' : 'Registered patients' ?></span><strong><?= $patientCount ?></strong></a>
    <a class="hms-stat" href="doctors.php"><span>Doctor profiles</span><strong><?= $doctorCount ?></strong></a>
    <a class="hms-stat" href="appointments.php?status=Scheduled"><span><?= $isDoctor ? 'My upcoming appointments' : 'Upcoming appointments' ?></span><strong><?= $upcomingCount ?></strong></a>
    <?php if (hms_role() === 'receptionist'): ?>
        <div class="hms-stat"><span>Prescriptions recorded</span><strong><?= $prescriptionCount ?></strong></div>
    <?php else: ?>
        <a class="hms-stat" href="prescriptions.php"><span><?= $isDoctor ? 'My prescriptions' : 'Prescriptions recorded' ?></span><strong><?= $prescriptionCount ?></strong></a>
    <?php endif; ?>
</div>

<section class="hms-panel">
    <h2>Quick actions</h2>
    <div class="hms-actions">
        <?php if (hms_can_manage_patients()): ?>
            <a class="hms-button" href="patients.php">Register patient</a>
            <a class="hms-button" href="appointments.php">Book appointment</a>
        <?php endif; ?>
        <?php if (hms_role() === 'admin'): ?>
            <a class="hms-button" href="users.php">Manage Users</a>
            <a class="hms-button" href="doctors.php">Manage Doctors</a>
        <?php elseif ($isDoctor): ?>
            <a class="hms-button" href="appointments.php">My appointments</a>
            <a class="hms-button" href="prescriptions.php">Record prescription</a>
        <?php endif; ?>
    </div>
</section>

<div class="table-container">
    <h2>Upcoming appointments</h2>
    <table class="data-table">
        <thead><tr><th>Date</th><th>Time</th><th>Patient</th><th>Doctor</th></tr></thead>
        <tbody>
        <?php foreach ($upcoming as $a): ?>
            <tr>
                <td><?= hms_e($a['appointment_date']) ?></td>
                <td><?= hms_e(substr($a['appointment_time'], 0, 5)) ?></td>
                <td><?= hms_e($a['patient_name']) ?></td>
                <td><?= hms_e($a['doctor_name']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$upcoming): ?><tr><td colspan="4">No upcoming appointments.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php hms_end(); ?>
