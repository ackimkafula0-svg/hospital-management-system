<?php

require_once __DIR__ . '/auth.php';

// Only administrators can access this page
requireRole(['admin']);

// Retrieve registered users
$sql = "SELECT id, full_name, username, role,
        is_active, created_at
        FROM users
        ORDER BY id DESC";

$stmt = $pdo->query($sql);

$users = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>HMS | User Management</title>

    <link rel="stylesheet" href="../css/style.css">

</head>

<body>

    <header class="dashboard-header">

        <h2>User Management</h2>

        <a href="dashboard.php" class="nav-btn">
            Dashboard
        </a>

    </header>

    <main class="dashboard-content">

        <h1>Registered Users</h1>

        <p>Manage hospital staff accounts.</p>
<br>

<a href="reset-password.php" class="edit-btn">
    Reset Staff Password
</a>
        <?php if (isset($_SESSION['success_message'])): ?>

            <div class="success-message">

                <?= htmlspecialchars($_SESSION['success_message']) ?>

            </div>

            <?php unset($_SESSION['success_message']); ?>

        <?php endif; ?>

        <?php if (($_GET['success'] ?? '') === '1'): ?>

            <div class="success-message">

                Staff account registered successfully!

            </div>

        <?php endif; ?>

        <?php

        $template = file_get_contents(
            __DIR__ . '/../html/user-form.html'
        );

        echo str_replace(
            '{{CSRF_TOKEN}}',
            htmlspecialchars($_SESSION['csrf_token']),
            $template
        );

        ?>

        <div class="table-container">

            <table class="data-table">

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Date Created</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($users as $user): ?>

                        <tr>

                            <td>
                                <?= (int) $user['id'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($user['full_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($user['username']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($user['role']) ?>
                            </td>

                            <td>

                                <?php if ($user['is_active'] == 1): ?>

                                    <span class="status-active">
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="status-inactive">
                                        Inactive
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= htmlspecialchars($user['created_at']) ?>
                            </td>

                            <td class="action-buttons">

                                <a href="edit-user.php?id=<?= (int) $user['id'] ?>"
                                   class="edit-btn">
                                    Edit
                                </a>

                                <?php if ($user['role'] !== 'admin'): ?>

                                    <form action="toggle-user.php"
                                          method="POST"
                                          class="toggle-form">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= (int) $user['id'] ?>">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                        <button type="submit"
                                                class="<?= $user['is_active'] == 1
                                                    ? 'deactivate-btn'
                                                    : 'activate-btn' ?>">

                                            <?= $user['is_active'] == 1
                                                ? 'Deactivate'
                                                : 'Activate' ?>

                                        </button>

                                    </form>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </main>
<script src="../js/users.js"></script>
</body>

</html>