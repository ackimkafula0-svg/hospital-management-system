<?php

require_once __DIR__ . '/module-helpers.php';
requireRole(['admin', 'receptionist', 'doctor']);

$canBook = hms_can_manage_patients();
$doctorId = hms_role() === 'doctor' ? hms_doctor_id($pdo) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    hms_post_guard();

    $action = hms_text('action', 20);

    try {

        if ($action === 'book') {

            requireRole(['admin', 'receptionist']);

            $patient = hms_id($_POST['patient_id'] ?? null);
            $doctor = hms_id($_POST['doctor_id'] ?? null);

            $date = hms_text('appointment_date', 10);
            $time = hms_text('appointment_time', 5);

            if (
                !hms_valid_date($date) ||
                !hms_valid_time($time) ||
                ($date . ' ' . $time) < date('Y-m-d H:i')
            ) {
                hms_fail(
                    'Choose a valid appointment date and time that is not in the past.'
                );
            }

            $stmt = $pdo->prepare(
                "INSERT INTO appointments
                (
                    patient_id,
                    doctor_id,
                    appointment_date,
                    appointment_time
                )
                SELECT p.id, d.id, ?, ?
                FROM patients p
                INNER JOIN doctors d ON d.id = ?
                INNER JOIN users u ON u.id = d.user_id
                WHERE p.id = ?
                AND u.role = 'doctor'
                AND u.is_active = 1"
            );

            $stmt->execute([
                $date,
                $time,
                $doctor,
                $patient
            ]);

            if ($stmt->rowCount() !== 1) {
                hms_fail(
                    'Choose an existing patient and an active doctor.'
                );
            }

            hms_redirect(
                'appointments.php',
                'Appointment booked successfully.'
            );

        }

        if ($action === 'status') {

            $id = hms_id($_POST['id'] ?? null);

            $status = hms_text('status', 10);

            $allowed = $canBook
                ? ['Completed', 'Cancelled']
                : ['Completed'];

            if (!in_array($status, $allowed, true)) {

                hms_fail(
                    'This status change is not allowed.',
                    403
                );

            }

            $sql = "UPDATE appointments
                    SET status = ?
                    WHERE id = ?
                    AND status = 'Scheduled'";

            $params = [$status, $id];

            // Prevent premature completion
            if ($status === 'Completed') {

                $sql .= " AND (
                    appointment_date < ?
                    OR (
                        appointment_date = ?
                        AND appointment_time <= ?
                    )
                )";

                $params[] = date('Y-m-d');
                $params[] = date('Y-m-d');
                $params[] = date('H:i:s');

            }

            // Doctors may update only their own appointments
            if (!$canBook) {

                $sql .= ' AND doctor_id = ?';

                $params[] = $doctorId;

            }

            $stmt = $pdo->prepare($sql);

            $stmt->execute($params);

            if ($stmt->rowCount() !== 1) {

                hms_fail(
                    'Appointment cannot be updated. It may be closed, outside your access, or scheduled for a future time.',
                    409
                );

            }

            hms_redirect(
                'appointments.php',
                'Appointment status updated.'
            );

        }

        hms_fail('Invalid action.');

    } catch (PDOException $e) {

        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {

            hms_fail(
                'This doctor already has a record for that time slot. Choose another time.',
                409
            );

        }

        hms_db_error($e, 'Unable to save appointment.');

    }

}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    hms_fail('Method not allowed.', 405);
}

$filter = $_GET['status'] ?? '';
if (!is_string($filter) || !in_array($filter, ['', 'Scheduled', 'Completed', 'Cancelled'], true)) {
    hms_fail('Invalid appointment filter.');
}

$sql = "SELECT a.*, p.full_name AS patient_name, u.full_name AS doctor_name
    FROM appointments a
    INNER JOIN patients p ON p.id = a.patient_id
    INNER JOIN doctors d ON d.id = a.doctor_id
    INNER JOIN users u ON u.id = d.user_id
    WHERE 1 = 1";
$params = [];
if (!$canBook) {
    $sql .= ' AND a.doctor_id = ?';
    $params[] = $doctorId;
}
if ($filter !== '') {
    $sql .= ' AND a.status = ?';
    $params[] = $filter;
}
$stmt = $pdo->prepare($sql . ' ORDER BY a.appointment_date DESC, a.appointment_time DESC');
$stmt->execute($params);
$appointments = $stmt->fetchAll();

hms_begin($canBook ? 'Appointment management' : 'My appointments');
if ($canBook):
    $patients = $pdo->query('SELECT id, full_name FROM patients ORDER BY full_name')->fetchAll();
    $doctors = $pdo->query("SELECT d.id, d.specialization, u.full_name FROM doctors d
        INNER JOIN users u ON d.user_id = u.id
        WHERE u.role = 'doctor' AND u.is_active = 1 ORDER BY u.full_name")->fetchAll();
    if ($patients && $doctors):
        $patientOptions = '<option value="">Select patient</option>';
        $doctorOptions = '<option value="">Select doctor</option>';
        foreach ($patients as $p) {
            $patientOptions .= hms_option($p['id'], $p['full_name'] . ' (#' . $p['id'] . ')');
        }
        foreach ($doctors as $d) {
            $doctorOptions .= hms_option($d['id'], $d['full_name'] . ' — ' . $d['specialization']);
        }
        hms_template('appointment-form.html', [
            '{{CSRF}}' => hms_e($_SESSION['csrf_token']),
            '{{PATIENTS}}' => $patientOptions,
            '{{DOCTORS}}' => $doctorOptions,
            '{{TODAY}}' => date('Y-m-d')
        ]);
    else: ?>
        <div class="hms-panel">Register at least one patient and an active doctor profile before booking.</div>
    <?php endif;
elseif ($doctorId === 0): ?>
    <div class="hms-panel">Ask an administrator to link a doctor profile to your staff account.</div>
<?php endif; ?>

<form class="hms-search" action="appointments.php" method="GET">
    <label for="status-filter">Filter by status</label>
    <select id="status-filter" name="status">
        <?php foreach ([''=>'All', 'Scheduled'=>'Scheduled', 'Completed'=>'Completed', 'Cancelled'=>'Cancelled'] as $value=>$label): ?>
            <option value="<?= hms_e($value) ?>" <?= $filter === $value ? 'selected' : '' ?>><?= hms_e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="hms-button" type="submit">Filter</button>
</form>
<div class="table-container">
    <h2>Appointments</h2>
    <table class="data-table">
        <thead><tr><th>ID</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($appointments as $appointment): ?>
            <tr>
                <td><?= (int) $appointment['id'] ?></td>
                <td><?= hms_e($appointment['patient_name']) ?></td>
                <td><?= hms_e($appointment['doctor_name']) ?></td>
                <td><?= hms_e($appointment['appointment_date']) ?></td>
                <td><?= hms_e(substr($appointment['appointment_time'], 0, 5)) ?></td>
                <td><span class="hms-status hms-<?= hms_e(strtolower($appointment['status'])) ?>"><?= hms_e($appointment['status']) ?></span></td>
                <td class="hms-actions">
                    <?php if ($appointment['status'] === 'Scheduled'): ?>
                        <form method="POST" action="appointments.php" data-confirm="Change this appointment's status?">
                            <input type="hidden" name="csrf_token" value="<?= hms_e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="id" value="<?= (int) $appointment['id'] ?>">
                            <select name="status" aria-label="New status" required>
                                <option value="">Select status</option>
                                <option value="Completed">Completed</option>
                                <?php if ($canBook): ?><option value="Cancelled">Cancelled</option><?php endif; ?>
                            </select>
                            <button type="submit" class="hms-button">Update</button>
                        </form>
                    <?php elseif (hms_role() === 'doctor' && $appointment['status'] === 'Completed'): ?>
                        <a class="hms-button" href="prescriptions.php?appointment=<?= (int) $appointment['id'] ?>">Record prescription</a>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$appointments): ?><tr><td colspan="7">No appointments to display.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php hms_end(); ?>
