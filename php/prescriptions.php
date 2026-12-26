<?php

require_once __DIR__ . '/module-helpers.php';
requireRole(['admin', 'doctor']);

$isDoctor = hms_role() === 'doctor';
$doctorId = $isDoctor ? hms_doctor_id($pdo) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['doctor']);
    hms_post_guard();
    $appointmentId = hms_id($_POST['appointment_id'] ?? null);
    $medicine = hms_text('medicine_name', 150);
    $dosage = hms_text('dosage', 100);
    $frequency = hms_text('frequency', 100);
    $duration = hms_text('duration', 100);
    $instructions = hms_text('instructions', 4000, false);

    try {
        // The patient and doctor are derived from the appointment, not submitted by the browser.
        $stmt = $pdo->prepare("INSERT INTO prescriptions
            (appointment_id, medicine_name, dosage, frequency, duration, instructions)
            SELECT id, ?, ?, ?, ?, ? FROM appointments
            WHERE id = ? AND doctor_id = ? AND status = 'Completed'");
        $stmt->execute([$medicine, $dosage, $frequency, $duration, $instructions, $appointmentId, $doctorId]);
        if ($stmt->rowCount() !== 1) {
            hms_fail('Select one of your own completed appointments.', 403);
        }
    } catch (PDOException $e) {
        hms_db_error($e, 'Unable to record prescription.');
    }
    hms_redirect('prescriptions.php', 'Prescription recorded successfully.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    hms_fail('Method not allowed.', 405);
}

$search = hms_search();
$sql = "SELECT r.*, p.full_name AS patient_name, u.full_name AS doctor_name
    FROM prescriptions r
    INNER JOIN appointments a ON a.id = r.appointment_id
    INNER JOIN patients p ON p.id = a.patient_id
    INNER JOIN doctors d ON d.id = a.doctor_id
    INNER JOIN users u ON u.id = d.user_id
    WHERE (p.full_name LIKE ? OR r.medicine_name LIKE ?)";
$params = ['%' . $search . '%', '%' . $search . '%'];
if ($isDoctor) {
    $sql .= ' AND a.doctor_id = ?';
    $params[] = $doctorId;
}
$stmt = $pdo->prepare($sql . ' ORDER BY r.id DESC');
$stmt->execute($params);
$prescriptions = $stmt->fetchAll();

hms_begin($isDoctor ? 'My prescriptions' : 'Prescription records');
if ($isDoctor):
    $selected = isset($_GET['appointment']) ? hms_id($_GET['appointment']) : 0;
    $stmt = $pdo->prepare("SELECT a.id, a.appointment_date, p.full_name
        FROM appointments a INNER JOIN patients p ON p.id = a.patient_id
        WHERE a.doctor_id = ? AND a.status = 'Completed'
        ORDER BY a.appointment_date DESC, a.id DESC");
    $stmt->execute([$doctorId]);
    $completed = $stmt->fetchAll();
    if ($completed):
        $options = '<option value="">Select appointment</option>';
        foreach ($completed as $appointment) {
            $options .= hms_option($appointment['id'], '#' . $appointment['id'] . ' — ' .
                $appointment['full_name'] . ' (' . $appointment['appointment_date'] . ')',
                (int) $appointment['id'] === $selected);
        }
        hms_template('prescription-form.html', [
            '{{CSRF}}' => hms_e($_SESSION['csrf_token']),
            '{{APPOINTMENTS}}' => $options
        ]);
    else: ?>
        <div class="hms-panel">Complete one of your appointments before recording a prescription.</div>
    <?php endif;
endif; ?>

<form class="hms-search" method="GET" action="prescriptions.php">
    <label for="search">Search patient or medicine</label>
    <input id="search" name="search" maxlength="100" value="<?= hms_e($search) ?>">
    <button class="hms-button" type="submit">Search</button>
    <a href="prescriptions.php">Clear</a>
</form>
<div class="table-container">
    <h2>Recorded prescriptions</h2>
    <table class="data-table">
        <thead><tr><th>Appointment</th><th>Patient</th><th>Doctor</th><th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Instructions</th><th>Recorded</th></tr></thead>
        <tbody>
        <?php foreach ($prescriptions as $record): ?>
            <tr>
                <td><?= (int) $record['appointment_id'] ?></td>
                <?php foreach (['patient_name','doctor_name','medicine_name','dosage','frequency','duration','instructions','created_at'] as $key): ?>
                    <td><?= hms_e($record[$key]) ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (!$prescriptions): ?><tr><td colspan="9">No prescription records found.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php hms_end(); ?>
