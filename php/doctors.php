<?php

require_once __DIR__ . '/module-helpers.php';
requireRole(['admin', 'receptionist', 'doctor']);
$isAdmin = hms_role() === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['admin']);
    hms_post_guard();
    $action = hms_text('action', 20);
    try {
        if ($action === 'toggle') {
            $id = hms_id($_POST['id'] ?? null);
            $status = hms_text('status', 1);
            if (!in_array($status, ['0', '1'], true)) {
                hms_fail('Invalid status.');
            }
            // Only linked doctor accounts can be changed by this operation.
            $stmt = $pdo->prepare("UPDATE users u INNER JOIN doctors d ON d.user_id = u.id
                SET u.is_active = ? WHERE d.id = ? AND u.role = 'doctor'");
            $stmt->execute([(int) $status, $id]);
            hms_redirect('doctors.php', 'Doctor account status updated.');
        }
        if ($action !== 'save') {
            hms_fail('Invalid action.');
        }
        $id = ($_POST['id'] ?? '') === '' ? null : hms_id($_POST['id']);
        $specialization = hms_text('specialization', 100);
        $phone = hms_text('phone', 20, false);
        if ($id === null) {
            $userId = hms_id($_POST['user_id'] ?? null);
            // INSERT ... SELECT ensures that the linked account actually has the doctor role.
            $stmt = $pdo->prepare("INSERT INTO doctors (user_id, specialization, phone)
                SELECT id, ?, ? FROM users WHERE id = ? AND role = 'doctor' AND is_active = 1");
            $stmt->execute([$specialization, $phone, $userId]);
            if ($stmt->rowCount() !== 1) {
                hms_fail('Select an active doctor account.');
            }
        } else {
            $stmt = $pdo->prepare("SELECT id FROM doctors WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                hms_fail('Doctor not found.', 404);
            }
            $stmt = $pdo->prepare("UPDATE doctors SET specialization = ?, phone = ? WHERE id = ?");
            $stmt->execute([$specialization, $phone, $id]);
        }
    } catch (PDOException $e) {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            hms_fail('That staff account already has a doctor profile.', 409);
        }
        hms_db_error($e);
    }
    hms_redirect('doctors.php', $id === null ? 'Doctor profile registered.' : 'Doctor profile updated.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    hms_fail('Method not allowed.', 405);
}

$edit = null;
if (isset($_GET['edit'])) {
    requireRole(['admin']);
    $stmt = $pdo->prepare("SELECT d.*, u.full_name FROM doctors d
        INNER JOIN users u ON u.id = d.user_id WHERE d.id = ?");
    $stmt->execute([hms_id($_GET['edit'])]);
    $edit = $stmt->fetch();
    if (!$edit) {
        hms_fail('Doctor not found.', 404);
    }
}

$doctors = $pdo->query("SELECT d.*, u.full_name, u.role, u.is_active
    FROM doctors d INNER JOIN users u ON u.id = d.user_id ORDER BY u.full_name")->fetchAll();

hms_begin('Doctor management');
if ($isAdmin):
    $options = '';
    if ($edit) {
        $options = hms_option($edit['user_id'], $edit['full_name'], true);
    } else {
        $available = $pdo->query("SELECT u.id, u.full_name, u.username FROM users u
            LEFT JOIN doctors d ON d.user_id = u.id
            WHERE u.role = 'doctor' AND u.is_active = 1 AND d.id IS NULL
            ORDER BY u.full_name")->fetchAll();
        $options = '<option value="">Select staff account</option>';
        foreach ($available as $account) {
            $options .= hms_option($account['id'], $account['full_name'] . ' (' . $account['username'] . ')');
        }
    }
    if ($edit || $available):
        hms_template('doctor-form.html', [
            '{{TITLE}}' => $edit ? 'Edit doctor profile' : 'Register doctor profile',
            '{{CSRF}}' => hms_e($_SESSION['csrf_token']),
            '{{ID}}' => hms_e($edit['id'] ?? ''),
            '{{OPTIONS}}' => $options,
            '{{DISABLED}}' => $edit ? 'disabled' : '',
            '{{SPECIALIZATION}}' => hms_e($edit['specialization'] ?? ''),
            '{{PHONE}}' => hms_e($edit['phone'] ?? ''),
            '{{HINT}}' => $edit ? '<small>The linked account cannot be changed here. Edit its name under Staff accounts.</small>' : ''
        ]);
    else: ?>
        <div class="hms-panel">
            <p>No unlinked active doctor accounts. Register a doctor login under Staff accounts first.</p>
            <a class="hms-button" href="users.php">Staff accounts</a>
        </div>
    <?php endif;
endif; ?>

<div class="table-container">
    <h2>Doctor directory</h2>
    <table class="data-table">
        <thead><tr><th>ID</th><th>Name</th><th>Specialisation</th><th>Phone</th><th>Status</th><?php if ($isAdmin): ?><th>Actions</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($doctors as $doctor):
            $active = $doctor['is_active'] == 1 && $doctor['role'] === 'doctor'; ?>
            <tr>
                <td><?= (int) $doctor['id'] ?></td>
                <td><?= hms_e($doctor['full_name']) ?></td>
                <td><?= hms_e($doctor['specialization']) ?></td>
                <td><?= hms_e($doctor['phone']) ?></td>
                <td><span class="<?= $active ? 'status-active' : 'status-inactive' ?>"><?= $active ? 'Active' : 'Inactive' ?></span></td>
                <?php if ($isAdmin): ?>
                    <td class="hms-actions">
                        <a class="edit-btn" href="doctors.php?edit=<?= (int) $doctor['id'] ?>">Edit</a>
                        <?php if ($doctor['role'] === 'doctor'): ?>
                            <form method="POST" action="doctors.php" data-confirm="Change this doctor account's status?">
                                <input type="hidden" name="csrf_token" value="<?= hms_e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $doctor['id'] ?>">
                                <input type="hidden" name="status" value="<?= $active ? '0' : '1' ?>">
                                <button class="<?= $active ? 'hms-danger' : 'hms-button' ?>" type="submit"><?= $active ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (!$doctors): ?><tr><td colspan="<?= $isAdmin ? 6 : 5 ?>">No doctor profiles yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php hms_end(); ?>
