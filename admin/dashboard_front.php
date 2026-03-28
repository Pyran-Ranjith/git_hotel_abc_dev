<!-- dashboard_front.php -->
<?php
ob_start();
session_start();

// Check if user is logged in
if (!isset($_SESSION['admin'])) {
    header('Location: login_front.php');
    exit;
}
require '../config/database.php';

  //Retrive rooms and bookings count
  $totalRooms = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
  $totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();

?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Red Lotus Bungalow | Admin Dashboard</title>
    <!-- Using Google Fonts for a modern typography -->
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet" />

    <style>
        /* --- CSS Reset & Base Variables --- */
        :root {
            --primary-red: #d32f2f;
            /* Deep Red matching your brand */
            --primary-red-hover: #b71c1c;
            --accent-gold: #ffc107;
            --text-dark: #333333;
            --text-light: #666666;
            --bg-light: #f4f7f6;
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
            font-family: "Poppins", sans-serif;
            background-color: var(--bg-light);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* --- Navigation Bar --- */
        .navbar {
            background-color: var(--primary-red);
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-brand {
            color: var(--white);
            text-decoration: none;
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Lotus Icon Simulation */
        .brand-icon {
            width: 32px;
            height: 32px;
            background-color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-red);
            font-size: 1.2rem;
        }

        .nav-menu {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
            padding: 8px 16px;
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.2);
            color: var(--white);
        }

        .nav-link.active {
            background-color: var(--white);
            color: var(--primary-red);
            font-weight: 600;
        }

        /* Mobile Menu Toggle */
        .menu-toggle {
            display: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* --- Main Content --- */
        .main-content {
            flex: 1;
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
            padding: 40px 20px;
        }

        .welcome-header {
            margin-bottom: 40px;
        }

        .welcome-header h1 {
            font-size: 2rem;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .welcome-header p {
            color: var(--text-light);
        }

        /* --- Stats Cards --- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: var(--white);
            padding: 30px;
            border-radius: var(--radius);
            box-shadow: var(--shadow-card);
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition:
                transform 0.3s ease,
                box-shadow 0.3s ease;
            border-left: 5px solid var(--primary-red);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .stat-info h3 {
            font-size: 0.9rem;
            text-transform: uppercase;
            color: var(--text-light);
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .stat-info .number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-dark);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background-color: #fff0f0;
            /* Light red bg */
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-red);
        }

        .stat-icon svg {
            width: 30px;
            height: 30px;
        }

        /* --- Action Section --- */
        .actions-section {
            margin-top: 20px;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-dark);
            border-left: 4px solid var(--primary-red);
            padding-left: 15px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .action-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow-card);
            text-decoration: none;
            color: var(--text-dark);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 20px;
            border: 1px solid transparent;
        }

        .action-card:hover {
            border-color: var(--primary-red);
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .action-icon {
            width: 50px;
            height: 50px;
            background-color: var(--bg-light);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-red);
        }

        .action-text h4 {
            font-size: 1.1rem;
            margin-bottom: 4px;
        }

        .action-text p {
            font-size: 0.85rem;
            color: var(--text-light);
        }

        .btn-logout {
            background-color: #ffebee;
            color: #d32f2f;
        }

        .btn-logout:hover {
            background-color: #ffcdd2;
        }

        /* --- Footer --- */
        footer {
            background-color: #1a1a1a;
            color: #b0b0b0;
            text-align: center;
            padding: 25px 20px;
            margin-top: auto;
            font-size: 0.9rem;
            border-top: 3px solid var(--primary-red);
        }

        /* --- Responsive Adjustments --- */
        @media (max-width: 768px) {
            .navbar {
                padding: 1rem;
            }

            .nav-menu {
                display: none;
                /* Hidden by default on mobile */
                flex-direction: column;
                position: absolute;
                top: 100%;
                left: 0;
                width: 100%;
                background-color: var(--primary-red);
                padding: 20px;
                box-shadow: 0 10px 10px rgba(0, 0, 0, 0.1);
            }

            .nav-menu.active {
                display: flex;
            }

            .nav-link {
                width: 100%;
                text-align: center;
                padding: 12px;
            }

            .menu-toggle {
                display: block;
            }

            .stat-info .number {
                font-size: 2rem;
            }
        }
    </style>
</head>

<body>
    <noscript>
        <!-- Navigation Bar -->
        <nav class="navbar">
            <div class="nav-container">
                <a href="index.php" class="navbar-brand">
                    <div class="brand-icon">❖</div>
                    Red Lotus Bungalow
                </a>

                <!-- Mobile Menu Icon -->
                <div class="menu-toggle" onclick="toggleMenu()">☰</div>

                <!-- Nav Links -->
                <div class="nav-menu" id="navMenu">
                    <a href="dashboard.php" class="nav-link active">Dashboard</a>
                    <a href="manage_rooms.php" class="nav-link">Rooms</a>
                    <a href="manage_bookings.php" class="nav-link">Bookings</a>
                    <a
                        href="logout.php"
                        class="nav-link"
                        style="background: rgba(0, 0, 0, 0.2)">Logout</a>
                </div>
            </div>
        </nav>
    </noscript>

    <!-- Main Content -->
    <main class="main-content">
        <div class="welcome-header">
            <h1>Admin Dashboard</h1>
            <p>Welcome back, Administrator. Here is today's overview.</p>
        </div>

        <!-- Stats Section -->
        <section class="stats-grid">
            <!-- Total Rooms Card -->
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Rooms</h3>
                    <div class="number"><?= $totalRooms ?></div>
                </div>
                <div class="stat-icon">
                    <!-- Bed Icon -->
                    <svg
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M20 12V8a2 2 0 00-2-2H6a2 2 0 00-2 2v4m16 0v6a2 2 0 01-2 2H6a2 2 0 01-2-2v-6m16 0H4m16 0a2 2 0 002-2v-4a2 2 0 00-2-2H6a2 2 0 00-2 2v4a2 2 0 002 2z" />
                    </svg>
                </div>
            </div>

            <!-- Total Bookings Card -->
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Bookings</h3>
                    <div class="number"><?= $totalBookings ?></div>
                </div>
                <div class="stat-icon">
                    <!-- Calendar Icon -->
                    <svg
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
            </div>
        </section>

        <!-- Quick Actions Section -->
        <section class="actions-section">
            <h2 class="section-title">Management Actions</h2>

            <div class="actions-grid">
                <!-- Manage Rooms -->
                <?php if ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'editor') { ?>
                    <a href="manage_rooms_front.php" class="action-card">
                        <div class="action-icon">
                            <svg
                                width="24"
                                height="24"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <div class="action-text">
                            <h4>Manage Rooms</h4>
                            <p>Add, edit, or remove room listings.</p>
                        </div>
                    </a>
                <?php } ?>

                <!-- Manage Bookings -->
                <a href="manage_bookings_front.php" class="action-card">
                    <div class="action-icon">
                        <svg
                            width="24"
                            height="24"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                    </div>
                    <div class="action-text">
                        <h4>Manage Bookings</h4>
                        <p>View reservation details and status.</p>
                    </div>
                </a>

                <!-- Logout (Styled as an action card for visibility) -->
                <a href="logout.php" class="action-card btn-logout">
                    <div class="action-icon">
                        <svg
                            width="24"
                            height="24"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </div>
                    <div class="action-text">
                        <h4>Logout</h4>
                        <p>Securely exit admin panel.</p>
                    </div>
                </a>
            </div>
        </section>
    </main>

    <noscript>
        <!-- Footer -->
        <footer>
            <p>&copy; 2026 Red Lotus Bungalow. All Rights Reserved.</p>
        </footer>
    </noscript>
    <!-- Minimal JavaScript for Mobile Menu -->
    <script>
        function toggleMenu() {
            const menu = document.getElementById("navMenu");
            menu.classList.toggle("active");
        }
    </script>
</body>

</html>