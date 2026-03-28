<?php
ob_start();
session_start();
require './config/database.php';

$stmt = $pdo->query("SELECT * FROM rooms WHERE status='Available'");
$rooms = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM general_settings WHERE id = 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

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
    
    $room_stmt = $pdo->prepare("SELECT name, price, description, capacity FROM rooms WHERE id = ?");
    $room_stmt->execute([$room_id]);
    $room = $room_stmt->fetch();
    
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
                $customer_name, $email, $phone, $check_in, $check_out, 
                $room['name'], $guests, $message
            ]);
            
            if ($result) {
                $_SESSION['booking_success'] = true;
                header('Location: booking_front.php?success=1');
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
    <title>Book Your Stay | <?= htmlspecialchars($settings['site_name']) ?></title>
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
        
        .room-card-tropical {
            transition: all 0.3s ease;
            cursor: pointer;
            border-radius: 20px;
            background: #F9F9F9;
        }
        
        .room-card-tropical:hover {
            background: #E8F5E9;
            transform: translateX(5px);
        }
        
        .room-card-tropical.selected {
            background: #C8E6C9;
            border-left: 4px solid #0B3B3B;
        }
        
        .wave-bg {
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%230B3B3B" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,165.3C1248,149,1344,107,1392,85.3L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
            background-repeat: no-repeat;
            background-position: bottom;
            background-size: cover;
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
            transform: scale(1.1);
        }
    </style>
</head>
<body class="bg-tropical min-h-screen py-12 px-4">
    <div class="max-w-7xl mx-auto relative z-10">
<!-- Header -->
<div class="text-center mb-12">
    <div class="inline-flex items-center gap-2 bg-white/20 backdrop-blur px-6 py-2 rounded-full mb-4">
        <i data-lucide="sun" class="w-4 h-4 text-white"></i>
        <span class="text-white text-sm font-semibold">Paradise Awaits</span>
    </div>
    
    <!-- Image and Title on same line -->
    <div class="flex justify-center items-center gap-4 flex-wrap">
        <img src="./assets/images/<?= htmlspecialchars($settings['logo_icon_path']) ?>" 
             alt="Logo" 
             class="h-12 w-auto md:h-16">
        <h3 class="text-5xl md:text-6xl playfair font-bold text-white mb-0">
            <?= htmlspecialchars($settings['site_name']) ?>
        </h3>
    </div>
    
    <div class="w-24 h-0.5 bg-white/50 mx-auto rounded-full mt-4"></div>
    <p class="text-white/80 mt-4 text-lg">Escape to tropical bliss and serenity</p>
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
            
            <!-- LEFT COLUMN - Tropical Paradise Sidebar -->
            <div class="space-y-6">
                <!-- Tropical Paradise Header -->
                <div class="card-tropical p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <i data-lucide="umbrella" class="w-8 h-8 text-teal-600"></i>
                        <h2 class="text-3xl playfair font-bold text-gray-800">Tropical Paradise</h2>
                    </div>
                    <p class="text-gray-600 mb-6">Immerse yourself in the beauty of nature with our exclusive tropical experience.</p>
                    
                    <!-- Featured Rooms -->
                    <div class="space-y-4 mb-6">
                        <h3 class="font-semibold text-gray-700 text-lg">Our Tropical Suites</h3>
                        <?php 
                        $featured_rooms = array_slice($rooms, 0, 3);
                        foreach ($featured_rooms as $room): 
                        ?>
                        <div class="room-card-tropical p-4 transition-all" 
                             data-room-id="<?= $room['id'] ?>" 
                             data-room-name="<?= htmlspecialchars($room['name']) ?>" 
                             data-room-price="<?= $room['price'] ?>" 
                             data-room-capacity="<?= $room['capacity'] ?>" 
                             data-room-desc="<?= htmlspecialchars($room['description']) ?>">
                            <div class="flex justify-between items-center">
                                <div>
                                    <h4 class="font-bold text-gray-800"><?= htmlspecialchars($room['name']) ?></h4>
                                    <div class="flex items-center gap-3 mt-1">
                                        <span class="text-xs text-gray-500 flex items-center gap-1">
                                            <i data-lucide="users" class="w-3 h-3"></i> <?= $room['capacity'] ?> Guests
                                        </span>
                                        <span class="text-xs text-gray-500 flex items-center gap-1">
                                            <i data-lucide="waves" class="w-3 h-3"></i> Ocean View
                                        </span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-teal-600 font-bold">Rs. <?= number_format($room['price'], 0) ?></div>
                                    <div class="text-gray-400 text-xs">/night</div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Tropical Amenities -->
                <div class="card-tropical p-6">
                    <h2 class="text-2xl playfair font-bold text-gray-800 mb-4 flex items-center gap-2">
                        <i data-lucide="leaf" class="w-6 h-6 text-teal-600"></i>
                        Tropical Amenities
                    </h2>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl feature-icon">
                            <i data-lucide="waves" class="w-4 h-4 text-teal-600"></i>
                            <span class="text-sm text-gray-700">Ocean View Rooms</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl feature-icon">
                            <i data-lucide="droplets" class="w-4 h-4 text-teal-600"></i>
                            <span class="text-sm text-gray-700">Private Pool Access</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl feature-icon">
                            <i data-lucide="spa" class="w-4 h-4 text-teal-600"></i>
                            <span class="text-sm text-gray-700">Spa & Wellness</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl feature-icon">
                            <i data-lucide="coffee" class="w-4 h-4 text-teal-600"></i>
                            <span class="text-sm text-gray-700">Breakfast Included</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl feature-icon">
                            <i data-lucide="wifi" class="w-4 h-4 text-teal-600"></i>
                            <span class="text-sm text-gray-700">Free High-Speed WiFi</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl feature-icon">
                            <i data-lucide="car" class="w-4 h-4 text-teal-600"></i>
                            <span class="text-sm text-gray-700">Airport Transfer</span>
                        </div>
                    </div>
                </div>

                <!-- Guest Reviews -->
                <div class="card-tropical p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <i data-lucide="star" class="w-6 h-6 text-yellow-500 fill-current"></i>
                        <h2 class="text-xl playfair font-bold text-gray-800">Guest Reviews</h2>
                    </div>
                    <div class="space-y-4">
                        <div class="border-l-4 border-teal-600 pl-4">
                            <p class="text-gray-600 italic">"Amazing tropical paradise! The staff was incredible and the views were breathtaking."</p>
                            <div class="flex items-center gap-2 mt-2">
                                <i data-lucide="user" class="w-4 h-4 text-gray-400"></i>
                                <p class="text-sm text-gray-500">- Sarah Johnson</p>
                                <div class="flex gap-1 ml-auto">
                                    <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                    <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                    <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                    <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                    <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                </div>
                            </div>
                        </div>
                        <div class="border-l-4 border-teal-600 pl-4">
                            <p class="text-gray-600 italic">"Perfect getaway! The rooms are spacious and the pool area is stunning."</p>
                            <div class="flex items-center gap-2 mt-2">
                                <i data-lucide="user" class="w-4 h-4 text-gray-400"></i>
                                <p class="text-sm text-gray-500">- Michael Chen</p>
                                <div class="flex gap-1 ml-auto">
                                    <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                    <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                    <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                    <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                    <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN - Booking Form -->
            <div class="card-tropical p-8">
                <div class="text-center mb-8">
                    <h2 class="text-3xl playfair font-bold text-gray-800 mb-2">Book Your Escape</h2>
                    <p class="text-gray-600">Start your tropical adventure today</p>
                </div>

                <form method="POST" action="" class="space-y-5" id="bookingForm">
                    <!-- Name Field -->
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

                    <!-- Email & Phone Row -->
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

                    <!-- Check-in & Check-out Row -->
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

                    <!-- Room & Guests Row -->
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Room Type</label>
                            <select name="room_type" id="roomSelect" required class="input-tropical w-full px-4 py-3 rounded-2xl">
                                <option value="">Choose a room</option>
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?= $room['id'] ?>" <?= ($_POST['room_type'] ?? '') == $room['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($room['name']) ?> - Rs. <?= number_format($room['price'], 0) ?>/night
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Number of Guests</label>
                            <select name="guests" id="guestsSelect" required class="input-tropical w-full px-4 py-3 rounded-2xl">
                                <option value="1" <?= ($_POST['guests'] ?? '') == '1' ? 'selected' : '' ?>>1 Guest</option>
                                <option value="2" <?= ($_POST['guests'] ?? '') == '2' ? 'selected' : '' ?>>2 Guests</option>
                                <option value="3" <?= ($_POST['guests'] ?? '') == '3' ? 'selected' : '' ?>>3 Guests</option>
                                <option value="4" <?= ($_POST['guests'] ?? '') == '4' ? 'selected' : '' ?>>4 Guests</option>
                                <option value="5" <?= ($_POST['guests'] ?? '') == '5' ? 'selected' : '' ?>>5 Guests</option>
                            </select>
                        </div>
                    </div>

                    <!-- Room Info Display -->
                    <div id="roomInfo" class="hidden bg-teal-50 p-4 rounded-2xl">
                        <p class="text-sm text-gray-700"><strong class="text-teal-700">Room Description:</strong> <span id="roomDescription"></span></p>
                        <p class="text-sm text-gray-700 mt-2"><strong class="text-teal-700">Max Capacity:</strong> <span id="roomCapacity"></span> guests</p>
                    </div>

                    <!-- Special Requests -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Special Requests</label>
                        <textarea name="message" rows="3" 
                                  class="input-tropical w-full px-4 py-3 rounded-2xl resize-none" 
                                  placeholder="Any special requests..."><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" name="book_now" 
                            class="btn-tropical w-full text-white font-bold py-4 rounded-2xl transition-all flex items-center justify-center gap-2">
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                        Book Your Tropical Escape
                    </button>

                    <!-- Back Link -->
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

    <script>
        lucide.createIcons();
        
        // Room data for dynamic display
        const roomData = {};
        <?php foreach ($rooms as $room): ?>
            roomData[<?= $room['id'] ?>] = {
                description: '<?= addslashes($room['description']) ?>',
                capacity: <?= $room['capacity'] ?>
            };
        <?php endforeach; ?>
        
        const roomSelect = document.getElementById('roomSelect');
        const roomInfo = document.getElementById('roomInfo');
        const roomDescription = document.getElementById('roomDescription');
        const roomCapacity = document.getElementById('roomCapacity');
        const guestsSelect = document.getElementById('guestsSelect');
        
        function updateRoomInfo() {
            const roomId = roomSelect.value;
            if (roomId && roomData[roomId]) {
                roomDescription.textContent = roomData[roomId].description;
                roomCapacity.textContent = roomData[roomId].capacity;
                roomInfo.classList.remove('hidden');
                
                // Update guest options based on room capacity
                const maxGuests = roomData[roomId].capacity;
                guestsSelect.innerHTML = '';
                for(let i = 1; i <= Math.min(maxGuests, 5); i++) {
                    const option = document.createElement('option');
                    option.value = i;
                    option.textContent = i + (i === 1 ? ' Guest' : ' Guests');
                    if (i === 2 && maxGuests >= 2) option.selected = true;
                    guestsSelect.appendChild(option);
                }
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
        if (roomSelect.value) updateRoomInfo();
        
        // Room card click handler
        document.querySelectorAll('.room-card-tropical').forEach(card => {
            card.addEventListener('click', function() {
                const roomId = this.dataset.roomId;
                if(roomId) {
                    roomSelect.value = roomId;
                    updateRoomInfo();
                    // Scroll to form
                    document.querySelector('.card-tropical:last-child').scrollIntoView({ behavior: 'smooth', block: 'start' });
                    // Highlight effect
                    roomSelect.classList.add('ring-2', 'ring-teal-500');
                    setTimeout(() => {
                        roomSelect.classList.remove('ring-2', 'ring-teal-500');
                    }, 1000);
                }
            });
        });
        
        // Date validation
        const today = new Date().toISOString().split('T')[0];
        const checkIn = document.getElementById('check_in');
        const checkOut = document.getElementById('check_out');
        
        if(checkIn) checkIn.min = today;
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
                    alert(`Maximum capacity for this room is ${maxCapacity} guests. Please adjust the number of guests.`);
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
    </script>
</body>
</html>
<?php ob_end_flush(); ?>