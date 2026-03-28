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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800;900&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        .playfair {
            font-family: 'Playfair Display', serif;
        }
        
        .bg-dark-luxury {
            background: linear-gradient(135deg, #0A0A0A 0%, #1A1A1A 100%);
        }
        
        .card-dark {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(212, 175, 55, 0.3);
            transition: all 0.3s ease;
        }
        
        .card-dark:hover {
            border-color: rgba(212, 175, 55, 0.6);
            transform: translateY(-3px);
        }
        
        .input-dark {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(212, 175, 55, 0.3);
            color: white;
            transition: all 0.3s ease;
        }
        
        .input-dark:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: #D4AF37;
            box-shadow: 0 0 0 4px rgba(212, 175, 55, 0.2);
            outline: none;
            transform: translateY(-2px);
        }
        
        .input-dark::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }
        
        .input-dark option {
            background: #1A1A1A;
            color: white;
        }
        
        .btn-gold {
            background: linear-gradient(135deg, #D4AF37 0%, #B8942E 100%);
            transition: all 0.3s ease;
        }
        
        .btn-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(212, 175, 55, 0.4);
        }
        
        .room-card-dark {
            background: rgba(255, 255, 255, 0.03);
            transition: all 0.3s ease;
            cursor: pointer;
            border-radius: 16px;
        }
        
        .room-card-dark:hover {
            background: rgba(212, 175, 55, 0.1);
            transform: translateX(5px);
        }
        
        .room-card-dark.selected {
            background: rgba(212, 175, 55, 0.15);
            border-left: 3px solid #D4AF37;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #1A1A1A;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #D4AF37;
            border-radius: 4px;
        }
        
        /* Alert styles */
        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.3);
            color: #28a745;
        }
        
        .alert-error {
            background: rgba(220, 53, 69, 0.1);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #dc3545;
        }
    </style>
</head>
<body class="bg-dark-luxury min-h-screen py-12 px-4">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-12">
            <div class="inline-flex items-center gap-2 bg-gold-500/10 px-4 py-2 rounded-full mb-4 border border-gold-500/30">
                <i data-lucide="crown" class="w-4 h-4 text-gold-500"></i>
                <span class="text-gold-500 text-sm font-semibold">Luxury Redefined</span>
            </div>
            <h1 class="text-5xl md:text-6xl playfair font-bold text-white mb-4">
                <?= htmlspecialchars($settings['site_name']) ?>
            </h1>
            <div class="w-24 h-0.5 bg-gold-500 mx-auto rounded-full"></div>
            <p class="text-gray-400 mt-4 text-lg">Experience the epitome of luxury and sophistication</p>
        </div>

        <!-- Messages -->
        <?php if ($booking_success): ?>
            <div class="max-w-2xl mx-auto mb-8">
                <div class="alert-success p-4 rounded-xl">
                    <div class="flex items-center gap-3">
                        <i data-lucide="check-circle" class="w-5 h-5 text-green-500"></i>
                        <p><?= htmlspecialchars($success_message) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($booking_error): ?>
            <div class="max-w-2xl mx-auto mb-8">
                <div class="alert-error p-4 rounded-xl">
                    <div class="flex items-center gap-3">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-red-500"></i>
                        <p><?= $booking_error ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Two Column Layout -->
        <div class="grid lg:grid-cols-2 gap-8">
            
            <!-- LEFT COLUMN - Sidebar with Room Showcase & Benefits -->
            <div class="space-y-6">
                <!-- Exclusive Suites Section -->
                <div class="card-dark rounded-2xl p-6">
                    <h2 class="text-2xl playfair font-bold text-gold-500 mb-4 flex items-center gap-2">
                        <i data-lucide="bed" class="w-6 h-6"></i>
                        Exclusive Suites
                    </h2>
                    <div class="space-y-3">
                        <?php 
                        $featured_rooms = array_slice($rooms, 0, 4);
                        foreach ($featured_rooms as $room): 
                        ?>
                        <div class="room-card-dark rounded-xl p-4 transition-all" 
                             data-room-id="<?= $room['id'] ?>" 
                             data-room-name="<?= htmlspecialchars($room['name']) ?>" 
                             data-room-price="<?= $room['price'] ?>" 
                             data-room-capacity="<?= $room['capacity'] ?>" 
                             data-room-desc="<?= htmlspecialchars($room['description']) ?>">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <h3 class="font-bold text-white text-lg"><?= htmlspecialchars($room['name']) ?></h3>
                                    <p class="text-gray-400 text-sm mt-1 line-clamp-2"><?= htmlspecialchars(substr($room['description'], 0, 80)) ?>...</p>
                                    <div class="flex items-center gap-4 mt-3">
                                        <span class="text-xs text-gray-500 flex items-center gap-1">
                                            <i data-lucide="users" class="w-3 h-3"></i> <?= $room['capacity'] ?> Guests
                                        </span>
                                        <span class="text-xs text-gray-500 flex items-center gap-1">
                                            <i data-lucide="maximize" class="w-3 h-3"></i> 500 sq ft
                                        </span>
                                        <span class="text-xs text-gray-500 flex items-center gap-1">
                                            <i data-lucide="spa" class="w-3 h-3"></i> Spa Access
                                        </span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-gold-500 font-bold text-xl">Rs. <?= number_format($room['price'], 0) ?></div>
                                    <div class="text-gray-500 text-xs">per night</div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- VIP Benefits Section -->
                <div class="card-dark rounded-2xl p-6">
                    <h2 class="text-2xl playfair font-bold text-gold-500 mb-4 flex items-center gap-2">
                        <i data-lucide="gift" class="w-6 h-6"></i>
                        VIP Benefits
                    </h2>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="text-center p-4 bg-white/5 rounded-xl hover:bg-white/10 transition">
                            <i data-lucide="gift" class="w-8 h-8 text-gold-500 mx-auto mb-2"></i>
                            <p class="font-semibold text-white text-sm">Welcome Gift</p>
                            <p class="text-gray-500 text-xs mt-1">Champagne & Fruits</p>
                        </div>
                        <div class="text-center p-4 bg-white/5 rounded-xl hover:bg-white/10 transition">
                            <i data-lucide="car" class="w-8 h-8 text-gold-500 mx-auto mb-2"></i>
                            <p class="font-semibold text-white text-sm">Airport Transfer</p>
                            <p class="text-gray-500 text-xs mt-1">Complimentary</p>
                        </div>
                        <div class="text-center p-4 bg-white/5 rounded-xl hover:bg-white/10 transition">
                            <i data-lucide="coffee" class="w-8 h-8 text-gold-500 mx-auto mb-2"></i>
                            <p class="font-semibold text-white text-sm">Breakfast</p>
                            <p class="text-gray-500 text-xs mt-1">Included Daily</p>
                        </div>
                        <div class="text-center p-4 bg-white/5 rounded-xl hover:bg-white/10 transition">
                            <i data-lucide="clock" class="w-8 h-8 text-gold-500 mx-auto mb-2"></i>
                            <p class="font-semibold text-white text-sm">Late Check-out</p>
                            <p class="text-gray-500 text-xs mt-1">Until 2 PM</p>
                        </div>
                        <div class="text-center p-4 bg-white/5 rounded-xl hover:bg-white/10 transition">
                            <i data-lucide="wifi" class="w-8 h-8 text-gold-500 mx-auto mb-2"></i>
                            <p class="font-semibold text-white text-sm">Premium WiFi</p>
                            <p class="text-gray-500 text-xs mt-1">High Speed</p>
                        </div>
                        <div class="text-center p-4 bg-white/5 rounded-xl hover:bg-white/10 transition">
                            <i data-lucide="spa" class="w-8 h-8 text-gold-500 mx-auto mb-2"></i>
                            <p class="font-semibold text-white text-sm">Spa Access</p>
                            <p class="text-gray-500 text-xs mt-1">50% Off</p>
                        </div>
                    </div>
                </div>

                <!-- Guest Testimonial -->
                <div class="card-dark rounded-2xl p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <i data-lucide="quote" class="w-8 h-8 text-gold-500"></i>
                        <h2 class="text-xl playfair font-bold text-white">Guest Experience</h2>
                    </div>
                    <p class="text-gray-300 italic text-sm">"Absolutely magnificent! The attention to detail, the service, and the luxurious amenities exceeded all expectations. A truly unforgettable experience."</p>
                    <div class="flex items-center gap-2 mt-4">
                        <div class="w-10 h-10 rounded-full bg-gold-500/20 flex items-center justify-center">
                            <i data-lucide="user" class="w-5 h-5 text-gold-500"></i>
                        </div>
                        <div>
                            <p class="text-white font-semibold text-sm">Jonathan Reynolds</p>
                            <div class="flex gap-1 mt-1">
                                <i data-lucide="star" class="w-3 h-3 text-gold-500 fill-current"></i>
                                <i data-lucide="star" class="w-3 h-3 text-gold-500 fill-current"></i>
                                <i data-lucide="star" class="w-3 h-3 text-gold-500 fill-current"></i>
                                <i data-lucide="star" class="w-3 h-3 text-gold-500 fill-current"></i>
                                <i data-lucide="star" class="w-3 h-3 text-gold-500 fill-current"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN - Booking Form -->
            <div class="card-dark rounded-2xl p-8">
                <div class="text-center mb-8">
                    <h2 class="text-3xl playfair font-bold text-white mb-2">Reserve Your Stay</h2>
                    <p class="text-gray-400">Fill in your details to secure your luxury experience</p>
                </div>

                <form method="POST" action="" class="space-y-5" id="bookingForm">
                    <!-- Name Field -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Full Name</label>
                        <div class="relative">
                            <i data-lucide="user" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 w-5 h-5"></i>
                            <input type="text" name="name" required 
                                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" 
                                   class="input-dark w-full pl-10 pr-4 py-3 rounded-xl" 
                                   placeholder="John Doe">
                        </div>
                    </div>

                    <!-- Email & Phone Row -->
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-300 mb-2">Email</label>
                            <div class="relative">
                                <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 w-5 h-5"></i>
                                <input type="email" name="email" required 
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                                       class="input-dark w-full pl-10 pr-4 py-3 rounded-xl" 
                                       placeholder="john@example.com">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-300 mb-2">Phone</label>
                            <div class="relative">
                                <i data-lucide="phone" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 w-5 h-5"></i>
                                <input type="tel" name="phone" required 
                                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" 
                                       class="input-dark w-full pl-10 pr-4 py-3 rounded-xl" 
                                       placeholder="+94 XX XXX XXXX">
                            </div>
                        </div>
                    </div>

                    <!-- Check-in & Check-out Row -->
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-300 mb-2">Check-in Date</label>
                            <input type="date" name="check_in" id="check_in" required 
                                   value="<?= htmlspecialchars($_POST['check_in'] ?? date('Y-m-d')) ?>" 
                                   class="input-dark w-full px-4 py-3 rounded-xl">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-300 mb-2">Check-out Date</label>
                            <input type="date" name="check_out" id="check_out" required 
                                   value="<?= htmlspecialchars($_POST['check_out'] ?? date('Y-m-d', strtotime('+1 day'))) ?>" 
                                   class="input-dark w-full px-4 py-3 rounded-xl">
                        </div>
                    </div>

                    <!-- Room & Guests Row -->
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-300 mb-2">Select Suite</label>
                            <select name="room_type" id="roomSelect" required class="input-dark w-full px-4 py-3 rounded-xl">
                                <option value="">Choose a suite</option>
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?= $room['id'] ?>" <?= ($_POST['room_type'] ?? '') == $room['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($room['name']) ?> - Rs. <?= number_format($room['price'], 0) ?>/night
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-300 mb-2">Number of Guests</label>
                            <select name="guests" id="guestsSelect" required class="input-dark w-full px-4 py-3 rounded-xl">
                                <option value="1" <?= ($_POST['guests'] ?? '') == '1' ? 'selected' : '' ?>>1 Guest</option>
                                <option value="2" <?= ($_POST['guests'] ?? '') == '2' ? 'selected' : '' ?>>2 Guests</option>
                                <option value="3" <?= ($_POST['guests'] ?? '') == '3' ? 'selected' : '' ?>>3 Guests</option>
                                <option value="4" <?= ($_POST['guests'] ?? '') == '4' ? 'selected' : '' ?>>4 Guests</option>
                                <option value="5" <?= ($_POST['guests'] ?? '') == '5' ? 'selected' : '' ?>>5 Guests</option>
                            </select>
                        </div>
                    </div>

                    <!-- Room Info Display -->
                    <div id="roomInfo" class="hidden bg-white/5 p-4 rounded-xl border border-gold-500/30">
                        <p class="text-sm text-gray-300"><strong class="text-gold-500">Suite Description:</strong> <span id="roomDescription"></span></p>
                        <p class="text-sm text-gray-300 mt-2"><strong class="text-gold-500">Max Capacity:</strong> <span id="roomCapacity"></span> guests</p>
                    </div>

                    <!-- Special Requests -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Special Requests</label>
                        <textarea name="message" rows="3" 
                                  class="input-dark w-full px-4 py-3 rounded-xl resize-none" 
                                  placeholder="Any special requests or preferences..."><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" name="book_now" 
                            class="btn-gold w-full text-black font-bold py-4 rounded-xl transition-all flex items-center justify-center gap-2">
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                        Confirm Luxury Booking
                    </button>

                    <!-- Back Link -->
                    <div class="text-center pt-4">
                        <a href="index.php" class="inline-flex items-center gap-2 text-gray-500 hover:text-gold-500 transition group">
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
        document.querySelectorAll('.room-card-dark').forEach(card => {
            card.addEventListener('click', function() {
                const roomId = this.dataset.roomId;
                if(roomId) {
                    roomSelect.value = roomId;
                    updateRoomInfo();
                    // Scroll to form
                    document.querySelector('.card-dark:last-child').scrollIntoView({ behavior: 'smooth', block: 'start' });
                    // Highlight effect
                    roomSelect.classList.add('ring-2', 'ring-gold-500');
                    setTimeout(() => {
                        roomSelect.classList.remove('ring-2', 'ring-gold-500');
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
                alert('Please select a suite');
                return false;
            }
            
            if(guestsVal && roomSelectVal && roomData[roomSelectVal]) {
                const maxCapacity = roomData[roomSelectVal].capacity;
                if(parseInt(guestsVal) > maxCapacity) {
                    e.preventDefault();
                    alert(`Maximum capacity for this suite is ${maxCapacity} guests. Please adjust the number of guests.`);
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