<!-- users_management_front.php -->
<?php
ob_start();
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['admin']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login_front.php');
    exit;
}

require '../config/database.php';

/* ================= DELETE USER ================= */
if (isset($_GET['delete'])) {
    // Prevent deleting yourself
    if ($_GET['delete'] == ($_SESSION['user_id'] ?? 0)) {
        $_SESSION['user_alert_type'] = "danger";
        $_SESSION['user_status'] = "You cannot delete your own account!";
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
        $stmt->execute([$_GET['delete']]);

        $_SESSION['user_alert_type'] = "success";
        $_SESSION['user_status'] = "User deleted successfully!";
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= ADD / UPDATE USER ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['add'])) {
        // Check if username already exists
        $check = $pdo->prepare("SELECT id FROM users WHERE username=?");
        $check->execute([$_POST['username']]);
        if ($check->fetch()) {
            $_SESSION['user_alert_type'] = "danger";
            $_SESSION['user_status'] = "Username already exists!";
        } else {
            $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role_id) VALUES (?, ?, ?)");
            $result = $stmt->execute([$_POST['username'], $hashedPassword, $_POST['role_id']]);

            $_SESSION['user_alert_type'] = $result ? "success" : "danger";
            $_SESSION['user_status'] = $result
                ? "User Added Successfully!"
                : "User Not Added! Something went wrong.";
        }
    }

    if (isset($_POST['update'])) {
        // Check if username already exists for another user
        $check = $pdo->prepare("SELECT id FROM users WHERE username=? AND id != ?");
        $check->execute([$_POST['username'], $_POST['id']]);
        if ($check->fetch()) {
            $_SESSION['user_alert_type'] = "danger";
            $_SESSION['user_status'] = "Username already exists!";
        } else {
            if (!empty($_POST['password'])) {
                // Update with new password
                $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET username=?, password=?, role_id=? WHERE id=?");
                $result = $stmt->execute([$_POST['username'], $hashedPassword, $_POST['role_id'], $_POST['id']]);
            } else {
                // Update without changing password
                $stmt = $pdo->prepare("UPDATE users SET username=?, role_id=? WHERE id=?");
                $result = $stmt->execute([$_POST['username'], $_POST['role_id'], $_POST['id']]);
            }

            $_SESSION['user_alert_type'] = $result ? "info" : "danger";
            $_SESSION['user_status'] = $result
                ? "User Updated Successfully!"
                : "Update Failed! Please try again.";
        }
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= FETCH EDIT DATA ================= */
$editUser = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editUser = $stmt->fetch();
}

/* ================= SESSION ALERT ================= */
$user_status = $_SESSION['user_status'] ?? '';
$user_alert_type = $_SESSION['user_alert_type'] ?? '';
unset($_SESSION['user_status'], $_SESSION['user_alert_type']);

/* ================= FETCH USERS WITH ROLES ================= */
$users = $pdo->query("
    SELECT u.*, r.role_name, r.role_description 
    FROM users u 
    LEFT JOIN roles r ON u.role_id = r.id 
    ORDER BY u.id DESC
")->fetchAll();

/* ================= FETCH ALL ROLES FOR DROPDOWN ================= */
$roles = $pdo->query("SELECT * FROM roles ORDER BY role_name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | Red Lotus Bungalow CMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-red: #D32F2F;
            --primary-red-hover: #B71C1C;
            --text-dark: #333333;
            --text-light: #666666;
            --bg-light: #F4F7F6;
            --white: #ffffff;
            --shadow-card: 0 4px 15px rgba(0, 0, 0, 0.05);
            --shadow-hover: 0 8px 25px rgba(0, 0, 0, 0.1);
            --radius: 12px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-light);
            color: var(--text-dark);
            padding: 20px;
        }

        .welcome-header {
            margin-bottom: 30px;
        }

        .welcome-header h1 {
            font-size: 2rem;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .welcome-header h1 i {
            color: var(--primary-red);
            margin-right: 10px;
        }

        .welcome-header p {
            color: var(--text-light);
        }

        .welcome-header p i {
            color: var(--primary-red);
            margin-right: 5px;
        }

        .card {
            border: none;
            border-radius: var(--radius);
            box-shadow: var(--shadow-card);
            margin-bottom: 30px;
        }

        .card-header {
            background-color: var(--primary-red) !important;
            color: white !important;
            font-weight: 600;
            border-radius: var(--radius) var(--radius) 0 0 !important;
            padding: 15px 20px;
        }

        .card-header.bg-dark {
            background-color: #343a40 !important;
        }

        .card-header.bg-success {
            background-color: #28a745 !important;
        }

        .card-header.bg-warning {
            background-color: #ffc107 !important;
            color: #333 !important;
        }

        .card-header.bg-info {
            background-color: #17a2b8 !important;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background-color: var(--primary-red);
            color: white;
            font-weight: 500;
            white-space: nowrap;
            padding: 12px 8px;
        }

        .table tbody td {
            padding: 12px 8px;
            vertical-align: middle;
        }

        .btn-warning {
            background-color: #ffc107;
            border-color: #ffc107;
            color: #000;
        }

        .btn-danger {
            background-color: var(--primary-red);
            border-color: var(--primary-red);
        }

        .btn-success {
            background-color: #28a745;
            border-color: #28a745;
        }

        .btn-info {
            background-color: #17a2b8;
            border-color: #17a2b8;
            color: white;
        }

        .btn-sm {
            padding: 4px 8px;
            font-size: 0.8rem;
            margin: 0 2px;
        }

        .role-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
            white-space: nowrap;
        }

        .role-admin {
            background-color: #d4edda;
            color: #155724;
        }

        .role-editor {
            background-color: #fff3cd;
            color: #856404;
        }

        .role-viewer {
            background-color: #e2e3e5;
            color: #383d41;
        }

        .role-manager {
            background-color: #cce5ff;
            color: #004085;
        }

        .form-label {
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 8px;
        }

        .form-label i {
            color: var(--primary-red);
            margin-right: 8px;
            width: 20px;
        }

        .required:after {
            content: " *";
            color: var(--primary-red);
        }

        .form-control, .form-select {
            height: 45px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-red);
            box-shadow: 0 0 0 4px rgba(211, 47, 47, 0.1);
            outline: none;
        }

        .password-hint {
            font-size: 0.8rem;
            color: var(--text-light);
            margin-top: 5px;
        }

        .password-hint i {
            color: var(--primary-red);
            margin-right: 5px;
        }

        .current-user-badge {
            background-color: var(--primary-red);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            margin-left: 5px;
        }

        .role-description {
            font-size: 0.75rem;
            color: #6c757d;
            margin-top: 2px;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            .table {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="welcome-header">
        <h1><i class="fas fa-users-cog"></i><b>User Management</b></h1>
        <p><i class="fas fa-shield-alt"></i>Manage system users and their access roles</p>
    </div>

    <div class="container-fluid px-0">
        <?php if ($user_status): ?>
            <div class="alert alert-<?= $user_alert_type ?> alert-dismissible fade show" role="alert">
                <i class="fas <?= $user_alert_type == 'success' ? 'fa-check-circle' : ($user_alert_type == 'danger' ? 'fa-exclamation-circle' : 'fa-info-circle') ?> me-2"></i>
                <?= htmlspecialchars($user_status); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

<!-- Add New User Section -->
<div class="card shadow-lg">
    <div class="card-header bg-success text-white" style="cursor: pointer;" onclick="toggleAddUserForm()">
        <h4 class="mb-0">
            <i class="fas fa-user-plus me-2"></i>
            <span id="addUserHeading">+ Add New User</span>
            <i class="fas fa-chevron-down float-end" id="userToggleIcon"></i>
        </h4>
    </div>
    <div id="addUserForm" class="card-body" style="display: none;">
        <form method="POST" class="row g-3" id="addUserFormElement">
            <div class="col-md-4">
                <label class="form-label required">
                    <i class="fas fa-user"></i>Username
                </label>
                <input type="text" 
                       name="username" 
                       class="form-control" 
                       placeholder="Enter username"
                       value="newuser"
                       required>
            </div>

            <div class="col-md-4">
                <label class="form-label required">
                    <i class="fas fa-lock"></i>Password
                </label>
                <input type="text" 
                       name="password" 
                       class="form-control" 
                       placeholder="Enter password"
                       value="password123"
                       required>
                <div class="password-hint">
                    <i class="fas fa-info-circle"></i>
                    Min. 6 characters
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label required">
                    <i class="fas fa-tag"></i>Role
                </label>
                <select name="role_id" class="form-select" required>
                    <option value="">Select Role</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= $role['id'] ?>" <?= $role['role_name'] == 'editor' ? 'selected' : '' ?>>
                            <?= ucfirst($role['role_name']) ?> - <?= $role['role_description'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12">
                <hr>
                <button type="submit" name="add" class="btn btn-success">
                    <i class="fas fa-save me-2"></i>Add User
                </button>
                <button type="button" class="btn btn-secondary" onclick="resetUserForm()">
                    <i class="fas fa-undo me-2"></i>Reset
                </button>
                <a href="manage_roles.php" class="btn btn-info float-end">
                    <i class="fas fa-cog me-2"></i>Manage Roles
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function toggleAddUserForm() {
    const form = document.getElementById('addUserForm');
    const icon = document.getElementById('userToggleIcon');
    
    if (form.style.display === 'none' || form.style.display === '') {
        form.style.display = 'block';
        icon.classList.remove('fa-chevron-down');
        icon.classList.add('fa-chevron-up');
    } else {
        form.style.display = 'none';
        icon.classList.remove('fa-chevron-up');
        icon.classList.add('fa-chevron-down');
    }
}

function resetUserForm() {
    const form = document.getElementById('addUserFormElement');
    form.reset();
    // Set default values
    form.querySelector('input[name="username"]').value = 'newuser';
    form.querySelector('input[name="password"]').value = 'password123';
    
    // Reset role dropdown to first option or default
    const roleSelect = form.querySelector('select[name="role_id"]');
    if (roleSelect) {
        // Find and select the editor option if it exists
        const editorOption = Array.from(roleSelect.options).find(option => option.text.toLowerCase().includes('editor'));
        if (editorOption) {
            roleSelect.value = editorOption.value;
        } else {
            roleSelect.selectedIndex = 0;
        }
    }
}

// Optional: Add form validation before submit
document.getElementById('addUserFormElement').addEventListener('submit', function(e) {
    const password = this.querySelector('input[name="password"]').value;
    if (password.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters long!');
        return false;
    }
    return true;
});
</script>

<style>
.card-header {
    transition: background-color 0.3s ease;
}

.card-header:hover {
    background-color: #218838 !important;
}

#addUserForm {
    transition: all 0.3s ease;
}

.password-hint {
    font-size: 12px;
    margin-top: 5px;
    color: #6c757d;
}

.password-hint i {
    margin-right: 3px;
}
</style>
        <!-- Edit User Section (Shows only when editing) -->
        <?php if ($editUser): ?>
        <div class="card shadow-lg">
            <div class="card-header bg-warning text-dark">
                <h4 class="mb-0"><i class="fas fa-user-edit me-2"></i>Edit User #<?= $editUser['id'] ?> - <?= htmlspecialchars($editUser['username']) ?></h4>
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <input type="hidden" name="id" value="<?= $editUser['id'] ?>">

                    <div class="col-md-4">
                        <label class="form-label required">
                            <i class="fas fa-user"></i>Username
                        </label>
                        <input type="text" 
                               name="username" 
                               class="form-control"
                               value="<?= htmlspecialchars($editUser['username'] ?? '') ?>" 
                               required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">
                            <i class="fas fa-lock"></i>New Password
                        </label>
                        <input type="text" 
                               name="password" 
                               class="form-control" 
                               placeholder="Leave empty to keep current">
                        <div class="password-hint">
                            <i class="fas fa-info-circle"></i>
                            Only fill if changing password
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label required">
                            <i class="fas fa-tag"></i>Role
                        </label>
                        <select name="role_id" class="form-select" required>
                            <option value="">Select Role</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= $role['id'] ?>" <?= ($editUser['role_id'] ?? '') == $role['id'] ? 'selected' : '' ?>>
                                    <?= ucfirst($role['role_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-calendar"></i>Created
                        </label>
                        <input type="text" 
                               class="form-control" 
                               value="<?= date('Y-m-d', strtotime($editUser['created_at'] ?? 'now')) ?>" 
                               readonly disabled>
                    </div>

                    <div class="col-12">
                        <hr>
                        <div class="d-flex gap-2">
                            <button type="submit" name="update" class="btn btn-warning">
                                <i class="fas fa-sync-alt me-2"></i>Update User
                            </button>
                            <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- All Users List -->
        <div class="card shadow-lg">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><i class="fas fa-users me-2"></i>System Users (<?= count($users) ?>)</h4>
                <span class="badge bg-light text-dark">
                    <i class="fas fa-user-shield me-1"></i><?= count($users) ?> Total
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th width="50">#</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Description</th>
                            <th>Created Date</th>
                            <th width="140">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $index => $user): 
                            $isCurrentUser = ($user['id'] == ($_SESSION['user_id'] ?? 0));
                            $roleClass = '';
                            $roleIcon = '';
                            
                            switch($user['role_name'] ?? 'viewer') {
                                case 'admin':
                                    $roleClass = 'role-admin';
                                    $roleIcon = 'fa-crown';
                                    break;
                                case 'editor':
                                    $roleClass = 'role-editor';
                                    $roleIcon = 'fa-edit';
                                    break;
                                case 'manager':
                                    $roleClass = 'role-manager';
                                    $roleIcon = 'fa-chart-line';
                                    break;
                                default:
                                    $roleClass = 'role-viewer';
                                    $roleIcon = 'fa-eye';
                            }
                        ?>
                            <tr>
                                <td><strong><?= $index + 1 ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($user['username']) ?></strong>
                                    <?php if ($isCurrentUser): ?>
                                        <span class="current-user-badge">
                                            <i class="fas fa-check-circle"></i> You
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="role-badge <?= $roleClass ?>">
                                        <i class="fas <?= $roleIcon ?> me-1"></i>
                                        <?= ucfirst($user['role_name'] ?? 'viewer') ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted"><?= htmlspecialchars($user['role_description'] ?? '') ?></small>
                                </td>
                                <td>
                                    <i class="far fa-calendar-alt me-2 text-muted"></i>
                                    <?= date('Y-m-d', strtotime($user['created_at'])) ?>
                                </td>
                                <td>
                                    <?php if (!$isCurrentUser): ?>
                                        <div class="d-flex flex-column gap-1">
                                            <a href="?edit=<?= $user['id'] ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit me-1"></i>Edit
                                            </a>
                                            <a href="?delete=<?= $user['id'] ?>"
                                                class="btn btn-sm btn-danger"
                                                onclick="return confirm('Delete user: <?= htmlspecialchars($user['username']) ?>?\nThis action cannot be undone!')">
                                                <i class="fas fa-trash me-1"></i>Delete
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge bg-secondary p-2">
                                            <i class="fas fa-lock me-1"></i>Current User
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Confirm before reset
        document.querySelector('button[type="reset"]')?.addEventListener('click', function(e) {
            if (!confirm('Reset all form fields?')) {
                e.preventDefault();
            }
        });

        // Password strength indicator
        document.querySelector('input[name="password"]')?.addEventListener('input', function() {
            const password = this.value;
            const hint = this.nextElementSibling;
            if (password.length < 6 && password.length > 0) {
                hint.innerHTML = '<i class="fas fa-exclamation-circle text-danger me-1"></i>Password too short';
                hint.style.color = '#dc3545';
            } else if (password.length >= 6) {
                hint.innerHTML = '<i class="fas fa-check-circle text-success me-1"></i>Password strength: Good';
                hint.style.color = '#28a745';
            } else {
                hint.innerHTML = '<i class="fas fa-info-circle me-1"></i>Min. 6 characters';
                hint.style.color = '#6c757d';
            }
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>