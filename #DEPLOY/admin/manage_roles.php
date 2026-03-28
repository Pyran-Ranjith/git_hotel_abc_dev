<!-- manage_roles.php -->
<?php
ob_start();
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['admin']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login_front.php');
    exit;
}

require '../config/database.php';

/* ================= DELETE ROLE ================= */
if (isset($_GET['delete'])) {
    // Check if role is in use
    $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role_id=?");
    $check->execute([$_GET['delete']]);
    $count = $check->fetchColumn();
    
    if ($count > 0) {
        $_SESSION['role_alert_type'] = "danger";
        $_SESSION['role_status'] = "Cannot delete role - it is assigned to $count user(s)!";
    } else {
        $stmt = $pdo->prepare("DELETE FROM roles WHERE id=?");
        $stmt->execute([$_GET['delete']]);

        $_SESSION['role_alert_type'] = "success";
        $_SESSION['role_status'] = "Role deleted successfully!";
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= ADD / UPDATE ROLE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['add'])) {
        // Check if role name already exists
        $check = $pdo->prepare("SELECT id FROM roles WHERE role_name=?");
        $check->execute([$_POST['role_name']]);
        if ($check->fetch()) {
            $_SESSION['role_alert_type'] = "danger";
            $_SESSION['role_status'] = "Role name already exists!";
        } else {
            // Build permissions array
            $permissions = [
                'dashboard' => isset($_POST['perm_dashboard']),
                'rooms' => isset($_POST['perm_rooms']),
                'bookings' => isset($_POST['perm_bookings']),
                'users' => isset($_POST['perm_users']),
                'settings' => isset($_POST['perm_settings']),
                'roles' => isset($_POST['perm_roles'])
            ];
            
            $stmt = $pdo->prepare("INSERT INTO roles (role_name, role_description, permissions) VALUES (?, ?, ?)");
            $result = $stmt->execute([
                $_POST['role_name'],
                $_POST['role_description'],
                json_encode($permissions)
            ]);

            $_SESSION['role_alert_type'] = $result ? "success" : "danger";
            $_SESSION['role_status'] = $result
                ? "Role Added Successfully!"
                : "Role Not Added! Something went wrong.";
        }
    }

    if (isset($_POST['update'])) {
        // Check if role name already exists for another role
        $check = $pdo->prepare("SELECT id FROM roles WHERE role_name=? AND id != ?");
        $check->execute([$_POST['role_name'], $_POST['id']]);
        if ($check->fetch()) {
            $_SESSION['role_alert_type'] = "danger";
            $_SESSION['role_status'] = "Role name already exists!";
        } else {
            // Build permissions array
            $permissions = [
                'dashboard' => isset($_POST['perm_dashboard']),
                'rooms' => isset($_POST['perm_rooms']),
                'bookings' => isset($_POST['perm_bookings']),
                'users' => isset($_POST['perm_users']),
                'settings' => isset($_POST['perm_settings']),
                'roles' => isset($_POST['perm_roles'])
            ];
            
            $stmt = $pdo->prepare("UPDATE roles SET role_name=?, role_description=?, permissions=? WHERE id=?");
            $result = $stmt->execute([
                $_POST['role_name'],
                $_POST['role_description'],
                json_encode($permissions),
                $_POST['id']
            ]);

            $_SESSION['role_alert_type'] = $result ? "info" : "danger";
            $_SESSION['role_status'] = $result
                ? "Role Updated Successfully!"
                : "Update Failed! Please try again.";
        }
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= FETCH EDIT DATA ================= */
$editRole = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM roles WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editRole = $stmt->fetch();
    if ($editRole) {
        $editRole['permissions'] = json_decode($editRole['permissions'], true);
    }
}

/* ================= SESSION ALERT ================= */
$role_status = $_SESSION['role_status'] ?? '';
$role_alert_type = $_SESSION['role_alert_type'] ?? '';
unset($_SESSION['role_status'], $_SESSION['role_alert_type']);

/* ================= FETCH ROLES ================= */
$roles = $pdo->query("SELECT * FROM roles ORDER BY id DESC")->fetchAll();

// Count users per role for display
$user_counts = [];
foreach ($roles as $role) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role_id=?");
    $stmt->execute([$role['id']]);
    $user_counts[$role['id']] = $stmt->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Role Management | Red Lotus Bungalow CMS</title>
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

        .btn-sm {
            padding: 4px 8px;
            font-size: 0.8rem;
            margin: 0 2px;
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

        textarea.form-control {
            height: auto;
            min-height: 100px;
        }

        .permission-group {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }

        .permission-item {
            margin-bottom: 10px;
        }

        .permission-item .form-check-input:checked {
            background-color: var(--primary-red);
            border-color: var(--primary-red);
        }

        .permission-item .form-check-input:focus {
            border-color: var(--primary-red);
            box-shadow: 0 0 0 4px rgba(211, 47, 47, 0.1);
        }

        .badge-user-count {
            background-color: var(--primary-red);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            margin-left: 5px;
        }

        .action-buttons {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 24px;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-cancel {
            background-color: #6c757d;
            color: white;
        }

        .btn-cancel:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }

        .btn-save {
            background-color: var(--primary-red);
            color: white;
        }

        .btn-save:hover {
            background-color: var(--primary-red-hover);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(211, 47, 47, 0.3);
        }

        .btn i {
            font-size: 1rem;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="welcome-header">
        <h1><i class="fas fa-user-tag"></i><b>Role Management</b></h1>
        <p><i class="fas fa-shield-alt"></i>Create and manage user roles with specific permissions</p>
    </div>

    <div class="container-fluid px-0">
        <?php if ($role_status): ?>
            <div class="alert alert-<?= $role_alert_type ?> alert-dismissible fade show" role="alert">
                <i class="fas <?= $role_alert_type == 'success' ? 'fa-check-circle' : ($role_alert_type == 'danger' ? 'fa-exclamation-circle' : 'fa-info-circle') ?> me-2"></i>
                <?= htmlspecialchars($role_status); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

<!-- Add New Role Section -->
<?php if (!$editRole): ?>
    <!-- Only show Add New Role when NOT in edit mode -->
    <div class="card shadow-lg">
        <div class="card-header bg-success text-white" style="cursor: pointer;" onclick="toggleAddRoleForm()">
            <h4 class="mb-0">
                <i class="fas fa-plus-circle me-2"></i>
                <span id="addRoleHeading">+ Add New Role</span>
                <i class="fas fa-chevron-down float-end" id="roleToggleIcon"></i>
            </h4>
        </div>
        <div id="addRoleForm" class="card-body" style="display: none;">
            <form method="POST" class="row g-3" id="addRoleFormElement">
                <div class="col-md-6">
                    <label class="form-label required">
                        <i class="fas fa-tag"></i>Role Name
                    </label>
                    <input type="text" 
                           name="role_name" 
                           class="form-control" 
                           placeholder="e.g., manager, editor"
                           value=""
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">
                        <i class="fas fa-align-left"></i>Description
                    </label>
                    <input type="text" 
                           name="role_description" 
                           class="form-control" 
                           placeholder="Brief description of this role"
                           value="">
                </div>

                <div class="col-12">
                    <label class="form-label required">
                        <i class="fas fa-key"></i>Permissions
                    </label>
                    <div class="permission-group">
                        <div class="row">
                            <div class="col-md-4 permission-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="perm_dashboard" id="perm_dashboard_add" value="1">
                                    <label class="form-check-label" for="perm_dashboard_add">
                                        <i class="fas fa-home"></i> Dashboard Access
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 permission-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="perm_rooms" id="perm_rooms_add" value="1">
                                    <label class="form-check-label" for="perm_rooms_add">
                                        <i class="fas fa-bed"></i> Rooms Management
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 permission-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="perm_bookings" id="perm_bookings_add" value="1">
                                    <label class="form-check-label" for="perm_bookings_add">
                                        <i class="fas fa-calendar-check"></i> Bookings Management
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 permission-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="perm_users" id="perm_users_add" value="1">
                                    <label class="form-check-label" for="perm_users_add">
                                        <i class="fas fa-users"></i> User Management
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 permission-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="perm_settings" id="perm_settings_add" value="1">
                                    <label class="form-check-label" for="perm_settings_add">
                                        <i class="fas fa-cog"></i> Settings Access
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 permission-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="perm_roles" id="perm_roles_add" value="1">
                                    <label class="form-check-label" for="perm_roles_add">
                                        <i class="fas fa-user-tag"></i> Role Management
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <hr>
                    <div class="action-buttons">
                        <button type="submit" name="add" class="btn btn-success">
                            <i class="fas fa-save me-2"></i>Add Role
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="resetRoleForm()">
                            <i class="fas fa-undo me-2"></i>Reset
                        </button>
                        <a href="users_management_front.php" class="btn btn-info ms-auto">
                            <i class="fas fa-arrow-left me-2"></i>Back to Users
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ($editRole): ?>
    <!-- Edit Role Section - Always visible when editing -->
    <div class="card shadow-lg">
        <div class="card-header bg-warning text-white">
            <h4 class="mb-0">
                <i class="fas fa-edit me-2"></i>
                Edit Role: <?= htmlspecialchars($editRole['role_name']) ?>
            </h4>
        </div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="id" value="<?= $editRole['id'] ?>">

                <div class="col-md-6">
                    <label class="form-label required">
                        <i class="fas fa-tag"></i>Role Name
                    </label>
                    <input type="text" 
                           name="role_name" 
                           class="form-control" 
                           placeholder="e.g., manager, editor"
                           value="<?= htmlspecialchars($editRole['role_name'] ?? '') ?>"
                           required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">
                        <i class="fas fa-align-left"></i>Description
                    </label>
                    <input type="text" 
                           name="role_description" 
                           class="form-control" 
                           placeholder="Brief description of this role"
                           value="<?= htmlspecialchars($editRole['role_description'] ?? '') ?>">
                </div>

                <div class="col-12">
                    <label class="form-label required">
                        <i class="fas fa-key"></i>Permissions
                    </label>
                    <div class="permission-group">
                        <div class="row">
                            <div class="col-md-4 permission-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="perm_dashboard" id="perm_dashboard_edit" value="1"
                                        <?= ($editRole && $editRole['permissions']['dashboard']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="perm_dashboard_edit">
                                        <i class="fas fa-home"></i> Dashboard Access
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 permission-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="perm_rooms" id="perm_rooms_edit" value="1"
                                        <?= ($editRole && $editRole['permissions']['rooms']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="perm_rooms_edit">
                                        <i class="fas fa-bed"></i> Rooms Management
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 permission-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="perm_bookings" id="perm_bookings_edit" value="1"
                                        <?= ($editRole && $editRole['permissions']['bookings']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="perm_bookings_edit">
                                        <i class="fas fa-calendar-check"></i> Bookings Management
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 permission-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="perm_users" id="perm_users_edit" value="1"
                                        <?= ($editRole && $editRole['permissions']['users']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="perm_users_edit">
                                        <i class="fas fa-users"></i> User Management
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 permission-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="perm_settings" id="perm_settings_edit" value="1"
                                        <?= ($editRole && $editRole['permissions']['settings']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="perm_settings_edit">
                                        <i class="fas fa-cog"></i> Settings Access
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 permission-item">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="perm_roles" id="perm_roles_edit" value="1"
                                        <?= ($editRole && $editRole['permissions']['roles']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="perm_roles_edit">
                                        <i class="fas fa-user-tag"></i> Role Management
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <hr>
                    <div class="action-buttons">
                        <button type="submit" name="update" class="btn btn-warning">
                            <i class="fas fa-sync-alt me-2"></i>Update Role
                        </button>
                        <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                        <a href="users_management_front.php" class="btn btn-info ms-auto">
                            <i class="fas fa-arrow-left me-2"></i>Back to Users
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<script>
function toggleAddRoleForm() {
    const form = document.getElementById('addRoleForm');
    const icon = document.getElementById('roleToggleIcon');
    
    if (form && icon) {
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
}

function resetRoleForm() {
    const form = document.getElementById('addRoleFormElement');
    if (form) {
        form.reset();
        // Uncheck all permission checkboxes
        const checkboxes = form.querySelectorAll('input[type="checkbox"]');
        checkboxes.forEach(checkbox => {
            checkbox.checked = false;
        });
    }
}
</script>

<style>
.card-header {
    transition: background-color 0.3s ease;
}

.card-header:hover {
    background-color: #218838 !important;
}

#addRoleForm {
    transition: all 0.3s ease;
}

.permission-group {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    border: 1px solid #dee2e6;
}

.permission-item {
    margin-bottom: 10px;
}

.form-check {
    padding-left: 1.8rem;
}

.form-check-input {
    margin-left: -1.8rem;
}

.action-buttons {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}

.ms-auto {
    margin-left: auto !important;
}

.btn-cancel {
    background-color: #6c757d;
    color: white;
}

.btn-cancel:hover {
    background-color: #5a6268;
    color: white;
}
</style>
        <!-- All Roles List -->
        <div class="card shadow-lg">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><i class="fas fa-list me-2"></i>All Roles (<?= count($roles) ?>)</h4>
                <span class="badge bg-light text-dark">
                    <i class="fas fa-user-tag me-1"></i><?= count($roles) ?> Total
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th width="50">#</th>
                            <th>Role Name</th>
                            <th>Description</th>
                            <th>Permissions</th>
                            <th>Users</th>
                            <th>Created</th>
                            <th width="140">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($roles as $index => $role): 
                            $perms = json_decode($role['permissions'], true);
                            $userCount = $user_counts[$role['id']] ?? 0;
                        ?>
                            <tr>
                                <td><strong><?= $index + 1 ?></strong></td>
                                <td>
                                    <strong><?= ucfirst(htmlspecialchars($role['role_name'])) ?></strong>
                                </td>
                                <td>
                                    <small class="text-muted"><?= htmlspecialchars($role['role_description'] ?? '') ?></small>
                                </td>
                                <td>
                                    <?php if ($perms): ?>
                                        <?php if ($perms['dashboard'] ?? false): ?>
                                            <span class="badge bg-success me-1" title="Dashboard"><i class="fas fa-home"></i></span>
                                        <?php endif; ?>
                                        <?php if ($perms['rooms'] ?? false): ?>
                                            <span class="badge bg-info me-1" title="Rooms"><i class="fas fa-bed"></i></span>
                                        <?php endif; ?>
                                        <?php if ($perms['bookings'] ?? false): ?>
                                            <span class="badge bg-warning me-1" title="Bookings"><i class="fas fa-calendar-check"></i></span>
                                        <?php endif; ?>
                                        <?php if ($perms['users'] ?? false): ?>
                                            <span class="badge bg-primary me-1" title="Users"><i class="fas fa-users"></i></span>
                                        <?php endif; ?>
                                        <?php if ($perms['settings'] ?? false): ?>
                                            <span class="badge bg-secondary me-1" title="Settings"><i class="fas fa-cog"></i></span>
                                        <?php endif; ?>
                                        <?php if ($perms['roles'] ?? false): ?>
                                            <span class="badge bg-danger me-1" title="Roles"><i class="fas fa-user-tag"></i></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $userCount > 0 ? 'primary' : 'secondary' ?>">
                                        <i class="fas fa-user me-1"></i><?= $userCount ?>
                                    </span>
                                </td>
                                <td>
                                    <i class="far fa-calendar-alt me-2 text-muted"></i>
                                    <?= date('Y-m-d', strtotime($role['created_at'])) ?>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <a href="?edit=<?= $role['id'] ?>" class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit me-1"></i>Edit
                                        </a>
                                        <?php if ($role['role_name'] !== 'admin'): ?>
                                            <a href="?delete=<?= $role['id'] ?>"
                                                class="btn btn-sm btn-danger <?= $userCount > 0 ? 'disabled' : '' ?>"
                                                onclick="return <?= $userCount > 0 ? 'false' : "confirm('Delete role: " . htmlspecialchars($role['role_name']) . "?\nThis action cannot be undone!')" ?>"
                                                title="<?= $userCount > 0 ? 'Cannot delete - role has users' : '' ?>">
                                                <i class="fas fa-trash me-1"></i>Delete
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-secondary p-2">
                                                <i class="fas fa-lock me-1"></i>Protected
                                            </span>
                                        <?php endif; ?>
                                    </div>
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

        // Select All / Deselect All functionality
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'a') {
                e.preventDefault();
                const checkboxes = document.querySelectorAll('input[type="checkbox"]');
                const allChecked = Array.from(checkboxes).every(cb => cb.checked);
                checkboxes.forEach(cb => cb.checked = !allChecked);
            }
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>