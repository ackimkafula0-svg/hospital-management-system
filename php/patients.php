<?php

require_once __DIR__ . '/module-helpers.php';
requireRole(['admin', 'receptionist', 'doctor']);

$canManage = hms_can_manage_patients();
$doctorId = hms_role() === 'doctor' ? hms_doctor_id($pdo) : 0;

// Doctors may only access patients linked to their own non-cancelled appointments.
$scope = $canManage ? '' : " AND EXISTS (
    SELECT 1 FROM appointments a WHERE a.patient_id = p.id
    AND a.doctor_id = ? AND a.status != 'Cancelled'
)";
$scopeParams = $canManage ? [] : [$doctorId];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['admin', 'receptionist']);
    hms_post_guard();
    $id = ($_POST['id'] ?? '') === '' ? null : hms_id($_POST['id']);
    $name = hms_text('full_name', 100);
    $dob = hms_text('date_of_birth', 10);
    $gender = hms_text('gender', 10);
    $phone = hms_text('phone', 20, false);
    $address = hms_text('address', 255, false);

    if (!hms_valid_date($dob) || $dob > date('Y-m-d')) {
        hms_fail('Enter a valid birth date that is not in the future.');
    }
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        hms_fail('Select a valid gender.');
    }

    try {
        if ($id === null) {
            $stmt = $pdo->prepare("INSERT INTO patients
                (full_name, date_of_birth, gender, phone, address) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $dob, $gender, $phone, $address]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM patients WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                hms_fail('Patient not found.', 404);
            }
            $stmt = $pdo->prepare("UPDATE patients SET full_name = ?, date_of_birth = ?,
                gender = ?, phone = ?, address = ? WHERE id = ?");
            $stmt->execute([$name, $dob, $gender, $phone, $address, $id]);
        }
    } catch (PDOException $e) {
        hms_db_error($e);
    }
    hms_redirect('patients.php', $id === null ? 'Patient registered.' : 'Patient updated.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    hms_fail('Method not allowed.', 405);
}

$record = null;
$editing = isset($_GET['edit']);
$viewing = isset($_GET['view']);
if ($editing || $viewing) {
    if ($editing) {
        requireRole(['admin', 'receptionist']);
    }
    $id = hms_id($editing ? $_GET['edit'] : $_GET['view']);
    $stmt = $pdo->prepare("SELECT p.* FROM patients p WHERE p.id = ?" . $scope);
    $stmt->execute(array_merge([$id], $scopeParams));
    $record = $stmt->fetch();
    if (!$record) {
        hms_fail('Patient not found or not available to your account.', 404);
    }
}

$search = hms_search();
$stmt = $pdo->prepare("SELECT p.* FROM patients p WHERE
    (p.full_name LIKE ? OR p.phone LIKE ?)" . $scope . " ORDER BY p.full_name, p.id");
$stmt->execute(array_merge(['%' . $search . '%', '%' . $search . '%'], $scopeParams));
$patients = $stmt->fetchAll();

hms_begin('Patient management');
?>

<?php if ($viewing && $record && !$editing): ?>
    <section class="hms-panel">
        <h2><?= hms_e($record['full_name']) ?></h2>
        <dl class="hms-details">
            <?php foreach (['id'=>'Patient ID', 'date_of_birth'=>'Date of birth', 'gender'=>'Gender',
                'phone'=>'Phone', 'address'=>'Address', 'created_at'=>'Registered'] as $key => $label): ?>
                <dt><?= hms_e($label) ?></dt><dd><?= hms_e($record[$key]) ?></dd>
            <?php endforeach; ?>
        </dl>
        <a class="hms-button" href="patients.php">Back to list</a>
        <?php if ($canManage): ?>
            <a class="edit-btn" href="patients.php?edit=<?= (int) $record['id'] ?>">Edit patient</a>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($canManage && (!$viewing || $editing)):
    $p = $editing ? $record : [];
    hms_template('patient-form.html', [
        '{{TITLE}}' => $editing ? 'Edit patient' : 'Register patient',
        '{{CSRF}}' => hms_e($_SESSION['csrf_token']),
        '{{ID}}' => hms_e($p['id'] ?? ''),
        '{{NAME}}' => hms_e($p['full_name'] ?? ''),
        '{{DOB}}' => hms_e($p['date_of_birth'] ?? ''),
        '{{TODAY}}' => date('Y-m-d'),
        '{{MALE}}' => ($p['gender'] ?? '') === 'Male' ? 'selected' : '',
        '{{FEMALE}}' => ($p['gender'] ?? '') === 'Female' ? 'selected' : '',
        '{{OTHER}}' => ($p['gender'] ?? '') === 'Other' ? 'selected' : '',
        '{{PHONE}}' => hms_e($p['phone'] ?? ''),
        '{{ADDRESS}}' => hms_e($p['address'] ?? '')
    ]);
endif; ?>

<form class="hms-search" method="GET" action="patients.php">
    <label for="search">Search by name or phone</label>
    <input id="search" name="search" value="<?= hms_e($search) ?>" maxlength="100">
    <button type="submit" class="hms-button">Search</button>
    <a href="patients.php">Clear</a>
</form>
<div class="table-container">
    <h2><?= $canManage ? 'Registered patients' : 'My patients' ?></h2>
    <table class="data-table">
        <thead><tr><th>ID</th><th>Full name</th><th>Date of birth</th><th>Gender</th><th>Phone</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($patients as $patient): ?>
            <tr>
                <td><?= (int) $patient['id'] ?></td>
                <td><?= hms_e($patient['full_name']) ?></td>
                <td><?= hms_e($patient['date_of_birth']) ?></td>
                <td><?= hms_e($patient['gender']) ?></td>
                <td><?= hms_e($patient['phone']) ?></td>
                <td class="hms-actions">
                    <a class="hms-button" href="patients.php?view=<?= (int) $patient['id'] ?>">View</a>
                    <?php if ($canManage): ?>
                        <a class="edit-btn" href="patients.php?edit=<?= (int) $patient['id'] ?>">Edit</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$patients): ?><tr><td colspan="6">No matching patients.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php hms_end(); ?>
