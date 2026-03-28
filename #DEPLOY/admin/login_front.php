<!-- login_front.php -->
<?php
ob_start();
session_start();
require '../config/database.php';

//Retrive Generel settings
$stmt = $pdo->query("SELECT * FROM general_settings WHERE id = 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);
$setting = $stmt->fetchAll();

// Redirect if already logged in
if (isset($_SESSION['admin'])) {
    header("Location: sidebar_navigation.php");
    exit;
}

$error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=?");
    $stmt->execute([$_POST['username']]);
    $user = $stmt->fetch();

    if ($user && password_verify($_POST['password'], $user['password'])) {
        $_SESSION['admin'] = $user['username'];
        $_SESSION['admin_name'] = $user['username'];
        $_SESSION['user_name'] = $user['username'];
        $_SESSION['user_role'] = $user['role'] ?? 'admin';

        header("Location: sidebar_navigation.php");
        exit;
    } else {
        $error = "Invalid username or password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Red Lotus Bungalow CMS</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary-red: #D32F2F;
            --primary-red-hover: #B71C1C;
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
            background-color: var(--bg-light);
            color: var(--text-dark);
            padding: 40px 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            max-width: 500px;
            width: 100%;
            margin: 0 auto;
        }

        .welcome-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .welcome-header h1 {
            font-size: 2rem;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .welcome-header h1 i {
            color: var(--primary-red);
            margin-right: 10px;
        }

        .welcome-header p {
            color: var(--text-light);
        }

        .welcome-header p i {
            color: var(--primary-red);
            margin-right: 5px;
        }

        .card {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow-card);
            border: none;
            margin-bottom: 30px;
        }

        .card-header {
            background-color: var(--primary-red) !important;
            color: white !important;
            font-weight: 600;
            border-radius: var(--radius) var(--radius) 0 0 !important;
            padding: 15px 20px;
        }

        .card-header i {
            margin-right: 10px;
        }

        .card-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group i.input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-red);
            font-size: 1.1rem;
            z-index: 1;
        }

        .form-control {
            height: 50px;
            padding-left: 45px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-red);
            box-shadow: 0 0 0 4px rgba(211, 47, 47, 0.1);
            outline: none;
        }

        .form-label {
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 8px;
            display: block;
        }

        .form-label i {
            color: var(--primary-red);
            margin-right: 8px;
            width: 20px;
        }

        .required:after {
            content: " *";
            color: var(--primary-red);
        }

        .login-btn {
            width: 100%;
            height: 50px;
            background-color: var(--primary-red);
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .login-btn:hover {
            background-color: var(--primary-red-hover);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(211, 47, 47, 0.3);
        }

        .login-btn i {
            font-size: 1.1rem;
        }

        .login-btn:hover i {
            transform: translateX(5px);
        }

        .error-alert {
            background-color: #fee;
            border-left: 4px solid var(--primary-red);
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--primary-red);
            font-size: 0.9rem;
            animation: shake 0.5s ease;
        }

        @keyframes shake {

            0%,
            100% {
                transform: translateX(0);
            }

            10%,
            30%,
            50%,
            70%,
            90% {
                transform: translateX(-5px);
            }

            20%,
            40%,
            60%,
            80% {
                transform: translateX(5px);
            }
        }

        .demo-credentials {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 25px;
            border: 1px dashed #dee2e6;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .demo-credentials:hover {
            background-color: #e8f4fd;
            border-color: var(--primary-red);
        }

        .demo-credentials .icon {
            width: 40px;
            height: 40px;
            background-color: var(--primary-red);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .demo-credentials .text {
            flex: 1;
        }

        .demo-credentials .text p {
            margin: 0;
            font-size: 0.9rem;
        }

        .demo-credentials .text small {
            color: var(--text-light);
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
            cursor: pointer;
            z-index: 2;
        }

        .toggle-password:hover {
            color: var(--primary-red);
        }

        .footer-links {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }

        .footer-links a {
            color: var(--text-light);
            text-decoration: none;
            font-size: 0.85rem;
            margin: 0 10px;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: var(--primary-red);
        }

        .footer-links a i {
            margin-right: 5px;
        }

        @media (max-width: 576px) {
            body {
                padding: 20px 10px;
            }

            .card-body {
                padding: 20px;
            }
        }
    </style>
</head>

<body>
    <div class="login-container">
        <!-- Header like rooms/bookings pages -->
        <div class="welcome-header">
            <div class="d-flex justify-content-between align-items-center w-100">
                <img src="../assets/images/<?= $settings['logo_icon_path'] ?>">
                <h1>
                    <!-- <i class="fas fa-lock"></i> -->
                    <b>Login</b></h1>
            </div>
            <p><i class="fas fa-lotus"></i>Enter your credentials to access the CMS</p>
        </div>

        <!-- Login Card -->
        <div class="card shadow-lg">
            <div class="card-header">
                <i class="fas fa-sign-in-alt"></i> Login Form
            </div>
            <div class="card-body">
                <!-- Demo Credentials Box (like in bookings page) -->
                <div class="demo-credentials" onclick="fillDemoCredentials()">
                    <div class="icon">
                        <i class="fas fa-info"></i>
                    </div>
                    <div class="text">
                        <p><strong>Demo Credentials</strong></p>
                        <small><i class="fas fa-user me-1"></i> Username: <strong>admin</strong> | <i class="fas fa-key me-1"></i> Password: <strong>admin123</strong></small>
                    </div>
                </div>

                <!-- Error Message -->
                <?php if ($error): ?>
                    <div class="error-alert">
                        <i class="fas fa-exclamation-circle fa-lg"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Login Form -->
                <form method="POST" id="loginForm">
                    <!-- Username Field -->
                    <div class="form-group">
                        <label class="form-label required">
                            <i class="fas fa-user"></i>Username
                        </label>
                        <div style="position: relative;">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text"
                                name="username"
                                id="username"
                                class="form-control"
                                placeholder="Enter your username"
                                value=""
                                required>
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div class="form-group">
                        <label class="form-label required">
                            <i class="fas fa-key"></i>Password
                        </label>
                        <div style="position: relative;">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password"
                                name="password"
                                id="password"
                                class="form-control"
                                placeholder="Enter your password"
                                value=""
                                required>
                            <i class="fas fa-eye toggle-password" id="togglePassword"
                                onclick="togglePasswordVisibility()"></i>
                        </div>
                    </div>

                    <!-- Remember Me Checkbox -->
                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="rememberMe" checked>
                            <label class="form-check-label" for="rememberMe">
                                <i class="far fa-check-circle me-1" style="color: var(--primary-red);"></i>
                                Remember me on this device
                            </label>
                        </div>
                    </div>

                    <!-- Login Button -->
                    <button type="submit" class="login-btn" id="loginBtn">
                        <span><i class="fas fa-sign-in-alt me-2"></i>Login to Dashboard</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>

                <!-- Footer Links -->
                <div class="footer-links">
                    <a href="#"><i class="fas fa-question-circle"></i>Help</a>
                    <a href="#"><i class="fas fa-lock"></i>Privacy</a>
                    <a href="#"><i class="fas fa-cog"></i>Settings</a>
                </div>
            </div>
        </div>

        <!-- Version Info -->
        <div class="text-center mt-3 text-muted">
            <small><i class="fas fa-lotus me-1" style="color: var(--primary-red);"></i> Red Lotus Bungalow CMS v1.0</small>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Toggle password visibility
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('togglePassword');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Fill demo credentials
        function fillDemoCredentials() {
            document.getElementById('username').value = 'admin';
            document.getElementById('password').value = 'admin123';

            // Highlight effect
            const demoBox = document.querySelector('.demo-credentials');
            demoBox.style.backgroundColor = '#d4edda';
            setTimeout(() => {
                demoBox.style.backgroundColor = '#f8f9fa';
            }, 300);
        }

        // Form submission animation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('loginBtn');
            btn.innerHTML = '<span><i class="fas fa-spinner fa-spin me-2"></i>Logging in...</span>';
            btn.style.opacity = '0.8';
            btn.disabled = true;
        });

        // Auto-hide error after 5 seconds
        setTimeout(function() {
            const errorAlert = document.querySelector('.error-alert');
            if (errorAlert) {
                errorAlert.style.transition = 'opacity 0.5s ease';
                errorAlert.style.opacity = '0';
                setTimeout(() => errorAlert.remove(), 500);
            }
        }, 5000);

        // Add floating label effect
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.querySelector('.input-icon').style.color = 'var(--primary-red)';
            });

            input.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentElement.querySelector('.input-icon').style.color = '#aaa';
                }
            });
        });
    </script>
</body>

</html>
<?php ob_end_flush(); ?>