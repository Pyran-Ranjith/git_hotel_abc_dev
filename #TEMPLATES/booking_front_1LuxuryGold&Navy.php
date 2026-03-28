<!-- booking_front_option1.php -->
<?php
ob_start();
session_start();
require './config/database.php';

$stmt = $pdo->query("SELECT * FROM rooms WHERE status='Available'");
$rooms = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM general_settings WHERE id = 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

// Process booking (same as before)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_now'])) {
    // ... your existing booking processing code
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Your Stay | <?= $settings['site_name'] ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        * { font-family: 'Inter', sans-serif; }
        .playfair { font-family: 'Playfair Display', serif; }
        .bg-gradient-luxury {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
        }
        .gold-gradient {
            background: linear-gradient(135deg, #D4AF37 0%, #F3D572 100%);
        }
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        input, select, textarea {
            transition: all 0.3s ease;
        }
        input:focus, select:focus, textarea:focus {
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="bg-gradient-luxury min-h-screen py-12 px-4">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-12">
            <h1 class="text-5xl md:text-6xl playfair font-bold text-white mb-4">Book Your Sanctuary</h1>
            <div class="w-24 h-1 gold-gradient mx-auto rounded-full"></div>
            <p class="text-gray-300 mt-4 text-lg">Experience unparalleled luxury and comfort</p>
        </div>

        <div class="grid md:grid-cols-2 gap-8">
            <!-- Left Side - Room Showcase -->
            <div class="space-y-6">
                <div class="bg-white/10 backdrop-blur-lg rounded-2xl p-6 border border-white/20">
                    <h2 class="text-2xl playfair font-bold text-gold-400 mb-4">Featured Rooms</h2>
                    <div class="space-y-4">
                        <?php 
                        $featured_rooms = array_slice($rooms, 0, 3);
                        foreach ($featured_rooms as $room): 
                        ?>
                        <div class="bg-white/5 rounded-xl p-4 card-hover">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="text-xl font-bold text-white"><?= htmlspecialchars($room['name']) ?></h3>
                                    <p class="text-gray-300 text-sm mt-1"><?= htmlspecialchars($room['description']) ?></p>
                                    <div class="flex items-center gap-4 mt-3">
                                        <span class="text-xs text-gray-400"><i data-lucide="users" class="inline w-3 h-3"></i> <?= $room['capacity'] ?> Guests</span>
                                        <span class="text-xs text-gray-400"><i data-lucide="bed" class="inline w-3 h-3"></i> Luxury Suite</span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-gold-400 font-bold text-xl">Rs. <?= number_format($room['price'], 0) ?></div>
                                    <div class="text-gray-400 text-xs">/night</div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="bg-white/10 backdrop-blur-lg rounded-2xl p-6 border border-white/20">
                    <h2 class="text-2xl playfair font-bold text-gold-400 mb-4">Why Choose Us</h2>
                    <div class="space-y-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 gold-gradient rounded-full flex items-center justify-center">
                                <i data-lucide="crown" class="w-5 h-5 text-navy-900"></i>
                            </div>
                            <div>
                                <p class="text-white font-semibold">Best Price Guarantee</p>
                                <p class="text-gray-400 text-sm">Direct booking benefits</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 gold-gradient rounded-full flex items-center justify-center">
                                <i data-lucide="clock" class="w-5 h-5 text-navy-900"></i>
                            </div>
                            <div>
                                <p class="text-white font-semibold">Instant Confirmation</p>
                                <p class="text-gray-400 text-sm">Get WhatsApp notification</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 gold-gradient rounded-full flex items-center justify-center">
                                <i data-lucide="shield" class="w-5 h-5 text-navy-900"></i>
                            </div>
                            <div>
                                <p class="text-white font-semibold">Secure Booking</p>
                                <p class="text-gray-400 text-sm">256-bit SSL encryption</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side - Booking Form -->
            <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
                <div class="gold-gradient p-1">
                    <div class="bg-white p-8">
                        <h2 class="text-3xl playfair font-bold text-gray-800 mb-2">Reservation Details</h2>
                        <p class="text-gray-500 mb-6">Fill in your details to secure your stay</p>

                        <form method="POST" action="" class="space-y-5">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Full Name</label>
                                <div class="relative">
                                    <i data-lucide="user" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                                    <input type="text" name="name" required class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:border-gold-500 focus:ring-2 focus:ring-gold-200 transition">
                                </div>
                            </div>

                            <div class="grid md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email</label>
                                    <div class="relative">
                                        <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                                        <input type="email" name="email" required class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:border-gold-500 focus:ring-2 focus:ring-gold-200 transition">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Phone</label>
                                    <div class="relative">
                                        <i data-lucide="phone" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                                        <input type="tel" name="phone" required class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:border-gold-500 focus:ring-2 focus:ring-gold-200 transition">
                                    </div>
                                </div>
                            </div>

                            <div class="grid md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Check-in</label>
                                    <input type="date" name="check_in" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:border-gold-500 focus:ring-2 focus:ring-gold-200 transition">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Check-out</label>
                                    <input type="date" name="check_out" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:border-gold-500 focus:ring-2 focus:ring-gold-200 transition">
                                </div>
                            </div>

                            <div class="grid md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Room Type</label>
                                    <select name="room_type" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:border-gold-500 focus:ring-2 focus:ring-gold-200 transition">
                                        <option value="">Select a room</option>
                                        <?php foreach ($rooms as $room): ?>
                                            <option value="<?= $room['id'] ?>"><?= htmlspecialchars($room['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Guests</label>
                                    <select name="guests" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:border-gold-500 focus:ring-2 focus:ring-gold-200 transition">
                                        <option value="1">1 Guest</option>
                                        <option value="2">2 Guests</option>
                                        <option value="3">3 Guests</option>
                                        <option value="4">4 Guests</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Special Requests</label>
                                <textarea name="message" rows="3" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:border-gold-500 focus:ring-2 focus:ring-gold-200 transition" placeholder="Any special requests..."></textarea>
                            </div>

                            <button type="submit" name="book_now" class="w-full gold-gradient text-navy-900 font-bold py-4 rounded-xl hover:opacity-90 transition transform hover:scale-[1.02]">
                                <i data-lucide="check-circle" class="inline w-5 h-5 mr-2"></i>
                                Confirm Booking
                            </button>

                            <div class="text-center">
                                <a href="index.php" class="text-gray-500 hover:text-gold-600 transition inline-flex items-center gap-2">
                                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                                    Back to Home
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
        
        // Date validation
        const today = new Date().toISOString().split('T')[0];
        const checkIn = document.querySelector('input[name="check_in"]');
        const checkOut = document.querySelector('input[name="check_out"]');
        if(checkIn) checkIn.min = today;
        if(checkOut) checkOut.min = today;
        
        checkIn?.addEventListener('change', function() {
            checkOut.min = this.value;
        });
    </script>
</body>
</html>