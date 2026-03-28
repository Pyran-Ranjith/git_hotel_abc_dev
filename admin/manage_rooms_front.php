<!-- manage_rooms_front.php -->
<?php
ob_start();
session_start();

// Check if user is logged in
if (!isset($_SESSION['admin'])) {
    header('Location: login_front.php');
    exit;
}

require '../config/database.php';

/* ================= DELETE ROOM ================= */
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM rooms WHERE id=?");
    $stmt->execute([$_GET['delete']]);

    $_SESSION['room_alert_type'] = "danger";
    $_SESSION['room_status'] = "Room deleted successfully!";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= ADD / UPDATE ROOM ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['add'])) {
        $stmt = $pdo->prepare("INSERT INTO rooms 
            (name, price, description, type, status, capacity, image)
            VALUES (?, ?, ?, ?, ?, ?, ?)");

        $result = $stmt->execute([
            $_POST['name'],
            $_POST['price'],
            $_POST['description'],
            $_POST['type'],
            $_POST['status'],
            $_POST['capacity'],
            $_POST['image']
        ]);

        $_SESSION['room_alert_type'] = $result ? "success" : "danger";
        $_SESSION['room_status'] = $result
            ? "Room Successfully Submitted!"
            : "Room Not Submitted! Something went wrong.";
    }

    if (isset($_POST['update'])) {
        $stmt = $pdo->prepare("UPDATE rooms SET
            name=?,
            price=?,
            description=?,
            type=?,
            status=?,
            capacity=?,
            image=?
            WHERE id=?");

        $result = $stmt->execute([
            $_POST['name'],
            $_POST['price'],
            $_POST['description'],
            $_POST['type'],
            $_POST['status'],
            $_POST['capacity'],
            $_POST['image'],
            $_POST['id']
        ]);

        $_SESSION['room_alert_type'] = $result ? "info" : "danger";
        $_SESSION['room_status'] = $result
            ? "Room Updated Successfully!"
            : "Update Failed! Please try again.";
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= UPDATE STATUS AJAX HANDLER ================= */
if (isset($_GET['update_status'])) {
    $stmt = $pdo->prepare("UPDATE rooms SET status=? WHERE id=?");
    $result = $stmt->execute([$_GET['status'], $_GET['id']]);

    if ($result) {
        $_SESSION['room_alert_type'] = "success";
        $_SESSION['room_status'] = "Status updated to " . $_GET['status'];
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= FETCH EDIT DATA ================= */
$editRoom = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editRoom = $stmt->fetch();
}

/* ================= SESSION ALERT ================= */
$room_status = $_SESSION['room_status'] ?? '';
$room_alert_type = $_SESSION['room_alert_type'] ?? '';
unset($_SESSION['room_status'], $_SESSION['room_alert_type']);

/* ================= FETCH ROOMS ================= */
$rooms = $pdo->query("SELECT * FROM rooms ORDER BY id DESC")->fetchAll();

/* ================= ROOM TYPES FOR DROPDOWN ================= */
$roomTypes = ['Standard', 'Deluxe', 'Superior', 'Family Suite', 'Honeymoon Suite', 'Executive'];
$statusOptions = ['Available', 'Booked', 'Maintenance'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rooms | Red Lotus Bungalow</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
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

        .welcome-header p {
            color: var(--text-light);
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

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
            white-space: nowrap;
        }

        .status-available {
            background-color: #d4edda;
            color: #155724;
        }

        .status-booked {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-maintenance {
            background-color: #f8d7da;
            color: #721c24;
        }

        .form-label {
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .required:after {
            content: " *";
            color: var(--primary-red);
        }

        .price-input-group {
            position: relative;
        }

        .price-input-group:before {
            content: "$";
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-weight: 600;
            color: var(--text-dark);
            z-index: 1;
        }

        .price-input-group input {
            padding-left: 25px;
        }

        .room-image-preview {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 4px;
            background-color: #f8f9fa;
        }

        .no-image-placeholder {
            width: 40px;
            height: 40px;
            background-color: #f8f9fa;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #adb5bd;
            font-size: 0.7rem;
        }

        .btn-group-vertical {
            gap: 3px;
        }

        /* Remove any transition effects that might cause flickering */
        .table,
        .table * {
            transition: none !important;
        }

        /* Ensure images load smoothly */
        img {
            opacity: 1;
            transition: opacity 0.1s ease;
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

    <style>
        .card-header {
            transition: background-color 0.3s ease;
        }

        .card-header:hover {
            background-color: #218838 !important;
        }

        #addRoomForm {
            transition: all 0.3s ease;
        }
    </style>
</head>

<body>
    <div class="welcome-header">
        <h1><b><i class="fas fa-bed me-2"></i>Manage Rooms</b></h1>
        <p><i class="fas fa-hotel me-2"></i>Add, edit, or remove room listings from your inventory.</p>
    </div>

    <div class="container-fluid px-0">
        <?php if ($room_status): ?>
            <div class="alert alert-<?= $room_alert_type ?> alert-dismissible fade show" role="alert">
                <i class="fas <?= $room_alert_type == 'success' ? 'fa-check-circle' : ($room_alert_type == 'danger' ? 'fa-exclamation-circle' : 'fa-info-circle') ?> me-2"></i>
                <?= htmlspecialchars($room_status); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Add New Room Section -->
        <div class="card shadow-lg">
            <div class="card-header bg-success text-white" style="cursor: pointer;" onclick="toggleAddRoomForm()">
                <h4 class="mb-0">
                    <i class="fas fa-plus-circle me-2"></i>
                    <span id="addRoomHeading">+ Add New Room</span>
                    <i class="fas fa-chevron-down float-end" id="toggleIcon"></i>
                </h4>
            </div>
            <div id="addRoomForm" class="card-body" style="display: none;">
                <form method="POST" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label required"><b><i class="fas fa-tag me-2"></i>Room Name</b></label>
                        <input type="text" name="name" class="form-control"
                            placeholder="e.g., Deluxe Ocean View"
                            value="New Room" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label required"><b><i class="fas fa-dollar-sign me-2"></i>Price per Night</b></label>
                        <div class="price-input-group">
                            <input type="number" name="price" class="form-control"
                                placeholder="150" min="0" step="0.01"
                                value="150.00" required>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label required"><b><i class="fas fa-align-left me-2"></i>Description</b></label>
                        <input type="text" name="description" class="form-control"
                            placeholder="Brief description of the room"
                            value="Spacious room with modern amenities" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label required"><b><i class="fas fa-building me-2"></i>Room Type</b></label>
                        <select name="type" class="form-control" required>
                            <option value="">Select Type</option>
                            <?php foreach ($roomTypes as $type): ?>
                                <option value="<?= $type ?>" <?= $type == 'Deluxe' ? 'selected' : '' ?>>
                                    <?= $type ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label required"><b><i class="fas fa-circle me-2"></i>Status</b></label>
                        <select name="status" class="form-control" required>
                            <option value="">Select Status</option>
                            <?php foreach ($statusOptions as $status): ?>
                                <option value="<?= $status ?>" <?= $status == 'Available' ? 'selected' : '' ?>>
                                    <?= $status ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label required"><b><i class="fas fa-users me-2"></i>Capacity</b></label>
                        <input type="number" name="capacity" class="form-control"
                            placeholder="2" min="1" max="10"
                            value="2" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label required"><b><i class="fas fa-image me-2"></i>Image URL</b></label>
                        <input type="text" name="image" class="form-control"
                            placeholder="room.jpg"
                            value="room.jpg" required>
                        <small class="text-muted"><i class="fas fa-info-circle me-1"></i>Enter image filename</small>
                    </div>

                    <div class="col-12">
                        <hr>
                        <button type="submit" name="add" class="btn btn-success">
                            <i class="fas fa-save me-2"></i>Add Room
                        </button>
                        <button type="reset" class="btn btn-secondary" onclick="resetForm(event)">
                            <i class="fas fa-undo me-2"></i>Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Room Section (Shows only when editing) -->
        <?php if ($editRoom): ?>
            <div class="card shadow-lg">
                <div class="card-header bg-warning text-dark">
                    <h4 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Room #<?= $editRoom['id'] ?> - <?= htmlspecialchars($editRoom['name']) ?></h4>
                </div>
                <div class="card-body">
                    <form method="POST" class="row g-3">
                        <input type="hidden" name="id" value="<?= $editRoom['id'] ?>">

                        <div class="col-md-4">
                            <label class="form-label required"><b><i class="fas fa-tag me-2"></i>Room Name</b></label>
                            <input type="text" name="name" class="form-control"
                                value="<?= htmlspecialchars($editRoom['name'] ?? '') ?>" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label required"><b><i class="fas fa-dollar-sign me-2"></i>Price per Night</b></label>
                            <div class="price-input-group">
                                <input type="number" name="price" class="form-control"
                                    min="0" step="0.01"
                                    value="<?= htmlspecialchars($editRoom['price'] ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label required"><b><i class="fas fa-align-left me-2"></i>Description</b></label>
                            <input type="text" name="description" class="form-control"
                                value="<?= htmlspecialchars($editRoom['description'] ?? '') ?>" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label required"><b><i class="fas fa-building me-2"></i>Room Type</b></label>
                            <select name="type" class="form-control" required>
                                <option value="">Select Type</option>
                                <?php foreach ($roomTypes as $type): ?>
                                    <option value="<?= $type ?>" <?= ($editRoom['type'] ?? '') == $type ? 'selected' : '' ?>>
                                        <?= $type ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label required"><b><i class="fas fa-circle me-2"></i>Status</b></label>
                            <select name="status" class="form-control" required>
                                <option value="">Select Status</option>
                                <?php foreach ($statusOptions as $status): ?>
                                    <option value="<?= $status ?>" <?= ($editRoom['status'] ?? '') == $status ? 'selected' : '' ?>>
                                        <?= $status ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label required"><b><i class="fas fa-users me-2"></i>Capacity</b></label>
                            <input type="number" name="capacity" class="form-control"
                                min="1" max="10"
                                value="<?= htmlspecialchars($editRoom['capacity'] ?? '') ?>" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label required"><b><i class="fas fa-image me-2"></i>Image URL</b></label>
                            <input type="text" name="image" class="form-control"
                                value="<?= htmlspecialchars($editRoom['image'] ?? '') ?>" required>
                        </div>

                        <div class="col-12">
                            <hr>
                            <div class="d-flex gap-2">
                                <button type="submit" name="update" class="btn btn-warning">
                                    <i class="fas fa-sync-alt me-2"></i>Update Room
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

        <!-- All Rooms List -->
        <div class="card shadow-lg">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><i class="fas fa-list me-2"></i>All Rooms (<?= count($rooms) ?>)</h4>
                <span class="badge bg-light text-dark">
                    <i class="fas fa-bed me-1"></i><?= count($rooms) ?> Total
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th width="50">#</th>
                            <th>Room Details</th>
                            <th>Type</th>
                            <th>Price</th>
                            <th>Capacity</th>
                            <th>Status</th>
                            <th width="60">Image</th>
                            <th width="140">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rooms as $index => $room): ?>
                            <tr>
                                <td><strong><?= $index + 1 ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($room['name']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($room['description']) ?></small>
                                </td>
                                <td><span class="badge bg-info"><?= htmlspecialchars($room['type']) ?></span></td>
                                <td><strong>$<?= htmlspecialchars($room['price']) ?></strong></td>
                                <td><i class="fas fa-user me-1"></i> <?= htmlspecialchars($room['capacity']) ?></td>
                                <td>
                                    <?php
                                    $status = $room['status'] ?? 'Available';
                                    $statusClass = '';
                                    $statusIcon = '';
                                    switch ($status) {
                                        case 'Available':
                                            $statusClass = 'status-available';
                                            $statusIcon = 'fa-check-circle';
                                            break;
                                        case 'Booked':
                                            $statusClass = 'status-booked';
                                            $statusIcon = 'fa-calendar-check';
                                            break;
                                        default:
                                            $statusClass = 'status-maintenance';
                                            $statusIcon = 'fa-tools';
                                    }
                                    ?>
                                    <span class="status-badge <?= $statusClass ?>">
                                        <i class="fas <?= $statusIcon ?> me-1"></i>
                                        <?= ucfirst($status) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $imagePath = '../images/rooms/' . htmlspecialchars($room['image']);
                                    if (!empty($room['image']) && file_exists($imagePath)):
                                    ?>
                                        <img src="<?= $imagePath ?>"
                                            alt="<?= htmlspecialchars($room['name']) ?>"
                                            class="room-image-preview"
                                            loading="lazy">
                                    <?php else: ?>
                                        <div class="no-image-placeholder">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <a href="?edit=<?= $room['id'] ?>" class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit me-1"></i>Edit
                                        </a>
                                        <a href="?delete=<?= $room['id'] ?>"
                                            class="btn btn-sm btn-danger"
                                            onclick="return confirm('Delete room: <?= htmlspecialchars($room['name']) ?>?')">
                                            <i class="fas fa-trash me-1"></i>Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        // Smooth image loading
        document.querySelectorAll('.room-image-preview').forEach(img => {
            img.addEventListener('error', function() {
                this.style.display = 'none';
                this.parentElement.innerHTML = '<div class="no-image-placeholder"><i class="fas fa-image"></i></div>';
            });
        });

        // Confirm before reset
        document.querySelector('button[type="reset"]')?.addEventListener('click', function(e) {
            if (!confirm('Reset all form fields?')) {
                e.preventDefault();
            }
        });
    </script>

    <script>
        function toggleAddRoomForm() {
            const form = document.getElementById('addRoomForm');
            const icon = document.getElementById('toggleIcon');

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

        function resetForm(event) {
            event.preventDefault();
            const form = document.querySelector('#addRoomForm form');
            form.reset();
            // Set default values
            form.querySelector('input[name="name"]').value = 'New Room';
            form.querySelector('input[name="price"]').value = '150.00';
            form.querySelector('input[name="description"]').value = 'Spacious room with modern amenities';
            form.querySelector('select[name="type"]').value = 'Deluxe';
            form.querySelector('select[name="status"]').value = 'Available';
            form.querySelector('input[name="capacity"]').value = '2';
            form.querySelector('input[name="image"]').value = 'room.jpg';
        }
    </script>
</body>

</html>