<!-- manage_newsletter_subscribers.php -->
<?php
ob_start();
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['admin']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login_front.php');
    exit;
}

require '../config/database.php';

/* ================= ADD / UPDATE SUBSCRIBER ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['add'])) {
        // Check if email already exists
        $check = $pdo->prepare("SELECT id FROM newsletter_subscribers WHERE email = ?");
        $check->execute([$_POST['email']]);
        
        if ($check->fetch()) {
            $_SESSION['newsletter_alert_type'] = "danger";
            $_SESSION['newsletter_status'] = "Email address already exists in subscribers list!";
        } else {
            try {
                $verification_token = bin2hex(random_bytes(32));
                
                $stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (name, email, status, verified, verification_token, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
                $result = $stmt->execute([
                    $_POST['name'],
                    $_POST['email'],
                    $_POST['status'],
                    isset($_POST['verified']) ? 1 : 0,
                    $verification_token,
                    $_SERVER['REMOTE_ADDR']
                ]);

                $_SESSION['newsletter_alert_type'] = $result ? "success" : "danger";
                $_SESSION['newsletter_status'] = $result
                    ? "Subscriber Added Successfully!"
                    : "Subscriber Not Added! Something went wrong.";
            } catch (PDOException $e) {
                $_SESSION['newsletter_alert_type'] = "danger";
                $_SESSION['newsletter_status'] = "Database Error: " . $e->getMessage();
            }
        }
    }

    if (isset($_POST['update'])) {
        // Check if email already exists for another subscriber
        $check = $pdo->prepare("SELECT id FROM newsletter_subscribers WHERE email = ? AND id != ?");
        $check->execute([$_POST['email'], $_POST['id']]);
        
        if ($check->fetch()) {
            $_SESSION['newsletter_alert_type'] = "danger";
            $_SESSION['newsletter_status'] = "Email address already exists for another subscriber!";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE newsletter_subscribers SET name=?, email=?, status=?, verified=? WHERE id=?");
                $result = $stmt->execute([
                    $_POST['name'],
                    $_POST['email'],
                    $_POST['status'],
                    isset($_POST['verified']) ? 1 : 0,
                    $_POST['id']
                ]);

                $_SESSION['newsletter_alert_type'] = $result ? "info" : "danger";
                $_SESSION['newsletter_status'] = $result
                    ? "Subscriber Updated Successfully!"
                    : "Update Failed! Please try again.";
            } catch (PDOException $e) {
                $_SESSION['newsletter_alert_type'] = "danger";
                $_SESSION['newsletter_status'] = "Database Error: " . $e->getMessage();
            }
        }
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= UNSUBSCRIBE SUBSCRIBER ================= */
if (isset($_GET['unsubscribe']) && is_numeric($_GET['unsubscribe'])) {
    $id = $_GET['unsubscribe'];
    
    try {
        $stmt = $pdo->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['newsletter_alert_type'] = "success";
        $_SESSION['newsletter_status'] = "Subscriber unsubscribed successfully!";
    } catch (PDOException $e) {
        $_SESSION['newsletter_alert_type'] = "danger";
        $_SESSION['newsletter_status'] = "Error unsubscribing user!";
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= RESUBSCRIBE SUBSCRIBER ================= */
if (isset($_GET['resubscribe']) && is_numeric($_GET['resubscribe'])) {
    $id = $_GET['resubscribe'];
    
    try {
        $stmt = $pdo->prepare("UPDATE newsletter_subscribers SET status = 'active', unsubscribed_at = NULL WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['newsletter_alert_type'] = "success";
        $_SESSION['newsletter_status'] = "Subscriber re-subscribed successfully!";
    } catch (PDOException $e) {
        $_SESSION['newsletter_alert_type'] = "danger";
        $_SESSION['newsletter_status'] = "Error re-subscribing user!";
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= DELETE SUBSCRIBER ================= */
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = $_GET['delete'];
    
    try {
        // First delete related logs if they exist
        $stmt = $pdo->prepare("DELETE FROM newsletter_logs WHERE subscriber_id = ?");
        $stmt->execute([$id]);
        
        // Then delete subscriber
        $stmt = $pdo->prepare("DELETE FROM newsletter_subscribers WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['newsletter_alert_type'] = "success";
        $_SESSION['newsletter_status'] = "Subscriber deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['newsletter_alert_type'] = "danger";
        $_SESSION['newsletter_status'] = "Error deleting subscriber!";
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= EXPORT SUBSCRIBERS ================= */
if (isset($_GET['export'])) {
    $status = $_GET['export'] ?? 'all';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="newsletter_subscribers_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers
    fputcsv($output, ['ID', 'Name', 'Email', 'Status', 'Verified', 'Subscribed Date', 'IP Address']);
    
    // Get subscribers based on filter
    if ($status === 'active') {
        $stmt = $pdo->query("SELECT id, name, email, status, verified, subscribed_at, ip_address FROM newsletter_subscribers WHERE status = 'active' ORDER BY subscribed_at DESC");
    } elseif ($status === 'unsubscribed') {
        $stmt = $pdo->query("SELECT id, name, email, status, verified, subscribed_at, ip_address FROM newsletter_subscribers WHERE status = 'unsubscribed' ORDER BY subscribed_at DESC");
    } elseif ($status === 'verified') {
        $stmt = $pdo->query("SELECT id, name, email, status, verified, subscribed_at, ip_address FROM newsletter_subscribers WHERE verified = 1 ORDER BY subscribed_at DESC");
    } else {
        $stmt = $pdo->query("SELECT id, name, email, status, verified, subscribed_at, ip_address FROM newsletter_subscribers ORDER BY subscribed_at DESC");
    }
    
    $subscribers = $stmt->fetchAll();
    
    foreach ($subscribers as $sub) {
        fputcsv($output, [
            $sub['id'],
            $sub['name'],
            $sub['email'],
            $sub['status'],
            $sub['verified'] ? 'Yes' : 'No',
            $sub['subscribed_at'],
            $sub['ip_address']
        ]);
    }
    
    fclose($output);
    exit;
}

/* ================= FETCH EDIT DATA ================= */
$editSubscriber = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM newsletter_subscribers WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editSubscriber = $stmt->fetch();
}

/* ================= SESSION ALERT ================= */
$newsletter_status = $_SESSION['newsletter_status'] ?? '';
$newsletter_alert_type = $_SESSION['newsletter_alert_type'] ?? '';
unset($_SESSION['newsletter_status'], $_SESSION['newsletter_alert_type']);

/* ================= FETCH SUBSCRIBERS WITH FILTERS ================= */
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM newsletter_subscribers WHERE 1=1";
$params = [];

if ($filter === 'active') {
    $sql .= " AND status = 'active'";
} elseif ($filter === 'unsubscribed') {
    $sql .= " AND status = 'unsubscribed'";
} elseif ($filter === 'verified') {
    $sql .= " AND verified = 1";
} elseif ($filter === 'unverified') {
    $sql .= " AND verified = 0";
}

if (!empty($search)) {
    $sql .= " AND (name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY subscribed_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subscribers = $stmt->fetchAll();

// Get statistics
$total_active = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'active'")->fetchColumn();
$total_unsubscribed = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'unsubscribed'")->fetchColumn();
$total_verified = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE verified = 1")->fetchColumn();
$total_unverified = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE verified = 0")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Newsletter Subscribers | Hotel Abc CMS</title>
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

        .stats-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: var(--shadow-card);
            transition: all 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .stats-card h3 {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .stats-card p {
            color: var(--text-light);
            margin-bottom: 0;
        }

        .stats-card i {
            font-size: 2rem;
            opacity: 0.3;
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

        .filter-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .filter-btn {
            padding: 8px 16px;
            border-radius: 20px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .filter-btn.active {
            background-color: var(--primary-red);
            color: white;
        }

        .filter-btn:not(.active) {
            background-color: #e9ecef;
            color: var(--text-dark);
        }

        .filter-btn:hover:not(.active) {
            background-color: #dee2e6;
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

        .btn-sm {
            padding: 4px 8px;
            font-size: 0.8rem;
            margin: 0 2px;
        }

        .search-box {
            position: relative;
            max-width: 300px;
        }

        .search-box input {
            padding-left: 35px;
            height: 40px;
            border-radius: 20px;
            border: 1px solid #dee2e6;
        }

        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn i {
            font-size: 1rem;
        }

        .btn-primary {
            background-color: var(--primary-red);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-red-hover);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(211, 47, 47, 0.3);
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

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .stats-card h3 {
                font-size: 1.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>
    <div class="welcome-header">
        <h1><i class="fas fa-envelope-open-text"></i><b>Newsletter Subscribers</b></h1>
        <p><i class="fas fa-users"></i>Manage your newsletter subscribers and email marketing campaigns</p>
    </div>

    <div class="container-fluid px-0">
        <?php if ($newsletter_status): ?>
            <div class="alert alert-<?= $newsletter_alert_type ?> alert-dismissible fade show" role="alert">
                <i class="fas <?= $newsletter_alert_type == 'success' ? 'fa-check-circle' : ($newsletter_alert_type == 'danger' ? 'fa-exclamation-circle' : 'fa-info-circle') ?> me-2"></i>
                <?= htmlspecialchars($newsletter_status); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3><?= $total_active + $total_unsubscribed ?></h3>
                            <p>Total Subscribers</p>
                        </div>
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3><?= $total_active ?></h3>
                            <p>Active Subscribers</p>
                        </div>
                        <i class="fas fa-check-circle text-success"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3><?= $total_verified ?></h3>
                            <p>Verified Emails</p>
                        </div>
                        <i class="fas fa-envelope-open text-info"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3><?= $total_unsubscribed ?></h3>
                            <p>Unsubscribed</p>
                        </div>
                        <i class="fas fa-times-circle text-danger"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add New Subscriber Section -->
        <?php if (!$editSubscriber): ?>
            <div class="card shadow-lg">
                <div class="card-header bg-success text-white" style="cursor: pointer;" onclick="toggleAddSubscriberForm()">
                    <h4 class="mb-0">
                        <i class="fas fa-plus-circle me-2"></i>
                        <span id="addSubscriberHeading">+ Add New Subscriber</span>
                        <i class="fas fa-chevron-down float-end" id="subscriberToggleIcon"></i>
                    </h4>
                </div>
                <div id="addSubscriberForm" class="card-body" style="display: none;">
                    <form method="POST" class="row g-3" id="addSubscriberFormElement">
                        <div class="col-md-6">
                            <label class="form-label required">
                                <i class="fas fa-user"></i>Full Name
                            </label>
                            <input type="text" 
                                   name="name" 
                                   class="form-control" 
                                   placeholder="Enter full name"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label required">
                                <i class="fas fa-envelope"></i>Email Address
                            </label>
                            <input type="email" 
                                   name="email" 
                                   class="form-control" 
                                   placeholder="email@example.com"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label required">
                                <i class="fas fa-toggle-on"></i>Status
                            </label>
                            <select name="status" class="form-select" required>
                                <option value="active">Active</option>
                                <option value="unsubscribed">Unsubscribed</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                <i class="fas fa-check-circle"></i>Verification Status
                            </label>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="verified" id="verified_add" value="1">
                                <label class="form-check-label" for="verified_add">
                                    Mark as verified
                                </label>
                            </div>
                        </div>

                        <div class="col-12">
                            <hr>
                            <div class="action-buttons">
                                <button type="submit" name="add" class="btn btn-success">
                                    <i class="fas fa-save me-2"></i>Add Subscriber
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="resetSubscriberForm()">
                                    <i class="fas fa-undo me-2"></i>Reset
                                </button>
                                <a href="users_management_front.php" class="btn btn-info ms-auto">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Edit Subscriber Section -->
        <?php if ($editSubscriber): ?>
            <div class="card shadow-lg">
                <div class="card-header bg-warning text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-edit me-2"></i>
                        Edit Subscriber: <?= htmlspecialchars($editSubscriber['email']) ?>
                    </h4>
                </div>
                <div class="card-body">
                    <form method="POST" class="row g-3">
                        <input type="hidden" name="id" value="<?= $editSubscriber['id'] ?>">

                        <div class="col-md-6">
                            <label class="form-label required">
                                <i class="fas fa-user"></i>Full Name
                            </label>
                            <input type="text" 
                                   name="name" 
                                   class="form-control" 
                                   placeholder="Enter full name"
                                   value="<?= htmlspecialchars($editSubscriber['name']) ?>"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label required">
                                <i class="fas fa-envelope"></i>Email Address
                            </label>
                            <input type="email" 
                                   name="email" 
                                   class="form-control" 
                                   placeholder="email@example.com"
                                   value="<?= htmlspecialchars($editSubscriber['email']) ?>"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label required">
                                <i class="fas fa-toggle-on"></i>Status
                            </label>
                            <select name="status" class="form-select" required>
                                <option value="active" <?= $editSubscriber['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="unsubscribed" <?= $editSubscriber['status'] == 'unsubscribed' ? 'selected' : '' ?>>Unsubscribed</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                <i class="fas fa-check-circle"></i>Verification Status
                            </label>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="verified" id="verified_edit" value="1" <?= $editSubscriber['verified'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="verified_edit">
                                    Verified subscriber
                                </label>
                            </div>
                            <?php if ($editSubscriber['verified_at']): ?>
                                <small class="text-muted d-block mt-1">
                                    <i class="fas fa-calendar-alt me-1"></i>Verified on: <?= date('Y-m-d H:i', strtotime($editSubscriber['verified_at'])) ?>
                                </small>
                            <?php endif; ?>
                        </div>

                        <div class="col-12">
                            <hr>
                            <div class="action-buttons">
                                <button type="submit" name="update" class="btn btn-warning">
                                    <i class="fas fa-sync-alt me-2"></i>Update Subscriber
                                </button>
                                <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-secondary">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                                <a href="users_management_front.php" class="btn btn-info ms-auto">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Subscribers List Card -->
        <div class="card shadow-lg">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="mb-0"><i class="fas fa-list me-2"></i>All Subscribers (<?= count($subscribers) ?>)</h4>
                <div class="d-flex gap-2 mt-2 mt-md-0">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <form method="GET" class="d-inline">
                            <input type="text" name="search" class="form-control" placeholder="Search by name or email..." value="<?= htmlspecialchars($search) ?>">
                            <?php if ($filter !== 'all'): ?>
                                <input type="hidden" name="filter" value="<?= $filter ?>">
                            <?php endif; ?>
                        </form>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-download me-1"></i>Export
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="?export=all">All Subscribers</a></li>
                            <li><a class="dropdown-item" href="?export=active">Active Only</a></li>
                            <li><a class="dropdown-item" href="?export=unsubscribed">Unsubscribed Only</a></li>
                            <li><a class="dropdown-item" href="?export=verified">Verified Only</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div class="card-body pb-0">
                <div class="filter-buttons">
                    <a href="?filter=all" class="filter-btn <?= $filter == 'all' ? 'active' : '' ?>">
                        <i class="fas fa-users me-1"></i>All
                    </a>
                    <a href="?filter=active" class="filter-btn <?= $filter == 'active' ? 'active' : '' ?>">
                        <i class="fas fa-check-circle me-1"></i>Active
                    </a>
                    <a href="?filter=unsubscribed" class="filter-btn <?= $filter == 'unsubscribed' ? 'active' : '' ?>">
                        <i class="fas fa-times-circle me-1"></i>Unsubscribed
                    </a>
                    <a href="?filter=verified" class="filter-btn <?= $filter == 'verified' ? 'active' : '' ?>">
                        <i class="fas fa-envelope-open me-1"></i>Verified
                    </a>
                    <a href="?filter=unverified" class="filter-btn <?= $filter == 'unverified' ? 'active' : '' ?>">
                        <i class="fas fa-envelope me-1"></i>Unverified
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th width="50">#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Verification</th>
                            <th>IP Address</th>
                            <th>Subscribed Date</th>
                            <th width="180">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subscribers)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                    <p class="text-muted">No subscribers found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                        
                        <?php foreach ($subscribers as $index => $sub): ?>
                            <tr>
                                <td><strong><?= $index + 1 ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($sub['name']) ?></strong>
                                </td>
                                <td>
                                    <a href="mailto:<?= htmlspecialchars($sub['email']) ?>" class="text-decoration-none">
                                        <?= htmlspecialchars($sub['email']) ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $sub['status'] == 'active' ? 'success' : 'danger' ?>">
                                        <i class="fas <?= $sub['status'] == 'active' ? 'fa-check-circle' : 'fa-times-circle' ?> me-1"></i>
                                        <?= ucfirst($sub['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $sub['verified'] ? 'success' : 'warning' ?>">
                                        <i class="fas <?= $sub['verified'] ? 'fa-check-circle' : 'fa-clock' ?> me-1"></i>
                                        <?= $sub['verified'] ? 'Verified' : 'Pending' ?>
                                    </span>
                                    <?php if ($sub['verified_at']): ?>
                                        <br><small class="text-muted"><?= date('Y-m-d', strtotime($sub['verified_at'])) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted"><?= htmlspecialchars($sub['ip_address'] ?? 'N/A') ?></small>
                                </td>
                                <td>
                                    <i class="far fa-calendar-alt me-2 text-muted"></i>
                                    <?= date('Y-m-d H:i', strtotime($sub['subscribed_at'])) ?>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <div class="d-flex gap-1">
                                            <a href="?edit=<?= $sub['id'] ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit me-1"></i>Edit
                                            </a>
                                            <?php if ($sub['status'] == 'active'): ?>
                                                <a href="?unsubscribe=<?= $sub['id'] ?>" 
                                                   class="btn btn-sm btn-info"
                                                   onclick="return confirm('Unsubscribe <?= htmlspecialchars($sub['email']) ?>?\nThey will stop receiving newsletters.')">
                                                    <i class="fas fa-ban me-1"></i>Unsubscribe
                                                </a>
                                            <?php else: ?>
                                                <a href="?resubscribe=<?= $sub['id'] ?>" 
                                                   class="btn btn-sm btn-success"
                                                   onclick="return confirm('Re-subscribe <?= htmlspecialchars($sub['email']) ?>?\nThey will start receiving newsletters again.')">
                                                    <i class="fas fa-redo me-1"></i>Resubscribe
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <a href="?delete=<?= $sub['id'] ?>" 
                                               class="btn btn-sm btn-danger w-100"
                                               onclick="return confirm('Delete subscriber: <?= htmlspecialchars($sub['email']) ?>?\n\nThis action cannot be undone!\nAll subscription data will be permanently removed.')">
                                                <i class="fas fa-trash me-1"></i>Delete
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card-footer bg-transparent">
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Showing <?= count($subscribers) ?> subscriber(s)
                    </small>
                    <div class="action-buttons">
                        <a href="send_newsletter.php" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i>Send Newsletter
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleAddSubscriberForm() {
            const form = document.getElementById('addSubscriberForm');
            const icon = document.getElementById('subscriberToggleIcon');
            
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

        function resetSubscriberForm() {
            const form = document.getElementById('addSubscriberFormElement');
            if (form) {
                form.reset();
                // Uncheck verified checkbox
                const verifiedCheckbox = form.querySelector('input[name="verified"]');
                if (verifiedCheckbox) {
                    verifiedCheckbox.checked = false;
                }
            }
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Auto-submit search on input
        const searchInput = document.querySelector('.search-box input');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.form.submit();
                }, 500);
            });
        }

        // Copy email to clipboard functionality
        function copyEmail(email) {
            navigator.clipboard.writeText(email).then(() => {
                alert('Email copied to clipboard!');
            });
        }
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php ob_end_flush(); ?>