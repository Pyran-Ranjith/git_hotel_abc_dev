<!-- manage_bookings_front.php -->
<?php
ob_start();
session_start();

// Check if user is logged in
if (!isset($_SESSION['admin'])) {
    header('Location: login_front.php');
    exit;
}

require '../config/database.php';

/* ================= DELETE BOOKING ================= */
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM bookings WHERE id=?");
    $stmt->execute([$_GET['delete']]);

    $_SESSION['alert_type'] = "danger";
    $_SESSION['status'] = "Booking deleted successfully!";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= ADD / UPDATE BOOKING ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['add'])) {
        $stmt = $pdo->prepare("INSERT INTO bookings 
            (customer_name, email, phone, check_in, check_out, room_type, guests, message, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $result = $stmt->execute([
            $_POST['customer_name'],
            $_POST['email'],
            $_POST['phone'],
            $_POST['check_in'],
            $_POST['check_out'],
            $_POST['room_type'],
            $_POST['guests'],
            $_POST['message'] ?? '',
            $_POST['status'] ?? 'pending'
        ]);

        $_SESSION['alert_type'] = $result ? "success" : "danger";
        $_SESSION['status'] = $result
            ? "Booking Added Successfully!"
            : "Booking Not Added! Something went wrong.";
    }

    if (isset($_POST['update'])) {
        $stmt = $pdo->prepare("UPDATE bookings SET
            customer_name=?,
            email=?,
            phone=?,
            check_in=?,
            check_out=?,
            room_type=?,
            guests=?,
            message=?,
            status=?
            WHERE id=?");

        $result = $stmt->execute([
            $_POST['customer_name'],
            $_POST['email'],
            $_POST['phone'],
            $_POST['check_in'],
            $_POST['check_out'],
            $_POST['room_type'],
            $_POST['guests'],
            $_POST['message'] ?? '',
            $_POST['status'],
            $_POST['id']
        ]);

        $_SESSION['alert_type'] = $result ? "info" : "danger";
        $_SESSION['status'] = $result
            ? "Booking Updated Successfully!"
            : "Update Failed! Please try again.";
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= FETCH EDIT DATA ================= */
$editBooking = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editBooking = $stmt->fetch();
}

/* ================= SESSION ALERT ================= */
$status = $_SESSION['status'] ?? '';
$alert_type = $_SESSION['alert_type'] ?? '';
unset($_SESSION['status'], $_SESSION['alert_type']);

/* ================= FETCH ALL BOOKINGS ================= */
$bookings = $pdo->query("SELECT * FROM bookings ORDER BY id DESC")->fetchAll();

/* ================= FETCH ROOMS FOR DROPDOWN ================= */
$rooms = $pdo->query("SELECT name FROM rooms WHERE status='Available' ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings | Red Lotus Bungalow</title>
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

        .table thead th {
            background-color: var(--primary-red);
            color: white;
            font-weight: 500;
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

        .btn-primary {
            background-color: var(--primary-red);
            border-color: var(--primary-red);
        }

        .btn-primary:hover {
            background-color: var(--primary-red-hover);
            border-color: var(--primary-red-hover);
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
        }

        .status-confirmed {
            background-color: #d4edda;
            color: #155724;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-cancelled {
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

        @media (max-width: 768px) {
            body {
                padding: 10px;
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

#addBookingForm {
    transition: all 0.3s ease;
}
</style>
</head>
<body>
    <div class="welcome-header">
        <h1><b>Manage Bookings</b></h1>
        <p>Add new bookings or manage existing reservations.</p>
    </div>

    <div class="container-fluid px-0">
        <?php if ($status): ?>
            <div class="alert alert-<?= $alert_type ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($status) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

<!-- Add New Booking Section -->
<div class="card shadow-lg">
    <div class="card-header bg-success text-white" style="cursor: pointer;" onclick="toggleAddBookingForm()">
        <h4 class="mb-0">
            <i class="fas fa-plus-circle me-2"></i>
            <span id="addBookingHeading">+ Add New Booking</span>
            <i class="fas fa-chevron-down float-end" id="bookingToggleIcon"></i>
        </h4>
    </div>
    <div id="addBookingForm" class="card-body" style="display: none;">
        <form method="POST" class="row g-3" onsubmit="return validateBookingDates()">
            <div class="col-md-4">
                <label class="form-label required"><b>Guest Name</b></label>
                <input type="text" name="customer_name" class="form-control" 
                       placeholder="Full name" required>
            </div>

            <div class="col-md-4">
                <label class="form-label required"><b>Email</b></label>
                <input type="email" name="email" class="form-control" 
                       placeholder="email@example.com" required>
            </div>

            <div class="col-md-4">
                <label class="form-label required"><b>Phone</b></label>
                <input type="text" name="phone" class="form-control" 
                       placeholder="+94 XXX XXX XXX" required>
            </div>

            <div class="col-md-3">
                <label class="form-label required"><b>Check-in Date</b></label>
                <input type="date" name="check_in" id="check_in" class="form-control" 
                       value="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="col-md-3">
                <label class="form-label required"><b>Check-out Date</b></label>
                <input type="date" name="check_out" id="check_out" class="form-control" 
                       value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
            </div>

            <div class="col-md-3">
                <label class="form-label required"><b>Room Type</b></label>
                <select name="room_type" class="form-control" required>
                    <option value="">Select Room</option>
                    <?php foreach ($rooms as $room): ?>
                        <option value="<?= htmlspecialchars($room['name']) ?>">
                            <?= htmlspecialchars($room['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label required"><b>Number of Guests</b></label>
                <input type="number" name="guests" class="form-control" 
                       min="1" max="10" value="2" required>
            </div>

            <div class="col-md-8">
                <label class="form-label"><b>Special Requests / Message</b></label>
                <textarea name="message" class="form-control" rows="2" 
                          placeholder="Any special requests..."></textarea>
            </div>

            <div class="col-md-4">
                <label class="form-label"><b>Status</b></label>
                <select name="status" class="form-control">
                    <option value="pending">Pending</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>

            <div class="col-12">
                <button type="submit" name="add" class="btn btn-success">
                    <i class="fas fa-save me-2"></i>Add Booking
                </button>
                <button type="button" class="btn btn-secondary" onclick="resetBookingForm()">
                    <i class="fas fa-undo me-2"></i>Reset
                </button>
            </div>
        </form>
    </div>
</div>

        <!-- Edit Booking Section (Shows only when editing) -->
        <?php if ($editBooking): ?>
        <div class="card shadow-lg">
            <div class="card-header bg-warning text-dark">
                <h4 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Booking #<?= $editBooking['id'] ?></h4>
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <input type="hidden" name="id" value="<?= $editBooking['id'] ?>">

                    <div class="col-md-4">
                        <label class="form-label required"><b>Guest Name</b></label>
                        <input type="text" name="customer_name" class="form-control"
                            value="<?= htmlspecialchars($editBooking['customer_name'] ?? '') ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label required"><b>Email</b></label>
                        <input type="email" name="email" class="form-control"
                            value="<?= htmlspecialchars($editBooking['email'] ?? '') ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label required"><b>Phone</b></label>
                        <input type="text" name="phone" class="form-control"
                            value="<?= htmlspecialchars($editBooking['phone'] ?? '') ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label required"><b>Check-in</b></label>
                        <input type="date" name="check_in" class="form-control"
                            value="<?= $editBooking['check_in'] ?? '' ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label required"><b>Check-out</b></label>
                        <input type="date" name="check_out" class="form-control"
                            value="<?= $editBooking['check_out'] ?? '' ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label required"><b>Room Type</b></label>
                        <select name="room_type" class="form-control" required>
                            <option value="">Select Room</option>
                            <?php foreach ($rooms as $room): ?>
                                <option value="<?= htmlspecialchars($room['name']) ?>"
                                    <?= ($editBooking['room_type'] ?? '') == $room['name'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($room['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label required"><b>Guests</b></label>
                        <input type="number" name="guests" class="form-control"
                            value="<?= $editBooking['guests'] ?? '' ?>" required>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label"><b>Message</b></label>
                        <textarea name="message" class="form-control" rows="2"><?= htmlspecialchars($editBooking['message'] ?? '') ?></textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label"><b>Status</b></label>
                        <select name="status" class="form-control">
                            <option value="pending" <?= ($editBooking['status'] ?? '') == 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="confirmed" <?= ($editBooking['status'] ?? '') == 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            <option value="cancelled" <?= ($editBooking['status'] ?? '') == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <div class="d-flex gap-2">
                            <button type="submit" name="update" class="btn btn-warning">
                                <i class="fas fa-update me-2"></i>Update Booking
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

        <!-- All Bookings List -->
        <div class="card shadow-lg">
            <div class="card-header bg-dark text-white">
                <h4 class="mb-0"><i class="fas fa-list me-2"></i>All Bookings (<?= count($bookings) ?>)</h4>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-primary">
                        <tr>
                            <th>#</th>
                            <th>Guest Details</th>
                            <th>Room</th>
                            <th>Guests</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Status</th>
                            <th width="200">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $index => $booking): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($booking['customer_name'] ?? '') ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($booking['email'] ?? '') ?></small><br>
                                    <small class="text-muted"><?= htmlspecialchars($booking['phone'] ?? '') ?></small>
                                </td>
                                <td><?= htmlspecialchars($booking['room_type'] ?? '') ?></td>
                                <td><?= htmlspecialchars($booking['guests'] ?? '') ?></td>
                                <td><?= htmlspecialchars($booking['check_in'] ?? '') ?></td>
                                <td><?= htmlspecialchars($booking['check_out'] ?? '') ?></td>
                                <td>
                                    <?php
                                    $status = $booking['status'] ?? 'pending';
                                    $statusClass = '';
                                    switch($status) {
                                        case 'confirmed':
                                            $statusClass = 'status-confirmed';
                                            break;
                                        case 'cancelled':
                                            $statusClass = 'status-cancelled';
                                            break;
                                        default:
                                            $statusClass = 'status-pending';
                                    }
                                    ?>
                                    <span class="status-badge <?= $statusClass ?>">
                                        <?= ucfirst($status) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="?edit=<?= $booking['id'] ?>" class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="?delete=<?= $booking['id'] ?>"
                                            class="btn btn-sm btn-danger"
                                            onclick="return confirm('Delete this booking?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                    
                                    <!-- Quick Status Update -->
                                    <div class="mt-1">
                                        <select class="form-select form-select-sm" 
                                                onchange="window.location.href='?update_status=1&id=<?= $booking['id'] ?>&status='+this.value">
                                            <option value="">Change Status</option>
                                            <option value="pending">⟳ Pending</option>
                                            <option value="confirmed">✓ Confirmed</option>
                                            <option value="cancelled">✗ Cancelled</option>
                                        </select>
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
        // Set minimum dates for check-in/check-out
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            const checkInInputs = document.querySelectorAll('input[name="check_in"]');
            const checkOutInputs = document.querySelectorAll('input[name="check_out"]');
            
            checkInInputs.forEach(input => {
                input.setAttribute('min', today);
            });
            
            checkOutInputs.forEach(input => {
                input.setAttribute('min', today);
            });
        });
    </script>

<script>
function toggleAddBookingForm() {
    const form = document.getElementById('addBookingForm');
    const icon = document.getElementById('bookingToggleIcon');
    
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

function resetBookingForm() {
    const form = document.querySelector('#addBookingForm form');
    form.reset();
    // Set default values
    const today = new Date();
    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    
    form.querySelector('input[name="check_in"]').value = today.toISOString().split('T')[0];
    form.querySelector('input[name="check_out"]').value = tomorrow.toISOString().split('T')[0];
    form.querySelector('input[name="guests"]').value = '2';
    form.querySelector('select[name="status"]').value = 'pending';
}

function validateBookingDates() {
    const checkIn = document.getElementById('check_in').value;
    const checkOut = document.getElementById('check_out').value;
    
    if (checkIn && checkOut) {
        const checkInDate = new Date(checkIn);
        const checkOutDate = new Date(checkOut);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (checkInDate < today) {
            alert('Check-in date cannot be in the past!');
            return false;
        }
        
        if (checkOutDate <= checkInDate) {
            alert('Check-out date must be after check-in date!');
            return false;
        }
        
        // Optional: Add maximum stay validation
        const maxStay = 30; // days
        const stayDuration = (checkOutDate - checkInDate) / (1000 * 60 * 60 * 24);
        if (stayDuration > maxStay) {
            alert(`Maximum stay cannot exceed ${maxStay} days!`);
            return false;
        }
    }
    
    return true;
}

// Optional: Add date picker restrictions
document.addEventListener('DOMContentLoaded', function() {
    const checkInInput = document.getElementById('check_in');
    const checkOutInput = document.getElementById('check_out');
    
    // Set min date to today for check-in
    const today = new Date().toISOString().split('T')[0];
    checkInInput.min = today;
    
    // Update check-out min date when check-in changes
    checkInInput.addEventListener('change', function() {
        checkOutInput.min = this.value;
        if (checkOutInput.value && checkOutInput.value <= this.value) {
            const nextDay = new Date(this.value);
            nextDay.setDate(nextDay.getDate() + 1);
            checkOutInput.value = nextDay.toISOString().split('T')[0];
        }
    });
    
    // Set initial min date for check-out
    if (checkOutInput.value) {
        checkOutInput.min = checkInInput.value;
    }
});
</script>
</body>
</html>