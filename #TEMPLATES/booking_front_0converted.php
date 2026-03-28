<?php
ob_start();
session_start();

require './config/database.php';

// Fetch available rooms
$stmt = $pdo->query("SELECT * FROM rooms WHERE status='Available'");
$rooms = $stmt->fetchAll();

// Fetch general settings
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
    $room_stmt = $pdo->prepare("SELECT name, price FROM rooms WHERE id = ?");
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
                header('Location: booking_front.php?parm_status=success');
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
?>

<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    lotusRed: '#9B1B30',
                    lotusDark: '#6D1222',
                    gold: '#D4AF37',
                    goldDark: '#AA8C2C',
                    cream: '#FAFAFA',
                    richBlack: '#0F0F0F',
                    whatsapp: '#25D366'
                },
                fontFamily: {
                    kugile: ['Italiana', 'serif'],
                    body: ['Montserrat', 'sans-serif'],
                },
                boxShadow: {
                    'gold-glow': '0 0 15px rgba(212, 175, 55, 0.3)',
                }
            },
        },
    }
</script>

<!-- Icons -->
<script src="https://unpkg.com/lucide@latest"></script>

<!-- Custom CSS -->
<style>
    .floating-label {
        font-size: 0.75rem;
        color: #9B1B30;
        font-weight: 600;
        margin-bottom: 0.5rem;
        display: block;
    }

    .custom-input {
        border: 1px solid #e5e7eb;
        transition: all 0.3s;
    }

    .custom-input:focus {
        border-color: #D4AF37;
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        outline: none;
    }

    /* Hide scrollbar for list */
    .hide-scroll::-webkit-scrollbar {
        display: none;
    }
    
    /* Custom alert styles */
    .alert-success {
        background-color: #d4edda;
        border-color: #c3e6cb;
        color: #155724;
    }
    
    .alert-error {
        background-color: #f8d7da;
        border-color: #f5c6cb;
        color: #721c24;
    }
    
    .alert-warning {
        background-color: #fff3cd;
        border-color: #ffeeba;
        color: #856404;
    }
</style>

<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4">

    <div class="w-full max-w-6xl mx-auto bg-white rounded-2xl shadow-2xl overflow-hidden flex flex-col md:flex-row">

        <!-- LEFT SIDE: IMAGE & VISUALS -->
        <div class="w-full md:w-2/5 bg-lotusRed relative h-[500px] md:h-auto flex flex-col justify-center items-center p-8 text-white">

            <!-- Decorative Background Pattern -->
            <div class="absolute inset-0 opacity-10" style="background-image: url('https://www.transparenttextures.com/patterns/cubes.png');"></div>
            <div class="absolute inset-0 bg-gradient-to-br from-black/40 to-black/70 z-0"></div>

            <?php include_once("includes/header_details.php"); ?>

            <!-- Content -->
            <div class="relative z-10 text-center">
                <br>
                <hr><br>
                <h3 class="text-2xl font-kugile font-bold mb-2">Book Your Sanctuary</h3>
                <p class="text-sm font-light opacity-90 mb-8 max-w-sm mx-auto">
                    Experience the magic of the mist.
                </p>

                <!-- Image Card -->
                <div class="relative rounded-xl overflow-hidden shadow-gold max-w-sm mx-auto border-2 border-white/20">
                    <img src="https://images.unsplash.com/photo-1598928506311-c55ded91a20c?q=80&w=2670&auto=format&fit=crop" alt="Room" class="w-full h-64 object-cover" />
                    <div class="absolute inset-0 bg-black/30 flex items-center justify-center">
                        <i data-lucide="heart" class="text-white w-12 h-12 fill-current"></i>
                    </div>
                </div>

                <!-- Why Book With Us List -->
                <div class="mt-8 text-left space-y-4">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center text-gold shrink-0">
                            <i data-lucide="check-circle" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-lg">Best Price Guarantee</h4>
                            <p class="text-sm text-gray-200">No hidden fees, direct booking.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center text-gold shrink-0">
                            <i data-lucide="coffee" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-lg">Instant Confirmation</h4>
                            <p class="text-sm text-gray-200">WhatsApp message sent instantly.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT SIDE: FORM -->
        <div class="w-full md:w-3/5 p-8 md:p-12 bg-white flex flex-col justify-center">
            <div class="w-full max-w-md">

                <div class="text-center mb-8">
                    <h1 class="text-3xl md:text-4xl font-kugile text-richBlack mb-2">Reservation Details</h1>
                    <p class="text-gray-500 mb-8">Fill in the form below to secure your spot at <?= $settings['site_name'] ?>.</p>
                </div>

                <?php if (isset($_GET['parm_status'])): ?>
                    <?php if ($_GET['parm_status'] == "success"): ?>
                        <div class="bg-green-100 text-green-700 p-4 rounded-lg mb-6 border-l-4 border-green-500">
                            <i data-lucide="check-circle" class="inline-block w-5 h-5 mr-2"></i>
                            <?= $_SESSION['booking_message'] ?? "Booking Successfully Submitted!" ?>
                        </div>
                    <?php elseif ($_GET['parm_status'] == "error"): ?>
                        <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6 border-l-4 border-red-500">
                            <i data-lucide="alert-circle" class="inline-block w-5 h-5 mr-2"></i>
                            Booking Not Submitted! <?= $booking_error ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($booking_error && !isset($_GET['parm_status'])): ?>
                    <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6 border-l-4 border-red-500">
                        <i data-lucide="alert-circle" class="inline-block w-5 h-5 mr-2"></i>
                        <?= $booking_error ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="space-y-6" id="bookingForm">
                    <!-- Name Field -->
                    <div class="relative group">
                        <input type="text" id="fullName" name="name" required placeholder="Full Name" 
                               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                               class="custom-input w-full pl-12 pr-4 py-4 rounded-lg bg-gray-50 text-gray-800 focus:bg-white placeholder-gray-400" />
                        <i data-lucide="user" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none group-focus-within:text-gold transition-colors"></i>
                        <label class="floating-label group-focus-within:-translate-y-8 text-xs uppercase tracking-widest">Guest Name</label>
                    </div>

                    <!-- Email Field -->
                    <div class="relative group">
                        <input type="email" id="email" name="email" required placeholder="Email Address" 
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               class="custom-input w-full pl-12 pr-4 py-4 rounded-lg bg-gray-50 text-gray-800 focus:bg-white placeholder-gray-400" />
                        <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none group-focus-within:text-gold transition-colors"></i>
                        <label class="floating-label group-focus-within:-translate-y-8 text-xs uppercase tracking-widest">Email Address</label>
                    </div>

                    <!-- Phone Field -->
                    <div class="relative group">
                        <input type="tel" id="phone" name="phone" required placeholder="Phone Number" 
                               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                               class="custom-input w-full pl-12 pr-4 py-4 rounded-lg bg-gray-50 text-gray-800 focus:bg-white placeholder-gray-400" />
                        <i data-lucide="phone" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none group-focus-within:text-gold transition-colors"></i>
                        <label class="floating-label group-focus-within:-translate-y-8 text-xs uppercase tracking-widest">Phone Number</label>
                    </div>

                    <!-- Dates Row -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-2">Check-in</label>
                            <input type="date" id="checkIn" name="check_in" 
                                   value="<?= htmlspecialchars($_POST['check_in'] ?? $settings['checkin_date'] ?? date('Y-m-d')) ?>" 
                                   class="w-full p-4 rounded-lg bg-gray-50 text-gray-800 focus:bg-white custom-input cursor-pointer hover:bg-gray-100">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-widest mb-2">Check-out</label>
                            <input type="date" id="checkOut" name="check_out" 
                                   value="<?= htmlspecialchars($_POST['check_out'] ?? $settings['checkout_date'] ?? date('Y-m-d', strtotime('+1 day'))) ?>" 
                                   class="w-full p-4 rounded-lg bg-gray-50 text-gray-800 focus:bg-white custom-input cursor-pointer hover:bg-gray-100">
                        </div>
                    </div>

                    <!-- Room & Guests Row -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="relative group">
                            <select id="roomSelect" name="room_type" class="w-full p-4 rounded-lg bg-gray-50 text-gray-800 focus:bg-white custom-input appearance-none cursor-pointer" required>
                                <option value="">Select a room</option>
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?= $room['id']; ?>" 
                                        <?= ($_POST['room_type'] ?? '') == $room['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($room['name']); ?> - Rs. <?= number_format($room['price'], 2) ?>/night
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <i data-lucide="bed-double" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none group-focus-within:text-gold transition-colors"></i>
                            <label class="floating-label group-focus-within:-translate-y-8 text-xs uppercase tracking-widest">Select Room</label>
                        </div>
                        <div class="relative group">
                            <select id="guests" name="guests" class="w-full p-4 rounded-lg bg-gray-50 text-gray-800 focus:bg-white custom-input appearance-none cursor-pointer" required>
                                <option value="1" <?= ($_POST['guests'] ?? '') == '1' ? 'selected' : '' ?>>1 Guest</option>
                                <option value="2" <?= ($_POST['guests'] ?? '') == '2' ? 'selected' : '' ?>>2 Guests</option>
                                <option value="3" <?= ($_POST['guests'] ?? '') == '3' ? 'selected' : '' ?>>3 Guests</option>
                                <option value="4" <?= ($_POST['guests'] ?? '') == '4' ? 'selected' : '' ?>>4 Guests</option>
                            </select>
                            <i data-lucide="users" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none group-focus-within:text-gold transition-colors"></i>
                            <label class="floating-label group-focus-within:-translate-y-8 text-xs uppercase tracking-widest">Guests</label>
                        </div>
                    </div>

                    <!-- Room Info Display -->
                    <div id="roomInfo" class="hidden bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <p class="text-sm text-gray-600"><strong>Room Description:</strong> <span id="roomDescription"></span></p>
                        <p class="text-sm text-gray-600 mt-2"><strong>Capacity:</strong> <span id="roomCapacity"></span> guests</p>
                    </div>

                    <!-- Message Area -->
                    <div class="relative group">
                        <textarea id="message" name="message" rows="4" placeholder="Special Requests or Dietary Needs..." 
                                  class="custom-input w-full pl-12 pr-4 py-4 rounded-lg bg-gray-50 text-gray-800 focus:bg-white resize-none"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                        <i data-lucide="message-square" class="absolute left-4 top-4 text-gray-400 pointer-events-none group-focus-within:text-gold transition-colors"></i>
                        <label class="floating-label group-focus-within:-translate-y-8 text-xs uppercase tracking-widest">Requests</label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" name="book_now" id="submitBtn" 
                            class="w-full bg-gradient-to-r from-lotusRed to-lotusDark text-white py-4 rounded-lg font-bold uppercase tracking-widest shadow-gold-glow hover:shadow-gold-glow hover:scale-[1.02] transition-all duration-300 flex items-center justify-center gap-3">
                        <span id="btnText">Confirm Booking</span>
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                    </button>

                    <div class="text-center mt-6">
                        <a href="./index.php" class="inline-flex items-center gap-2 text-base font-semibold text-lotusRed hover:text-gold transition-colors">
                            <i data-lucide="arrow-left" class="w-5 h-5"></i>
                            Back to Home
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Room Data for JavaScript -->
    <script>
        const roomData = <?php 
            $data = [];
            foreach ($rooms as $room) {
                $data[$room['id']] = [
                    'name' => $room['name'],
                    'description' => $room['description'],
                    'capacity' => $room['capacity'],
                    'price' => $room['price']
                ];
            }
            echo json_encode($data);
        ?>;
        
        // Display room info when room is selected
        document.getElementById('roomSelect').addEventListener('change', function() {
            const roomId = this.value;
            const roomInfo = document.getElementById('roomInfo');
            const roomDescription = document.getElementById('roomDescription');
            const roomCapacity = document.getElementById('roomCapacity');
            
            if (roomId && roomData[roomId]) {
                roomDescription.textContent = roomData[roomId].description;
                roomCapacity.textContent = roomData[roomId].capacity;
                roomInfo.classList.remove('hidden');
            } else {
                roomInfo.classList.add('hidden');
            }
        });
        
        // Trigger on page load if room selected
        if (document.getElementById('roomSelect').value) {
            document.getElementById('roomSelect').dispatchEvent(new Event('change'));
        }
    </script>

    <!-- Date Validation Script -->
    <script>
        const checkInInput = document.getElementById('checkIn');
        const checkOutInput = document.getElementById('checkOut');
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
        
        // Form validation
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            const checkIn = checkInInput.value;
            const checkOut = checkOutInput.value;
            const roomSelect = document.getElementById('roomSelect').value;
            
            if (!roomSelect) {
                e.preventDefault();
                alert('Please select a room');
                return false;
            }
            
            if (checkIn && checkOut) {
                const checkInDate = new Date(checkIn);
                const checkOutDate = new Date(checkOut);
                
                if (checkOutDate <= checkInDate) {
                    e.preventDefault();
                    alert('Check-out date must be after check-in date');
                    return false;
                }
            }
            return true;
        });
    </script>

    <!-- Initialize Icons -->
    <script>
        lucide.createIcons();
    </script>

</body>
</html>