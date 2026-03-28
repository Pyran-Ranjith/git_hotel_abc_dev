<!-- sidebar_navigation.php -->
<?php
ob_start();
session_start();

// Check if user is logged in
if (!isset($_SESSION['admin'])) {
    header('Location: login_front.php');
    exit;
}
require '../config/database.php';
            /* Retrive Generel settings */
            $stmt = $pdo->query("SELECT * FROM general_settings WHERE id = 1");
            $settings = $stmt->fetch(PDO::FETCH_ASSOC);
            $setting = $stmt->fetchAll();
            $site_names_arr = explode(' ', $settings['site_name']);
            $i = count($site_names_arr);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Red Lotus Bunglow CMS - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            /* --sidebar-bg: #1e293b; */
            --sidebar-bg: #16162e;
            --sidebar-text: #94a3b8;
            --sidebar-active: #ffffff;
            --sidebar-active-bg: #334155;
            --accent-color: #3b82f6;
            --bg-body: #f1f5f9;
            --card-bg: #ffffff;
            --text-main: #0f172a;
            --border-color: #e2e8f0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            display: flex;
            min-height: 100vh;
            color: var(--text-main);
        }

        .sidebar {
            /* width: 260px; */
            width: 300px;
            background-color: var(--sidebar-bg);
            display: flex;
            flex-direction: column;
            color: var(--sidebar-text);
            flex-shrink: 0;
            height: 100vh;
            position: sticky;
            top: 0;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 24px;
            font-size: 1.25rem;
            font-weight: 600;
            color: white;
            border-bottom: 1px solid #334155;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-list {
            list-style: none;
            padding: 20px 0;
            flex: 1;
        }

        .nav-item {
            padding: 12px 24px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.2s;
            font-size: 0.95rem;
        }

        .nav-item:hover {
            color: white;
            background-color: rgba(255, 255, 255, 0.05);
        }

        .nav-item.active {
            color: white;
            background-color: var(--sidebar-active-bg);
            border-left: 4px solid var(--accent-color);
        }

        .nav-icon {
            width: 20px;
            text-align: center;
        }

        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            height: 100vh;
            overflow-y: auto;
            background-color: var(--bg-body);
        }

        .top-bar {
            background-color: white;
            height: 64px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 40px;
            border-bottom: 1px solid var(--border-color);
            flex-shrink: 0;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .page-heading {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-main);
        }

        .action-buttons {
            display: flex;
            gap: 12px;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.2s;
        }

        .btn-cancel {
            background-color: transparent;
            color: #64748b;
            border: 1px solid #cbd5e1;
        }

        .btn-cancel:hover {
            background-color: #f8fafc;
            color: #334155;
        }

        .btn-save {
            background-color: var(--accent-color);
            color: white;
        }

        .btn-save:hover {
            background-color: #2563eb;
            box-shadow: 0 2px 4px rgba(59, 130, 246, 0.3);
        }

        .content-container {
            padding: 40px;
            max-width: 900px;
            width: 100%;
            margin: 0 auto;
        }

        .card {
            background: var(--card-bg);
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            padding: 32px;
        }

        .card-header {
            margin-bottom: 24px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 16px;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
        }

        .toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background-color: #1e293b;
            color: white;
            padding: 12px 24px;
            border-radius: 6px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .toast.show {
            transform: translateY(0);
            opacity: 1;
        }

        .toast i {
            color: #22c55e;
        }

        #phpContentLoader {
            padding: 0;
            width: 100%;
            height: calc(100vh - 64px);
            overflow: hidden;
        }

        iframe {
            width: 100%;
            height: 100%;
            border: none;
            background: white;
        }

        .welcome-placeholder {
            display: flex;
            justify-content: center;
            align-items: center;
            height: calc(100vh - 200px);
            color: var(--text-light);
            font-size: 1.2rem;
        }

        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }

            .content-container {
                padding: 20px;
            }

            .top-bar {
                padding: 0 20px;
            }
        }
    </style>
</head>

<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="brand-line">
                <!-- <i class="fas fa-hotel"></i>
                <span>Red Lotus Bunglow</span> -->
            </div>
            <div class="user-line">
                <!-- <i class="fas fa-hotel" style="color: red;"></i>
                <span style="color: red; font-weight: 500;"><?php echo $settings['site_name'] ?></span> -->

            <a href="../index.php" class="flex items-center gap-4 group">
                <!-- <img id="navLogo" src="../assets/images/pattern2.png" -->
                <!-- <img id="navLogo" src="../assets/images/<?= $settings['logo_icon_path'] ?>" -->
                <img id="navLogo" src="../assets/images/<?= $settings['logo_icon_path'] ?>" width="120" height="110"
                    class="w-1 h-1 md:w-2 md:h-2 rounded-full border-2 border-gold shadow-lg object-cover relative z-10 transform group-hover:scale-105 transition-transform duration-300"
                    alt="Red Lotus Logo"
                    onerror="this.style.display='none';this.nextElementSibling.style.display='flex'"
                >
            </a>
                <h5 class="font-kugile text-2xl md:text-3xl font-bold tracking-wider uppercase text-[#D4AF37] group-hover:text-gold transition-colors duration-300 drop-shadow-sm"  style="color: #e85268;">
                    <?= $site_names_arr[0] ?> <?= $site_names_arr[1] ?>
                    <!-- <?= $site_names_arr[2] ?>  -->
                    <br />
                    <!-- <span class="text-lg md:text-base tracking-[0.2em] font-normal block"><?= $site_names_arr[2] ?></span> -->
                </h5>

            </div>
            <div class="user-line">
                <i class="fas fa-user" style="color: #3b82f6;"></i>
                <span style="color: #3b82f6; font-weight: 500;"><?php echo $_SESSION['user_name'] ?></span>
            </div>
        </div>

        <style>
            .sidebar-header {
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }

            .brand-line,
            .user-line {
                display: flex;
                align-items: center;
                gap: 10px;
                width: 100%;
            }

            .user-line {
                padding-left: 30px;
                font-size: 0.9rem;
            }
        </style>
        <ul class="nav-list">
            <li class="nav-item" id="dashboard-nav-item" data-href="dashboard_front.php">
                <span class="nav-icon"><i class="fas fa-home"></i></span> Dashboard
            </li>
            <?php if ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'editor') { ?>
                <li class="nav-item" id="rooms-nav-item" data-href="manage_rooms_front.php">
                    <span class="nav-icon"><i class="fas fa-bed"></i></span> Rooms
                </li>
            <?php } ?>
            <?php if ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'editor') { ?>
                <li class="nav-item" id="bookings-nav-item" data-href="manage_bookings_front.php">
                    <span class="nav-icon"><i class="fas fa-envelope"></i></span> Bookings
                </li>
            <?php } ?>
            <?php if ($_SESSION['user_role'] === 'admin') { ?>
                <li class="nav-item" id="users-nav-item" data-href="manage_users_front.php">
                    <span class="nav-icon"><i class="fas fa-envelope"></i></span> Users
                </li>
            <?php } ?>
            <?php if ($_SESSION['user_role'] === 'admin') { ?>
                <li class="nav-item" id="users-nav-item" data-href="manage_roles.php">
                    <span class="nav-icon"><i class="fas fa-envelope"></i></span> Roles
                </li>
            <?php } ?>
            <?php if ($_SESSION['user_role'] === 'admin') { ?>
                <li class="nav-item" id="users-nav-item" data-href="manage_newsletter_subscribers.php">
                    <span class="nav-icon"><i class="fas fa-envelope"></i></span> Newsletter Subscribers
                </li>
            <?php } ?>
            <?php if ($_SESSION['user_role'] === 'admin') { ?>
                <li class="nav-item" id="users-nav-item" data-href="manage_general_settings.php">
                    <span class="nav-icon"><i class="fas fa-envelope"></i></span> General settings
                </li>
            <?php } ?>
            <li class="nav-item" id="logout-nav-item" data-href="logout.php">
                <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span> Logout
            </li>
        </ul>
    </aside>

    <main class="main-content" id="rightPanel">
        <header class="top-bar">
            <div class="page-heading" id="currentPageTitle">Dashboard</div>
            <div class="action-buttons" id="actionButtons" style="display: none;">
                <!-- Action buttons will be hidden for PHP content -->
            </div>
        </header>

        <div id="panelContent" style="display: none;">
            <!-- This will be hidden, as we always load PHP content -->
        </div>

        <div id="phpContentLoader">
            <iframe id="phpFrame" src="dashboard_front.php"></iframe>
        </div>
    </main>

    <div id="toast" class="toast">
        <i class="fas fa-check-circle"></i>
        <span>Operation completed successfully!</span>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function showToast(message) {
            const toast = document.getElementById('toast');
            toast.querySelector('span').textContent = message;
            toast.classList.add('show');

            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        function loadPHPContent(url, title) {
            const loader = document.getElementById('phpContentLoader');
            const phpFrame = document.getElementById('phpFrame');

            document.getElementById('currentPageTitle').textContent = title;

            // Add timestamp to prevent caching
            phpFrame.src = url + '?t=' + new Date().getTime();
        }

        const navItems = document.querySelectorAll('.nav-item');
        const currentPageTitle = document.getElementById('currentPageTitle');

        // Set Dashboard as active by default
        navItems.forEach(item => {
            if (item.textContent.trim().includes('Dashboard')) {
                item.classList.add('active');
            }
        });

        navItems.forEach(item => {
            item.addEventListener('click', function() {
                navItems.forEach(nav => nav.classList.remove('active'));
                this.classList.add('active');

                const itemText = this.textContent.trim();
                const href = this.getAttribute('data-href');

                if (href) {
                    if (itemText.includes('Logout')) {
                        // Handle logout separately
                        if (confirm('Are you sure you want to logout?')) {
                            window.location.href = href;
                        }
                    } else {
                        loadPHPContent(href, itemText);
                    }
                }
            });
        });

        // Handle iframe load events to show any messages
        document.getElementById('phpFrame').addEventListener('load', function() {
            // You can add any cross-frame communication here if needed
            console.log('Content loaded:', this.contentWindow.location.href);
        });
    </script>
</body>

</html>