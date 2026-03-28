<?php
ob_start();
session_start();
require './config/database.php';

$id = 0;
if (isset($_GET['id'])) {
    $id = $_GET['id'];
}

// Fetch room details
$stmt = $pdo->prepare("SELECT * FROM rooms WHERE status='Available' AND id = ?");
$stmt->execute([$id]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);

// If room not found, redirect
if (!$room) {
    header('Location: index.php');
    exit;
}

// Fetch general settings
$settings_stmt = $pdo->query("SELECT * FROM general_settings WHERE id = 1");
$settings = $settings_stmt->fetch(PDO::FETCH_ASSOC);

// Fetch all rooms for dropdown
$rooms_stmt = $pdo->query("SELECT id, name FROM rooms WHERE status='Available' ORDER BY name");
$all_rooms = $rooms_stmt->fetchAll();

// Process booking form submission
$booking_error = '';
$booking_success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_now'])) {
    $errors = [];

    $customer_name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $check_in = $_POST['check_in'] ?? '';
    $check_out = $_POST['check_out'] ?? '';
    $room_id = $_POST['room_type'] ?? '';
    $guests = $_POST['guests'] ?? '';
    $message = trim($_POST['message'] ?? '');

    // Get room details
    $room_stmt = $pdo->prepare("SELECT name, price FROM rooms WHERE id = ?");
    $room_stmt->execute([$room_id]);
    $selected_room = $room_stmt->fetch();

    if (empty($customer_name)) $errors[] = "Name is required";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
    if (empty($phone)) $errors[] = "Phone number is required";
    if (empty($check_in)) $errors[] = "Check-in date is required";
    if (empty($check_out)) $errors[] = "Check-out date is required";

    if ($check_in && $check_out) {
        $check_in_date = new DateTime($check_in);
        $check_out_date = new DateTime($check_out);
        $today = new DateTime();
        $today->setTime(0, 0, 0);

        if ($check_in_date < $today) $errors[] = "Check-in cannot be in the past";
        if ($check_out_date <= $check_in_date) $errors[] = "Check-out must be after check-in";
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
                $selected_room['name'],
                $guests,
                $message
            ]);

            if ($result) {
                $_SESSION['booking_success'] = true;
                header('Location: rooms_details_front.php?id=' . $id . '&success=1');
                exit;
            } else {
                $booking_error = "Failed to submit booking. Please try again.";
            }
        } catch (PDOException $e) {
            $booking_error = "Database error. Please try again.";
        }
    } else {
        $booking_error = implode("<br>", $errors);
    }
}

if (isset($_GET['success'])) {
    $booking_success = true;
    $success_message = "Booking submitted successfully! We'll contact you shortly.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($room['name']) ?> | <?= htmlspecialchars($settings['site_name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        .playfair {
            font-family: 'Playfair Display', serif;
        }

        .bg-tropical {
            background: linear-gradient(135deg, #0B3B3B 0%, #1B5E5E 100%);
            position: relative;
            overflow-x: hidden;
        }

        .bg-tropical::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><path fill="rgba(255,255,255,0.03)" d="M50,0 L100,50 L50,100 L0,50 Z"/></svg>');
            background-size: 50px 50px;
            pointer-events: none;
        }

        .card-tropical {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 32px;
            transition: all 0.3s ease;
        }

        .card-tropical:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .btn-tropical {
            background: linear-gradient(135deg, #0B3B3B 0%, #1B5E5E 100%);
            transition: all 0.3s ease;
        }

        .btn-tropical:hover {
            background: linear-gradient(135deg, #1B5E5E 0%, #0B3B3B 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(11, 59, 59, 0.3);
        }

        .input-tropical {
            border: 2px solid #E5E7EB;
            transition: all 0.3s ease;
            border-radius: 20px;
        }

        .input-tropical:focus {
            border-color: #0B3B3B;
            box-shadow: 0 0 0 4px rgba(11, 59, 59, 0.1);
            outline: none;
            transform: translateY(-1px);
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.3);
            color: #155724;
        }

        .alert-error {
            background: rgba(220, 53, 69, 0.1);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #721c24;
        }

        .feature-icon {
            transition: all 0.3s ease;
        }

        .feature-icon:hover {
            transform: scale(1.05);
            background: rgba(11, 59, 59, 0.05);
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #F0F0F0;
        }

        ::-webkit-scrollbar-thumb {
            background: #0B3B3B;
            border-radius: 4px;
        }
    </style>
</head>

<body class="bg-tropical min-h-screen py-12 px-4">
    <div class="max-w-7xl mx-auto relative z-10">

        <!-- Image and Title on same line -->
        <div class="text-center mb-12">
            <div class="inline-flex items-center gap-2 bg-white/20 backdrop-blur px-6 py-2 rounded-full mb-4">
                <i data-lucide="sun" class="w-4 h-4 text-white"></i>
                <span class="text-white text-sm font-semibold">Tropical Paradise</span>
            </div>
        </div>
        <div class="flex justify-center items-center gap-4 flex-wrap">
            <img src="./assets/images/<?= htmlspecialchars($settings['logo_icon_path']) ?>"
                alt="Logo"
                class="h-12 w-auto md:h-16">
            <h3 class="text-5xl md:text-6xl playfair font-bold text-white mb-0">
                <?= htmlspecialchars($settings['site_name']) ?>
            </h3>
        </div>

        <!-- Header -->
        <div class="text-center mb-12">
            <!-- <div class="inline-flex items-center gap-2 bg-white/20 backdrop-blur px-6 py-2 rounded-full mb-4">
                <i data-lucide="sun" class="w-4 h-4 text-white"></i>
                <span class="text-white text-sm font-semibold">Tropical Paradise</span>
            </div> -->
            <!-- <h1 class="text-5xl md:text-6xl playfair font-bold text-white mb-4">
                <?= htmlspecialchars($settings['site_name']) ?>
            </h1> -->
            <!-- <div class="w-24 h-0.5 bg-white/50 mx-auto rounded-full"></div> -->
            <div class="w-96 h-0.5 bg-white/50 mx-auto rounded-full"></div>
            <p class="text-white/80 mt-4 text-lg">Discover your perfect tropical escape</p>
        </div>

        <!-- Messages -->
        <?php if ($booking_success): ?>
            <div class="max-w-2xl mx-auto mb-8">
                <div class="alert-success p-4 rounded-2xl">
                    <div class="flex items-center gap-3">
                        <i data-lucide="check-circle" class="w-5 h-5 text-green-600"></i>
                        <p><?= htmlspecialchars($success_message) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($booking_error): ?>
            <div class="max-w-2xl mx-auto mb-8">
                <div class="alert-error p-4 rounded-2xl">
                    <div class="flex items-center gap-3">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                        <p><?= $booking_error ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Two Column Layout -->
        <div class="grid lg:grid-cols-2 gap-8">

            <!-- LEFT SIDE: Room Image & Features -->
            <div class="space-y-6">
                <!-- Main Room Image -->
                <div class="card-tropical overflow-hidden rounded-3xl">
                    <div class="relative">
                        <img src="assets/images/<?= htmlspecialchars($room['image']) ?>"
                            alt="<?= htmlspecialchars($room['name']) ?>"
                            class="w-full h-[400px] object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent"></div>
                        <div class="absolute bottom-4 left-4 bg-white/90 backdrop-blur px-4 py-2 rounded-full">
                            <span class="text-teal-700 font-semibold">Featured Room</span>
                        </div>
                    </div>
                </div>

                <!-- Room Amenities -->
                <div class="card-tropical p-6">
                    <h2 class="text-2xl playfair font-bold text-gray-800 mb-4 flex items-center gap-2">
                        <i data-lucide="spa" class="w-6 h-6 text-teal-600"></i>
                        Room Amenities
                    </h2>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl feature-icon">
                            <i data-lucide="wifi" class="w-4 h-4 text-teal-600"></i>
                            <span class="text-sm text-gray-700">Free High-Speed WiFi</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl feature-icon">
                            <i data-lucide="tv" class="w-4 h-4 text-teal-600"></i>
                            <span class="text-sm text-gray-700">Smart TV</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl feature-icon">
                            <i data-lucide="wind" class="w-4 h-4 text-teal-600"></i>
                            <span class="text-sm text-gray-700">Air Conditioning</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl feature-icon">
                            <i data-lucide="droplets" class="w-4 h-4 text-teal-600"></i>
                            <span class="text-sm text-gray-700">Mini Bar</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl feature-icon">
                            <i data-lucide="bath" class="w-4 h-4 text-teal-600"></i>
                            <span class="text-sm text-gray-700">Luxury Bathroom</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl feature-icon">
                            <i data-lucide="coffee" class="w-4 h-4 text-teal-600"></i>
                            <span class="text-sm text-gray-700">Coffee Machine</span>
                        </div>
                    </div>
                </div>

                <!-- Why Choose This Room -->
                <div class="card-tropical p-6">
                    <h2 class="text-2xl playfair font-bold text-gray-800 mb-4 flex items-center gap-2">
                        <i data-lucide="heart" class="w-6 h-6 text-teal-600"></i>
                        Why Guests Love This Room
                    </h2>
                    <div class="space-y-3">
                        <div class="flex items-start gap-3">
                            <i data-lucide="check-circle" class="w-5 h-5 text-teal-600 mt-0.5"></i>
                            <p class="text-gray-600">Stunning tropical views from private balcony</p>
                        </div>
                        <div class="flex items-start gap-3">
                            <i data-lucide="check-circle" class="w-5 h-5 text-teal-600 mt-0.5"></i>
                            <p class="text-gray-600">Spacious layout with premium furnishings</p>
                        </div>
                        <div class="flex items-start gap-3">
                            <i data-lucide="check-circle" class="w-5 h-5 text-teal-600 mt-0.5"></i>
                            <p class="text-gray-600">24/7 room service and concierge</p>
                        </div>
                        <div class="flex items-start gap-3">
                            <i data-lucide="check-circle" class="w-5 h-5 text-teal-600 mt-0.5"></i>
                            <p class="text-gray-600">Complimentary breakfast included</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT SIDE: Room Details & Booking Form -->
            <div class="card-tropical p-8">
                <div class="text-center mb-8">
                    <span class="inline-block px-4 py-1 bg-teal-100 text-teal-700 rounded-full text-sm font-semibold mb-3">Available Now</span>
                    <h2 class="text-3xl playfair font-bold text-gray-800 mb-2"><?= htmlspecialchars($room['name']) ?></h2>
                    <div class="flex items-center justify-center gap-2 mt-2">
                        <i data-lucide="star" class="w-4 h-4 text-yellow-500 fill-current"></i>
                        <i data-lucide="star" class="w-4 h-4 text-yellow-500 fill-current"></i>
                        <i data-lucide="star" class="w-4 h-4 text-yellow-500 fill-current"></i>
                        <i data-lucide="star" class="w-4 h-4 text-yellow-500 fill-current"></i>
                        <i data-lucide="star" class="w-4 h-4 text-yellow-500 fill-current"></i>
                        <span class="text-gray-500 text-sm ml-2">(128 reviews)</span>
                    </div>
                </div>

                <!-- Room Details Cards -->
                <div class="grid grid-cols-2 gap-4 mb-8">
                    <div class="bg-gray-50 rounded-xl p-4 text-center">
                        <i data-lucide="tag" class="w-5 h-5 text-teal-600 mx-auto mb-2"></i>
                        <p class="text-xs text-gray-500">Price per night</p>
                        <p class="text-xl font-bold text-teal-700">Rs. <?= number_format($room['price'], 0) ?></p>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-4 text-center">
                        <i data-lucide="users" class="w-5 h-5 text-teal-600 mx-auto mb-2"></i>
                        <p class="text-xs text-gray-500">Max Capacity</p>
                        <p class="text-xl font-bold text-gray-800"><?= $room['capacity'] ?> Guests</p>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-4 text-center">
                        <i data-lucide="layers" class="w-5 h-5 text-teal-600 mx-auto mb-2"></i>
                        <p class="text-xs text-gray-500">Room Type</p>
                        <p class="text-base font-semibold text-gray-800"><?= htmlspecialchars($room['type']) ?></p>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-4 text-center">
                        <i data-lucide="circle" class="w-5 h-5 text-teal-600 mx-auto mb-2"></i>
                        <p class="text-xs text-gray-500">Status</p>
                        <p class="text-base font-semibold text-green-600"><?= htmlspecialchars($room['status']) ?></p>
                    </div>
                </div>

                <!-- Description -->
                <div class="mb-8">
                    <h3 class="text-lg font-semibold text-gray-800 mb-2 flex items-center gap-2">
                        <i data-lucide="align-left" class="w-4 h-4 text-teal-600"></i>
                        Description
                    </h3>
                    <p class="text-gray-600 leading-relaxed"><?= htmlspecialchars($room['description']) ?></p>
                </div>

                <!-- Booking Form -->
                <div class="border-t border-gray-200 pt-6">
                    <h3 class="text-xl playfair font-bold text-gray-800 mb-4 flex items-center gap-2">
                        <i data-lucide="calendar-check" class="w-5 h-5 text-teal-600"></i>
                        Book This Room
                    </h3>

                    <form method="POST" action="" class="space-y-4" id="bookingForm">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Full Name</label>
                            <div class="relative">
                                <i data-lucide="user" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                                <input type="text" name="name" required
                                    value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                                    class="input-tropical w-full pl-10 pr-4 py-3 rounded-2xl"
                                    placeholder="John Doe">
                            </div>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Email</label>
                                <div class="relative">
                                    <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                                    <input type="email" name="email" required
                                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                        class="input-tropical w-full pl-10 pr-4 py-3 rounded-2xl"
                                        placeholder="john@example.com">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Phone</label>
                                <div class="relative">
                                    <i data-lucide="phone" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                                    <input type="tel" name="phone" required
                                        value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                                        class="input-tropical w-full pl-10 pr-4 py-3 rounded-2xl"
                                        placeholder="+94 XX XXX XXXX">
                                </div>
                            </div>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Check-in Date</label>
                                <input type="date" name="check_in" id="check_in" required
                                    value="<?= htmlspecialchars($_POST['check_in'] ?? date('Y-m-d')) ?>"
                                    class="input-tropical w-full px-4 py-3 rounded-2xl">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Check-out Date</label>
                                <input type="date" name="check_out" id="check_out" required
                                    value="<?= htmlspecialchars($_POST['check_out'] ?? date('Y-m-d', strtotime('+1 day'))) ?>"
                                    class="input-tropical w-full px-4 py-3 rounded-2xl">
                            </div>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Select Room</label>
                                <select name="room_type" required class="input-tropical w-full px-4 py-3 rounded-2xl">
                                    <?php foreach ($all_rooms as $room_option): ?>
                                        <option value="<?= $room_option['id'] ?>" <?= ($room_option['id'] == $id) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($room_option['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Number of Guests</label>
                                <select name="guests" required class="input-tropical w-full px-4 py-3 rounded-2xl">
                                    <option value="1">1 Guest</option>
                                    <option value="2" selected>2 Guests</option>
                                    <option value="3">3 Guests</option>
                                    <option value="4">4 Guests</option>
                                    <option value="5">5 Guests</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Special Requests</label>
                            <textarea name="message" rows="2"
                                class="input-tropical w-full px-4 py-3 rounded-2xl resize-none"
                                placeholder="Any special requests..."><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" name="book_now"
                            class="btn-tropical w-full text-white font-bold py-4 rounded-2xl transition-all flex items-center justify-center gap-2">
                            <i data-lucide="check-circle" class="w-5 h-5"></i>
                            Book This Room
                        </button>

                        <div class="text-center pt-4">
                            <a href="index.php" class="inline-flex items-center gap-2 text-gray-500 hover:text-teal-600 transition group">
                                <i data-lucide="arrow-left" class="w-4 h-4 group-hover:-translate-x-1 transition"></i>
                                <span>Back to Home</span>
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        // Date validation
        const today = new Date().toISOString().split('T')[0];
        const checkIn = document.getElementById('check_in');
        const checkOut = document.getElementById('check_out');

        if (checkIn) checkIn.min = today;
        if (checkOut) {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            checkOut.min = tomorrow.toISOString().split('T')[0];
        }

        checkIn?.addEventListener('change', function() {
            const nextDay = new Date(this.value);
            nextDay.setDate(nextDay.getDate() + 1);
            checkOut.min = nextDay.toISOString().split('T')[0];
            if (checkOut.value <= this.value) {
                checkOut.value = nextDay.toISOString().split('T')[0];
            }
        });

        // Form validation
        document.getElementById('bookingForm')?.addEventListener('submit', function(e) {
            const checkInVal = checkIn?.value;
            const checkOutVal = checkOut?.value;

            if (checkInVal && checkOutVal && checkOutVal <= checkInVal) {
                e.preventDefault();
                alert('Check-out date must be after check-in date');
                return false;
            }
            return true;
        });
    </script>
</body>

</html>
<?php ob_end_flush(); ?>