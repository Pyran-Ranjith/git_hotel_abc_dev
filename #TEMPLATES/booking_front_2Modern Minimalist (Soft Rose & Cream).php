<?php
ob_start();
session_start();
require './config/database.php';

$stmt = $pdo->query("SELECT * FROM rooms WHERE status='Available'");
$rooms = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM general_settings WHERE id = 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

$site_names_arr = explode(' ', $settings['site_name']);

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
    $room_stmt = $pdo->prepare("SELECT name, price, description, capacity FROM rooms WHERE id = ?");
    $room_stmt->execute([$room_id]);
    $room = $room_stmt->fetch();
    
    if (!$room) {
        $errors[] = "Invalid room selection";
    }
    
    // Validation
    if (empty($customer_name)) $errors[] = "Name is required";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
    if (empty($phone)) $errors[] = "Phone number is required";
    if (empty($check_in)) $errors[] = "Check-in date is required";
    if (empty($check_out)) $errors[] = "Check-out date is required";
    
    // Date validation
    if ($check_in && $check_out) {
        $check_in_date = new DateTime($check_in);
        $check_out_date = new DateTime($check_out);
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        
        if ($check_in_date < $today) $errors[] = "Check-in cannot be in the past";
        if ($check_out_date <= $check_in_date) $errors[] = "Check-out must be after check-in";
        
        $stay_duration = $check_in_date->diff($check_out_date)->days;
        if ($stay_duration > 30) $errors[] = "Maximum stay is 30 days";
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
                $room['name'],
                $guests,
                $message
            ]);
            
            if ($result) {
                $booking_id = $pdo->lastInsertId();
                $_SESSION['booking_success'] = true;
                $_SESSION['booking_message'] = "Booking #$booking_id submitted! We'll contact you shortly.";
                header('Location: booking_front.php?success=1');
                exit;
            } else {
                $booking_error = "Failed to submit booking. Please try again.";
            }
        } catch (PDOException $e) {
            $booking_error = "Database error. Please try again.";
            error_log("Booking error: " . $e->getMessage());
        }
    } else {
        $booking_error = implode("<br>", $errors);
    }
}

// Check for success message
if (isset($_GET['success'])) {
    $booking_success = true;
    $success_message = $_SESSION['booking_message'] ?? "Booking submitted successfully! We'll contact you shortly.";
    unset($_SESSION['booking_success'], $_SESSION['booking_message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Your Stay | <?= htmlspecialchars($settings['site_name']) ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        .playfair {
            font-family: 'Playfair Display', serif;
        }
        
        .bg-gradient-soft {
            background: linear-gradient(135deg, #FFF5F5 0%, #FFE8E8 100%);
        }
        
        .card-modern {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(212, 175, 55, 0.2);
        }
        
        .input-modern {
            border: 2px solid #F3F4F6;
            transition: all 0.3s ease;
            background: #FFFFFF;
        }
        
        .input-modern:focus {
            border-color: #D4AF37;
            box-shadow: 0 0 0 4px rgba(212, 175, 55, 0.1);
            transform: translateY(-2px);
            outline: none;
        }
        
        .btn-modern {
            background: linear-gradient(135deg, #D4AF37 0%, #B8942E 100%);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(212, 175, 55, 0.3);
        }
        
        .btn-modern:active {
            transform: translateY(0);
        }
        
        .room-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .room-card:hover {
            transform: translateX(5px);
            background: #FFF5F5;
        }
        
        .room-card.selected {
            border: 2px solid #D4AF37;
            background: #FFF5F5;
        }
        
        .floating-label {
            transition: all 0.3s ease;
        }
        
        .input-group:focus-within .floating-label {
            transform: translateY(-20px);
            font-size: 0.75rem;
            color: #D4AF37;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #F3F4F6;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #D4AF37;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #B8942E;
        }
        
        /* Alert animations */
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert-animate {
            animation: slideDown 0.3s ease;
        }
    </style>
</head>
<body class="bg-gradient-soft min-h-screen py-12 px-4">
    <div class="max-w-7xl mx-auto">
        <!-- Header Section -->
        <div class="text-center mb-12">
            <span class="inline-block px-4 py-1 bg-gold-100 text-gold-600 rounded-full text-sm font-semibold mb-4">Book Your Stay</span>
            <h1 class="text-5xl md:text-6xl playfair font-bold text-gray-800 mb-4">
                <?= htmlspecialchars($settings['site_name']) ?>
            </h1>
            <div class="w-24 h-0.5 bg-gradient-to-r from-gold-400 to-gold-600 mx-auto rounded-full"></div>
            <p class="text-gray-500 mt-4 text-lg max-w-2xl mx-auto">
                Experience elegance and comfort in the heart of paradise
            </p>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($booking_success): ?>
            <div class="max-w-2xl mx-auto mb-8 alert-animate">
                <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-r-xl shadow-sm">
                    <div class="flex items-center">
                        <i data-lucide="check-circle" class="text-green-500 w-6 h-6 mr-3"></i>
                        <p class="text-green-700 font-medium"><?= htmlspecialchars($success_message) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($booking_error): ?>
            <div class="max-w-2xl mx-auto mb-8 alert-animate">
                <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-xl shadow-sm">
                    <div class="flex items-center">
                        <i data-lucide="alert-circle" class="text-red-500 w-6 h-6 mr-3"></i>
                        <p class="text-red-700 font-medium"><?= $booking_error ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Main Content - Two Column Layout -->
        <div class="grid lg:grid-cols-2 gap-8">
            
            <!-- LEFT COLUMN - Room Selection & Features -->
            <div class="space-y-6">
                <!-- Featured Rooms Section -->
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                    <div class="bg-gradient-to-r from-gold-50 to-gold-100 px-6 py-4 border-b border-gold-200">
                        <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                            <i data-lucide="bed" class="w-5 h-5 text-gold-500"></i>
                            Our Premium Rooms
                        </h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <?php 
                        $featured_rooms = array_slice($rooms, 0, 4);
                        foreach ($featured_rooms as $room): 
                        ?>
                        <div class="room-card bg-gray-50 rounded-xl p-4 transition-all" data-room-id="<?= $room['id'] ?>" data-room-name="<?= htmlspecialchars($room['name']) ?>" data-room-price="<?= $room['price'] ?>" data-room-capacity="<?= $room['capacity'] ?>" data-room-desc="<?= htmlspecialchars($room['description']) ?>">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <h3 class="font-bold text-gray-800 text-lg"><?= htmlspecialchars($room['name']) ?></h3>
                                    <p class="text-gray-500 text-sm mt-1"><?= htmlspecialchars($room['description']) ?></p>
                                    <div class="flex items-center gap-4 mt-3">
                                        <span class="text-xs text-gray-500 flex items-center gap-1">
                                            <i data-lucide="users" class="w-3 h-3"></i> <?= $room['capacity'] ?> Guests
                                        </span>
                                        <span class="text-xs text-gray-500 flex items-center gap-1">
                                            <i data-lucide="wifi" class="w-3 h-3"></i> Free WiFi
                                        </span>
                                        <span class="text-xs text-gray-500 flex items-center gap-1">
                                            <i data-lucide="coffee" class="w-3 h-3"></i> Breakfast
                                        </span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-gold-600 font-bold text-xl">Rs. <?= number_format($room['price'], 0) ?></div>
                                    <div class="text-gray-400 text-xs">per night</div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Why Choose Us Section -->
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                    <div class="bg-gradient-to-r from-gold-50 to-gold-100 px-6 py-4 border-b border-gold-200">
                        <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                            <i data-lucide="star" class="w-5 h-5 text-gold-500"></i>
                            Why Choose Us
                        </h2>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="text-center p-4 bg-gray-50 rounded-xl">
                                <i data-lucide="crown" class="w-8 h-8 text-gold-500 mx-auto mb-2"></i>
                                <p class="font-semibold text-gray-800">Best Price</p>
                                <p class="text-xs text-gray-500">Direct booking benefits</p>
                            </div>
                            <div class="text-center p-4 bg-gray-50 rounded-xl">
                                <i data-lucide="clock" class="w-8 h-8 text-gold-500 mx-auto mb-2"></i>
                                <p class="font-semibold text-gray-800">Instant Confirm</p>
                                <p class="text-xs text-gray-500">WhatsApp notification</p>
                            </div>
                            <div class="text-center p-4 bg-gray-50 rounded-xl">
                                <i data-lucide="shield" class="w-8 h-8 text-gold-500 mx-auto mb-2"></i>
                                <p class="font-semibold text-gray-800">Secure Booking</p>
                                <p class="text-xs text-gray-500">SSL encrypted</p>
                            </div>
                            <div class="text-center p-4 bg-gray-50 rounded-xl">
                                <i data-lucide="headphones" class="w-8 h-8 text-gold-500 mx-auto mb-2"></i>
                                <p class="font-semibold text-gray-800">24/7 Support</p>
                                <p class="text-xs text-gray-500">Dedicated team</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN - Booking Form -->
            <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
                <div class="bg-gradient-to-r from-gold-400 to-gold-600 p-1">
                    <div class="bg-white p-8">
                        <div class="text-center mb-8">
                            <h2 class="text-3xl playfair font-bold text-gray-800 mb-2">Reservation Details</h2>
                            <p class="text-gray-500">Fill in your information to secure your stay</p>
                        </div>

                        <form method="POST" action="" class="space-y-5" id="bookingForm">
                            <!-- Name Field -->
                            <div class="relative input-group">
                                <label class="floating-label absolute -top-2 left-3 bg-white px-1 text-xs font-semibold text-gray-500">Full Name</label>
                                <div class="relative">
                                    <i data-lucide="user" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                                    <input type="text" 
                                           name="name" 
                                           required 
                                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                                           class="input-modern w-full pl-10 pr-4 py-3 rounded-xl border-2 focus:border-gold-400 transition"
                                           placeholder="John Doe">
                                </div>
                            </div>

                            <!-- Email & Phone Row -->
                            <div class="grid md:grid-cols-2 gap-4">
                                <div class="relative input-group">
                                    <label class="floating-label absolute -top-2 left-3 bg-white px-1 text-xs font-semibold text-gray-500">Email Address</label>
                                    <div class="relative">
                                        <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                                        <input type="email" 
                                               name="email" 
                                               required 
                                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                               class="input-modern w-full pl-10 pr-4 py-3 rounded-xl border-2 focus:border-gold-400 transition"
                                               placeholder="john@example.com">
                                    </div>
                                </div>
                                <div class="relative input-group">
                                    <label class="floating-label absolute -top-2 left-3 bg-white px-1 text-xs font-semibold text-gray-500">Phone Number</label>
                                    <div class="relative">
                                        <i data-lucide="phone" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                                        <input type="tel" 
                                               name="phone" 
                                               required 
                                               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                                               class="input-modern w-full pl-10 pr-4 py-3 rounded-xl border-2 focus:border-gold-400 transition"
                                               placeholder="+94 XX XXX XXXX">
                                    </div>
                                </div>
                            </div>

                            <!-- Check-in & Check-out Row -->
                            <div class="grid md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Check-in Date</label>
                                    <input type="date" 
                                           name="check_in" 
                                           id="check_in"
                                           required 
                                           value="<?= htmlspecialchars($_POST['check_in'] ?? date('Y-m-d')) ?>"
                                           class="input-modern w-full px-4 py-3 rounded-xl border-2 focus:border-gold-400 transition">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Check-out Date</label>
                                    <input type="date" 
                                           name="check_out" 
                                           id="check_out"
                                           required 
                                           value="<?= htmlspecialchars($_POST['check_out'] ?? date('Y-m-d', strtotime('+1 day'))) ?>"
                                           class="input-modern w-full px-4 py-3 rounded-xl border-2 focus:border-gold-400 transition">
                                </div>
                            </div>

                            <!-- Room & Guests Row -->
                            <div class="grid md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Select Room</label>
                                    <select name="room_type" id="roomSelect" required class="input-modern w-full px-4 py-3 rounded-xl border-2 focus:border-gold-400 transition">
                                        <option value="">Choose a room</option>
                                        <?php foreach ($rooms as $room): ?>
                                            <option value="<?= $room['id'] ?>" 
                                                    data-price="<?= $room['price'] ?>"
                                                    data-capacity="<?= $room['capacity'] ?>"
                                                    <?= ($_POST['room_type'] ?? '') == $room['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($room['name']) ?> - Rs. <?= number_format($room['price'], 0) ?>/night
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Number of Guests</label>
                                    <select name="guests" id="guestsSelect" required class="input-modern w-full px-4 py-3 rounded-xl border-2 focus:border-gold-400 transition">
                                        <option value="1" <?= ($_POST['guests'] ?? '') == '1' ? 'selected' : '' ?>>1 Guest</option>
                                        <option value="2" <?= ($_POST['guests'] ?? '') == '2' ? 'selected' : '' ?>>2 Guests</option>
                                        <option value="3" <?= ($_POST['guests'] ?? '') == '3' ? 'selected' : '' ?>>3 Guests</option>
                                        <option value="4" <?= ($_POST['guests'] ?? '') == '4' ? 'selected' : '' ?>>4 Guests</option>
                                        <option value="5" <?= ($_POST['guests'] ?? '') == '5' ? 'selected' : '' ?>>5 Guests</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Room Info Display -->
                            <div id="roomInfo" class="hidden bg-gold-50 p-4 rounded-xl border border-gold-200">
                                <div class="flex items-start gap-3">
                                    <i data-lucide="info" class="w-5 h-5 text-gold-600 mt-0.5"></i>
                                    <div>
                                        <p class="text-sm text-gray-700"><strong>Room Description:</strong> <span id="roomDescription"></span></p>
                                        <p class="text-sm text-gray-700 mt-2"><strong>Max Capacity:</strong> <span id="roomCapacity"></span> guests</p>
                                        <p class="text-sm text-gold-600 mt-2"><strong>Price:</strong> Rs. <span id="roomPrice"></span>/night</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Special Requests -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Special Requests</label>
                                <textarea name="message" 
                                          rows="3" 
                                          class="input-modern w-full px-4 py-3 rounded-xl border-2 focus:border-gold-400 transition resize-none"
                                          placeholder="Any special requests, dietary needs, or preferences..."><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" 
                                    name="book_now" 
                                    class="btn-modern w-full text-white font-bold py-4 rounded-xl transition-all duration-300 flex items-center justify-center gap-2">
                                <i data-lucide="check-circle" class="w-5 h-5"></i>
                                <span>Confirm Booking</span>
                            </button>

                            <!-- Back Link -->
                            <div class="text-center pt-4">
                                <a href="index.php" class="inline-flex items-center gap-2 text-gray-500 hover:text-gold-600 transition group">
                                    <i data-lucide="arrow-left" class="w-4 h-4 group-hover:-translate-x-1 transition"></i>
                                    <span>Back to Home</span>
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();
        
        // Room data for dynamic display
        const roomData = {};
        <?php foreach ($rooms as $room): ?>
            roomData[<?= $room['id'] ?>] = {
                name: '<?= addslashes($room['name']) ?>',
                description: '<?= addslashes($room['description']) ?>',
                capacity: <?= $room['capacity'] ?>,
                price: <?= $room['price'] ?>
            };
        <?php endforeach; ?>
        
        // Room selection handler
        const roomSelect = document.getElementById('roomSelect');
        const roomInfo = document.getElementById('roomInfo');
        const roomDescription = document.getElementById('roomDescription');
        const roomCapacity = document.getElementById('roomCapacity');
        const roomPrice = document.getElementById('roomPrice');
        const guestsSelect = document.getElementById('guestsSelect');
        
        function updateRoomInfo() {
            const roomId = roomSelect.value;
            if (roomId && roomData[roomId]) {
                roomDescription.textContent = roomData[roomId].description;
                roomCapacity.textContent = roomData[roomId].capacity;
                roomPrice.textContent = roomData[roomId].price.toLocaleString();
                roomInfo.classList.remove('hidden');
                
                // Update guest limit
                const maxGuests = roomData[roomId].capacity;
                guestsSelect.innerHTML = '';
                for(let i = 1; i <= Math.min(maxGuests, 5); i++) {
                    const option = document.createElement('option');
                    option.value = i;
                    option.textContent = i + (i === 1 ? ' Guest' : ' Guests');
                    if (i === 2 && maxGuests >= 2) option.selected = true;
                    guestsSelect.appendChild(option);
                }
                
                // Add "more than 5" option if capacity > 5
                if (maxGuests > 5) {
                    const option = document.createElement('option');
                    option.value = maxGuests;
                    option.textContent = maxGuests + ' Guests (Max)';
                    guestsSelect.appendChild(option);
                }
            } else {
                roomInfo.classList.add('hidden');
            }
        }
        
        roomSelect.addEventListener('change', updateRoomInfo);
        
        // Trigger on page load if room selected
        if (roomSelect.value) {
            updateRoomInfo();
        }
        
        // Date validation
        const today = new Date().toISOString().split('T')[0];
        const checkIn = document.getElementById('check_in');
        const checkOut = document.getElementById('check_out');
        
        if(checkIn) {
            checkIn.min = today;
        }
        if(checkOut) {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            checkOut.min = tomorrow.toISOString().split('T')[0];
        }
        
        checkIn?.addEventListener('change', function() {
            const nextDay = new Date(this.value);
            nextDay.setDate(nextDay.getDate() + 1);
            checkOut.min = nextDay.toISOString().split('T')[0];
            if(checkOut.value <= this.value) {
                checkOut.value = nextDay.toISOString().split('T')[0];
            }
        });
        
        // Form validation
        document.getElementById('bookingForm')?.addEventListener('submit', function(e) {
            const checkInVal = checkIn?.value;
            const checkOutVal = checkOut?.value;
            const roomSelectVal = roomSelect?.value;
            const guestsVal = guestsSelect?.value;
            
            if(!roomSelectVal) {
                e.preventDefault();
                alert('Please select a room');
                return false;
            }
            
            if(guestsVal && roomSelectVal && roomData[roomSelectVal]) {
                const maxCapacity = roomData[roomSelectVal].capacity;
                if(parseInt(guestsVal) > maxCapacity) {
                    e.preventDefault();
                    alert(`Maximum capacity for this room is ${maxCapacity} guests. Please adjust the number of guests or choose a different room.`);
                    return false;
                }
            }
            
            if(checkInVal && checkOutVal && checkOutVal <= checkInVal) {
                e.preventDefault();
                alert('Check-out date must be after check-in date');
                return false;
            }
            
            return true;
        });
        
        // Room card click handler
        document.querySelectorAll('.room-card').forEach(card => {
            card.addEventListener('click', function() {
                const roomId = this.dataset.roomId;
                if(roomId) {
                    roomSelect.value = roomId;
                    updateRoomInfo();
                    // Scroll to form
                    document.querySelector('.bg-white.rounded-2xl.shadow-2xl').scrollIntoView({ behavior: 'smooth', block: 'start' });
                    // Add highlight effect
                    roomSelect.classList.add('ring-2', 'ring-gold-400');
                    setTimeout(() => {
                        roomSelect.classList.remove('ring-2', 'ring-gold-400');
                    }, 1000);
                }
            });
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>