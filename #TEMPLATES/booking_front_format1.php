<?php
ob_start();
session_start();

require_once 'config/database.php';

// Fetch available rooms for dropdown
$stmt = $pdo->query("SELECT id, name, price, capacity, description FROM rooms WHERE status = 'Available' ORDER BY name");
$rooms = $stmt->fetchAll();

// Fetch room types for display
$roomTypes = [];
foreach ($rooms as $room) {
    $roomTypes[] = $room['name'];
}
$roomTypes = array_unique($roomTypes);

// Process booking form submission
$booking_success = false;
$booking_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_now'])) {
    // Validate form data
    $errors = [];
    
    $customer_name = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $check_in = $_POST['check_in'] ?? '';
    $check_out = $_POST['check_out'] ?? '';
    $room_type = $_POST['room_type'] ?? '';
    $guests = intval($_POST['guests'] ?? 1);
    $message = trim($_POST['message'] ?? '');
    
    // Validation
    if (empty($customer_name)) {
        $errors[] = "Guest name is required";
    } elseif (strlen($customer_name) < 2) {
        $errors[] = "Guest name must be at least 2 characters";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($phone)) {
        $errors[] = "Phone number is required";
    }
    
    if (empty($check_in)) {
        $errors[] = "Check-in date is required";
    }
    
    if (empty($check_out)) {
        $errors[] = "Check-out date is required";
    }
    
    if (empty($room_type)) {
        $errors[] = "Please select a room type";
    }
    
    // Date validation
    if ($check_in && $check_out) {
        $check_in_date = new DateTime($check_in);
        $check_out_date = new DateTime($check_out);
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        
        if ($check_in_date < $today) {
            $errors[] = "Check-in date cannot be in the past";
        }
        
        if ($check_out_date <= $check_in_date) {
            $errors[] = "Check-out date must be after check-in date";
        }
        
        $stay_duration = $check_in_date->diff($check_out_date)->days;
        if ($stay_duration > 30) {
            $errors[] = "Maximum stay cannot exceed 30 days";
        }
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO bookings 
                (customer_name, email, phone, check_in, check_out, room_type, guests, message, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
            
            $result = $stmt->execute([
                $customer_name,
                $email,
                $phone,
                $check_in,
                $check_out,
                $room_type,
                $guests,
                $message
            ]);
            
            if ($result) {
                $booking_id = $pdo->lastInsertId();
                $_SESSION['booking_success'] = true;
                $_SESSION['booking_message'] = "Booking request submitted successfully! Your booking reference #" . $booking_id . ". We'll contact you shortly to confirm.";
                header('Location: booking_front.php?success=1');
                exit;
            } else {
                $booking_error = "Failed to submit booking. Please try again.";
            }
        } catch (PDOException $e) {
            $booking_error = "Database error. Please try again later.";
            error_log("Booking error: " . $e->getMessage());
        }
    } else {
        $booking_error = implode("<br>", $errors);
    }
}

// Check for success message
if (isset($_GET['success'])) {
    $booking_success = true;
    $success_message = $_SESSION['booking_message'] ?? "Booking request submitted successfully! We'll contact you shortly.";
    unset($_SESSION['booking_success'], $_SESSION['booking_message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Your Stay | Hotel Abc</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-red: #D32F2F;
            --primary-red-hover: #B71C1C;
            --primary-green: #28a745;
            --primary-green-hover: #218838;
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .booking-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .booking-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .booking-header h1 {
            font-size: 2.5rem;
            color: white;
            margin-bottom: 10px;
        }

        .booking-header p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.1rem;
        }

        .booking-card {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow-card);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .booking-card-header {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-green-hover));
            color: white;
            padding: 20px 30px;
        }

        .booking-card-header h2 {
            margin: 0;
            font-size: 1.5rem;
        }

        .booking-card-header h2 i {
            margin-right: 10px;
        }

        .booking-card-body {
            padding: 30px;
        }

        .form-label {
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 8px;
        }

        .form-label i {
            color: var(--primary-green);
            margin-right: 8px;
            width: 20px;
        }

        .required:after {
            content: " *";
            color: var(--primary-red);
        }

        .form-control, .form-select {
            height: 48px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(40, 167, 69, 0.1);
            outline: none;
        }

        textarea.form-control {
            height: auto;
            min-height: 100px;
        }

        .btn-book {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-green-hover));
            color: white;
            padding: 14px 40px;
            font-size: 1.1rem;
            font-weight: 600;
            border: none;
            border-radius: 50px;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-book:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(40, 167, 69, 0.4);
        }

        .btn-book:active {
            transform: translateY(0);
        }

        .room-info {
            background: var(--bg-light);
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
        }

        .room-info h4 {
            color: var(--primary-green);
            margin-bottom: 10px;
        }

        .room-features {
            list-style: none;
            padding: 0;
            margin: 10px 0 0 0;
        }

        .room-features li {
            display: inline-block;
            margin-right: 15px;
            font-size: 0.85rem;
            color: var(--text-light);
        }

        .room-features li i {
            color: var(--primary-green);
            margin-right: 5px;
        }

        .price-tag {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-green);
        }

        .alert-success-custom {
            background-color: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 20px;
        }

        .alert-danger-custom {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 20px;
        }

        .back-home {
            text-align: center;
            margin-top: 20px;
        }

        .back-home a {
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .back-home a:hover {
            transform: translateX(-5px);
        }

        @media (max-width: 768px) {
            body {
                padding: 20px 15px;
            }
            
            .booking-header h1 {
                font-size: 1.8rem;
            }
            
            .booking-card-body {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="booking-container">
        <div class="booking-header">
            <h1><i class="fas fa-hotel me-2"></i>Hotel Abc</h1>
            <p>Experience luxury and comfort - Book your dream stay today</p>
        </div>

        <?php if ($booking_success): ?>
            <div class="alert-success-custom">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>

        <?php if ($booking_error): ?>
            <div class="alert-danger-custom">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= $booking_error ?>
            </div>
        <?php endif; ?>

        <div class="booking-card">
            <div class="booking-card-header">
                <h2><i class="fas fa-calendar-check"></i> Book Your Stay</h2>
            </div>
            <div class="booking-card-body">
                <form method="POST" action="" id="bookingForm" onsubmit="return validateBookingForm()">
                    <div class="row g-4">
                        <!-- Personal Information -->
                        <div class="col-12">
                            <h4 class="mb-3" style="color: var(--primary-green);">
                                <i class="fas fa-user-circle me-2"></i>Personal Information
                            </h4>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label required">
                                <i class="fas fa-user"></i>Full Name
                            </label>
                            <input type="text" 
                                   name="customer_name" 
                                   class="form-control" 
                                   placeholder="Enter your full name"
                                   value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>"
                                   required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label required">
                                <i class="fas fa-envelope"></i>Email Address
                            </label>
                            <input type="email" 
                                   name="email" 
                                   class="form-control" 
                                   placeholder="email@example.com"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                   required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label required">
                                <i class="fas fa-phone"></i>Phone Number
                            </label>
                            <input type="tel" 
                                   name="phone" 
                                   class="form-control" 
                                   placeholder="+94 XX XXX XXXX"
                                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                                   required>
                        </div>

                        <!-- Booking Details -->
                        <div class="col-12 mt-3">
                            <h4 class="mb-3" style="color: var(--primary-green);">
                                <i class="fas fa-calendar-alt me-2"></i>Booking Details
                            </h4>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label required">
                                <i class="fas fa-calendar-check"></i>Check-in Date
                            </label>
                            <input type="date" 
                                   name="check_in" 
                                   id="check_in" 
                                   class="form-control" 
                                   value="<?= htmlspecialchars($_POST['check_in'] ?? date('Y-m-d')) ?>"
                                   required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label required">
                                <i class="fas fa-calendar-times"></i>Check-out Date
                            </label>
                            <input type="date" 
                                   name="check_out" 
                                   id="check_out" 
                                   class="form-control" 
                                   value="<?= htmlspecialchars($_POST['check_out'] ?? date('Y-m-d', strtotime('+1 day'))) ?>"
                                   required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label required">
                                <i class="fas fa-bed"></i>Room Type
                            </label>
                            <select name="room_type" id="room_type" class="form-select" required>
                                <option value="">Select a room</option>
                                <?php foreach ($roomTypes as $roomType): ?>
                                    <option value="<?= htmlspecialchars($roomType) ?>" 
                                        <?= ($_POST['room_type'] ?? '') == $roomType ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($roomType) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label required">
                                <i class="fas fa-users"></i>Number of Guests
                            </label>
                            <input type="number" 
                                   name="guests" 
                                   class="form-control" 
                                   min="1" 
                                   max="10" 
                                   value="<?= htmlspecialchars($_POST['guests'] ?? '2') ?>"
                                   required>
                        </div>

                        <div class="col-12">
                            <label class="form-label">
                                <i class="fas fa-comment"></i>Special Requests / Message
                            </label>
                            <textarea name="message" 
                                      class="form-control" 
                                      rows="3" 
                                      placeholder="Any special requests, preferences, or additional information..."><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                        </div>

                        <!-- Room Information Display -->
                        <div class="col-12">
                            <div class="room-info" id="roomInfo" style="display: none;">
                                <h4><i class="fas fa-info-circle"></i> Room Information</h4>
                                <p id="roomDescription"></p>
                                <ul class="room-features" id="roomFeatures">
                                    <li><i class="fas fa-users"></i> <span id="roomCapacity"></span> Guests</li>
                                    <li><i class="fas fa-tag"></i> <span id="roomPrice"></span></li>
                                </ul>
                            </div>
                        </div>

                        <div class="col-12">
                            <hr>
                            <button type="submit" name="book_now" class="btn-book">
                                <i class="fas fa-check-circle me-2"></i>Book Now
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="back-home">
            <a href="index.php">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </div>
    </div>

    <script>
        // Room data for dynamic display
        const roomData = <?php 
            $data = [];
            foreach ($rooms as $room) {
                $data[$room['name']] = [
                    'description' => $room['description'],
                    'capacity' => $room['capacity'],
                    'price' => $room['price']
                ];
            }
            echo json_encode($data);
        ?>;

        // Display room info when room type is selected
        document.getElementById('room_type').addEventListener('change', function() {
            const roomType = this.value;
            const roomInfo = document.getElementById('roomInfo');
            const roomDescription = document.getElementById('roomDescription');
            const roomCapacity = document.getElementById('roomCapacity');
            const roomPrice = document.getElementById('roomPrice');
            
            if (roomType && roomData[roomType]) {
                roomDescription.textContent = roomData[roomType].description;
                roomCapacity.textContent = roomData[roomType].capacity;
                roomPrice.textContent = 'Rs. ' + roomData[roomType].price + '/night';
                roomInfo.style.display = 'block';
            } else {
                roomInfo.style.display = 'none';
            }
        });

        // Trigger change if room is pre-selected
        if (document.getElementById('room_type').value) {
            document.getElementById('room_type').dispatchEvent(new Event('change'));
        }

        // Date validation
        const checkInInput = document.getElementById('check_in');
        const checkOutInput = document.getElementById('check_out');
        const today = new Date().toISOString().split('T')[0];
        
        checkInInput.min = today;
        checkOutInput.min = today;
        
        checkInInput.addEventListener('change', function() {
            checkOutInput.min = this.value;
            if (checkOutInput.value && checkOutInput.value <= this.value) {
                const nextDay = new Date(this.value);
                nextDay.setDate(nextDay.getDate() + 1);
                checkOutInput.value = nextDay.toISOString().split('T')[0];
            }
        });

        function validateBookingForm() {
            const checkIn = document.getElementById('check_in').value;
            const checkOut = document.getElementById('check_out').value;
            const roomType = document.getElementById('room_type').value;
            const guests = parseInt(document.getElementById('guests').value);
            
            if (checkIn && checkOut) {
                const checkInDate = new Date(checkIn);
                const checkOutDate = new Date(checkOut);
                const todayDate = new Date();
                todayDate.setHours(0, 0, 0, 0);
                
                if (checkInDate < todayDate) {
                    alert('Check-in date cannot be in the past!');
                    return false;
                }
                
                if (checkOutDate <= checkInDate) {
                    alert('Check-out date must be after check-in date!');
                    return false;
                }
                
                const stayDuration = (checkOutDate - checkInDate) / (1000 * 60 * 60 * 24);
                if (stayDuration > 30) {
                    alert('Maximum stay cannot exceed 30 days!');
                    return false;
                }
            }
            
            if (!roomType) {
                alert('Please select a room type!');
                return false;
            }
            
            if (roomType && roomData[roomType]) {
                const maxCapacity = roomData[roomType].capacity;
                if (guests > maxCapacity) {
                    alert(`Maximum capacity for ${roomType} is ${maxCapacity} guests!`);
                    return false;
                }
            }
            
            return true;
        }
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php ob_end_flush(); ?>