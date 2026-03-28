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
        
        .bg-sakura {
            background: linear-gradient(135deg, #FFB6C1 0%, #E6E6FA 100%);
            position: relative;
            overflow-x: hidden;
        }
        
        .bg-sakura::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="20" fill="rgba(255,255,255,0.1)"/><circle cx="20" cy="30" r="8" fill="rgba(255,255,255,0.1)"/><circle cx="80" cy="70" r="12" fill="rgba(255,255,255,0.1)"/><circle cx="85" cy="25" r="6" fill="rgba(255,255,255,0.1)"/><circle cx="15" cy="85" r="10" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: 100px 100px;
            pointer-events: none;
            animation: floatBg 20s linear infinite;
        }
        
        @keyframes floatBg {
            0% { background-position: 0 0; }
            100% { background-position: 100px 100px; }
        }
        
        .card-sakura {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 32px;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .card-sakura:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(255, 105, 180, 0.2);
        }
        
        .btn-sakura {
            background: linear-gradient(135deg, #FF69B4 0%, #DA70D6 100%);
            transition: all 0.3s ease;
        }
        
        .btn-sakura:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 105, 180, 0.3);
        }
        
        .input-sakura {
            border: 2px solid #FFE4E9;
            transition: all 0.3s ease;
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.8);
        }
        
        .input-sakura:focus {
            border-color: #FF69B4;
            box-shadow: 0 0 0 4px rgba(255, 105, 180, 0.1);
            outline: none;
            transform: translateY(-1px);
            background: white;
        }
        
        .input-sakura option {
            background: white;
            color: #333;
        }
        
        .room-card-sakura {
            transition: all 0.3s ease;
            cursor: pointer;
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.5);
        }
        
        .room-card-sakura:hover {
            background: rgba(255, 255, 255, 0.8);
            transform: translateX(5px);
        }
        
        .room-card-sakura.selected {
            background: rgba(255, 105, 180, 0.2);
            border-left: 4px solid #FF69B4;
        }
        
        .sakura-floating {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        
        .petal {
            position: absolute;
            pointer-events: none;
            opacity: 0.6;
            animation: fall linear infinite;
        }
        
        @keyframes fall {
            to {
                transform: translateY(100vh) rotate(360deg);
            }
        }
        
        .alert-success {
            background: rgba(40, 167, 69, 0.15);
            border: 1px solid rgba(40, 167, 69, 0.3);
            color: #155724;
        }
        
        .alert-error {
            background: rgba(220, 53, 69, 0.15);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #721c24;
        }
        
        .feature-icon {
            transition: all 0.3s ease;
        }
        
        .feature-icon:hover {
            transform: scale(1.05);
            background: rgba(255, 105, 180, 0.1);
        }
    </style>
</head>
<body class="bg-sakura min-h-screen py-12 px-4">
    <div class="max-w-7xl mx-auto relative z-10">
        <!-- Header -->
        <div class="text-center mb-12 sakura-floating">
            <div class="inline-flex items-center gap-2 bg-white/80 backdrop-blur px-6 py-2 rounded-full mb-4 shadow-lg">
                <i data-lucide="flower" class="w-4 h-4 text-pink-500"></i>
                <span class="text-pink-600 text-sm font-semibold">Romantic Getaway</span>
            </div>
            <h1 class="text-5xl md:text-6xl playfair font-bold text-white mb-4 drop-shadow-lg">
                <?= htmlspecialchars($settings['site_name']) ?>
            </h1>
            <div class="w-24 h-0.5 bg-white/80 mx-auto rounded-full"></div>
            <p class="text-white mt-4 text-lg">Where dreams blossom into unforgettable memories</p>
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
            
            <!-- LEFT COLUMN - Sakura Dream Sidebar -->
            <div class="space-y-6">
                <!-- Romantic Suites Section -->
                <div class="card-sakura p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <i data-lucide="heart" class="w-8 h-8 text-pink-500"></i>
                        <h2 class="text-3xl playfair font-bold text-pink-700">Romantic Suites</h2>
                    </div>
                    <p class="text-gray-700 mb-6">Experience the perfect setting for your romantic escape.</p>
                    
                    <div class="space-y-4">
                        <?php 
                        $featured_rooms = array_slice($rooms, 0, 4);
                        foreach ($featured_rooms as $room): 
                        ?>
                        <div class="room-card-sakura p-4 transition-all" 
                             data-room-id="<?= $room['id'] ?>" 
                             data-room-name="<?= htmlspecialchars($room['name']) ?>" 
                             data-room-price="<?= $room['price'] ?>" 
                             data-room-capacity="<?= $room['capacity'] ?>" 
                             data-room-desc="<?= htmlspecialchars($room['description']) ?>">
                            <div class="flex justify-between items-center">
                                <div>
                                    <h3 class="font-bold text-gray-800 text-lg"><?= htmlspecialchars($room['name']) ?></h3>
                                    <div class="flex items-center gap-3 mt-1">
                                        <span class="text-xs text-gray-500 flex items-center gap-1">
                                            <i data-lucide="heart" class="w-3 h-3 text-pink-500"></i> Romantic Setting
                                        </span>
                                        <span class="text-xs text-gray-500 flex items-center gap-1">
                                            <i data-lucide="users" class="w-3 h-3"></i> <?= $room['capacity'] ?> Guests
                                        </span>
                                        <span class="text-xs text-gray-500 flex items-center gap-1">
                                            <i data-lucide="sunset" class="w-3 h-3"></i> Sunset View
                                        </span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-pink-600 font-bold text-lg">Rs. <?= number_format($room['price'], 0) ?></div>
                                    <div class="text-gray-400 text-xs">per night</div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Romantic Amenities -->
                <div class="card-sakura p-6">
                    <h2 class="text-2xl playfair font-bold text-pink-700 mb-4 flex items-center gap-2">
                        <i data-lucide="spa" class="w-6 h-6 text-pink-500"></i>
                        Romantic Amenities
                    </h2>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex items-center gap-2 p-3 bg-white/60 rounded-xl feature-icon">
                            <i data-lucide="spa" class="w-4 h-4 text-pink-500"></i>
                            <span class="text-sm text-gray-700">Couples Spa</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-white/60 rounded-xl feature-icon">
                            <i data-lucide="wine" class="w-4 h-4 text-pink-500"></i>
                            <span class="text-sm text-gray-700">Welcome Wine</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-white/60 rounded-xl feature-icon">
                            <i data-lucide="sunset" class="w-4 h-4 text-pink-500"></i>
                            <span class="text-sm text-gray-700">Sunset Views</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-white/60 rounded-xl feature-icon">
                            <i data-lucide="music" class="w-4 h-4 text-pink-500"></i>
                            <span class="text-sm text-gray-700">Live Music</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-white/60 rounded-xl feature-icon">
                            <i data-lucide="camera" class="w-4 h-4 text-pink-500"></i>
                            <span class="text-sm text-gray-700">Photo Package</span>
                        </div>
                        <div class="flex items-center gap-2 p-3 bg-white/60 rounded-xl feature-icon">
                            <i data-lucide="coffee" class="w-4 h-4 text-pink-500"></i>
                            <span class="text-sm text-gray-700">Breakfast in Bed</span>
                        </div>
                    </div>
                </div>

                <!-- Couple's Testimonial -->
                <div class="card-sakura p-6">
                    <div class="flex items-center gap-2 mb-4">
                        <i data-lucide="quote" class="w-6 h-6 text-pink-500"></i>
                        <h2 class="text-xl playfair font-bold text-pink-700">Love Stories</h2>
                    </div>
                    <div class="space-y-4">
                        <div class="bg-white/50 rounded-xl p-4">
                            <p class="text-gray-600 italic">"The most romantic getaway we've ever experienced! Everything was perfect from the welcome wine to the sunset views."</p>
                            <div class="flex items-center gap-2 mt-3">
                                <div class="w-8 h-8 rounded-full bg-pink-200 flex items-center justify-center">
                                    <i data-lucide="user" class="w-4 h-4 text-pink-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-gray-800">Emily & James</p>
                                    <div class="flex gap-1 mt-1">
                                        <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                        <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                        <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                        <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                        <i data-lucide="star" class="w-3 h-3 text-yellow-500 fill-current"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white/50 rounded-xl p-4">
                            <p class="text-gray-600 italic">"Absolutely magical! The staff went above and beyond to make our anniversary special."</p>
                            <div class="flex items-center gap-2 mt-3">
                                <div class="w-8 h-8 rounded-full bg-pink-200 flex items-center justify-center">
                                    <i data-lucide="user" class="w-4 h-4 text-pink-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-gray-800">Sophia & David</p>
                                    <div class="flex gap-1 mt-1">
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
            </div>

            <!-- RIGHT COLUMN - Booking Form -->
            <div class="card-sakura p-8">
                <div class="text-center mb-8">
                    <h2 class="text-3xl playfair font-bold text-pink-700 mb-2">Reserve Your Romance</h2>
                    <p class="text-gray-600">Create magical memories together</p>
                </div>

                <form method="POST" action="" class="space-y-5" id="bookingForm">
                    <!-- Name Field -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Full Name</label>
                        <div class="relative">
                            <i data-lucide="user" class="absolute left-3 top-1/2 -translate-y-1/2 text-pink-400 w-5 h-5"></i>
                            <input type="text" name="name" required 
                                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" 
                                   class="input-sakura w-full pl-10 pr-4 py-3 rounded-2xl" 
                                   placeholder="John Doe">
                        </div>
                    </div>

                    <!-- Email & Phone Row -->
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Email</label>
                            <div class="relative">
                                <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 text-pink-400 w-5 h-5"></i>
                                <input type="email" name="email" required 
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                                       class="input-sakura w-full pl-10 pr-4 py-3 rounded-2xl" 
                                       placeholder="john@example.com">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Phone</label>
                            <div class="relative">
                                <i data-lucide="phone" class="absolute left-3 top-1/2 -translate-y-1/2 text-pink-400 w-5 h-5"></i>
                                <input type="tel" name="phone" required 
                                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" 
                                       class="input-sakura w-full pl-10 pr-4 py-3 rounded-2xl" 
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
                                   class="input-sakura w-full px-4 py-3 rounded-2xl">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Check-out Date</label>
                            <input type="date" name="check_out" id="check_out" required 
                                   value="<?= htmlspecialchars($_POST['check_out'] ?? date('Y-m-d', strtotime('+1 day'))) ?>" 
                                   class="input-sakura w-full px-4 py-3 rounded-2xl">
                        </div>
                    </div>

                    <!-- Room & Guests Row -->
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Room Type</label>
                            <select name="room_type" id="roomSelect" required class="input-sakura w-full px-4 py-3 rounded-2xl">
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
                            <select name="guests" id="guestsSelect" required class="input-sakura w-full px-4 py-3 rounded-2xl">
                                <option value="1" <?= ($_POST['guests'] ?? '') == '1' ? 'selected' : '' ?>>1 Guest</option>
                                <option value="2" <?= ($_POST['guests'] ?? '') == '2' ? 'selected' : '' ?>>2 Guests</option>
                                <option value="3" <?= ($_POST['guests'] ?? '') == '3' ? 'selected' : '' ?>>3 Guests</option>
                                <option value="4" <?= ($_POST['guests'] ?? '') == '4' ? 'selected' : '' ?>>4 Guests</option>
                                <option value="5" <?= ($_POST['guests'] ?? '') == '5' ? 'selected' : '' ?>>5 Guests</option>
                            </select>
                        </div>
                    </div>

                    <!-- Room Info Display -->
                    <div id="roomInfo" class="hidden bg-pink-50 p-4 rounded-2xl">
                        <p class="text-sm text-gray-700"><strong class="text-pink-600">Room Description:</strong> <span id="roomDescription"></span></p>
                        <p class="text-sm text-gray-700 mt-2"><strong class="text-pink-600">Max Capacity:</strong> <span id="roomCapacity"></span> guests</p>
                    </div>

                    <!-- Special Requests -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Special Requests</label>
                        <textarea name="message" rows="3" 
                                  class="input-sakura w-full px-4 py-3 rounded-2xl resize-none" 
                                  placeholder="Any special requests for your romantic getaway..."><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" name="book_now" 
                            class="btn-sakura w-full text-white font-bold py-4 rounded-2xl transition-all flex items-center justify-center gap-2">
                        <i data-lucide="heart" class="w-5 h-5"></i>
                        Book Your Romantic Escape
                    </button>

                    <!-- Back Link -->
                    <div class="text-center pt-4">
                        <a href="index.php" class="inline-flex items-center gap-2 text-gray-500 hover:text-pink-600 transition group">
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
        document.querySelectorAll('.room-card-sakura').forEach(card => {
            card.addEventListener('click', function() {
                const roomId = this.dataset.roomId;
                if(roomId) {
                    roomSelect.value = roomId;
                    updateRoomInfo();
                    // Scroll to form
                    document.querySelector('.card-sakura:last-child').scrollIntoView({ behavior: 'smooth', block: 'start' });
                    // Highlight effect
                    roomSelect.classList.add('ring-2', 'ring-pink-400');
                    setTimeout(() => {
                        roomSelect.classList.remove('ring-2', 'ring-pink-400');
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
                alert('Please select a room for your romantic getaway');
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
        
        // Create falling petals effect
        function createPetal() {
            const petal = document.createElement('div');
            petal.innerHTML = '🌸';
            petal.className = 'petal';
            petal.style.left = Math.random() * 100 + '%';
            petal.style.fontSize = (Math.random() * 20 + 10) + 'px';
            petal.style.animationDuration = (Math.random() * 5 + 5) + 's';
            petal.style.animationDelay = Math.random() * 10 + 's';
            petal.style.opacity = Math.random() * 0.5 + 0.3;
            document.body.appendChild(petal);
            
            setTimeout(() => {
                petal.remove();
            }, 10000);
        }
        
        // Create petals every few seconds
        setInterval(createPetal, 3000);
    </script>
</body>
</html>
<?php ob_end_flush(); ?>