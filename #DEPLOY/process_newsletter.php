<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    $errors = [];
    
    // Validation
    if (empty($name)) {
        $errors[] = "Name is required";
    } elseif (strlen($name) < 2) {
        $errors[] = "Name must be at least 2 characters";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $check_stmt = $pdo->prepare("SELECT id, status FROM newsletter_subscribers WHERE email = ?");
        $check_stmt->execute([$email]);
        $existing = $check_stmt->fetch();
        
        if ($existing) {
            if ($existing['status'] === 'active') {
                $_SESSION['newsletter_message'] = "This email is already subscribed!";
                $_SESSION['newsletter_type'] = "warning";
                header('Location: ' . $_SERVER['HTTP_REFERER']);
                exit();
            } elseif ($existing['status'] === 'unsubscribed') {
                // Reactivate subscription
                $update_stmt = $pdo->prepare("UPDATE newsletter_subscribers SET status = 'active', unsubscribed_at = NULL, updated_at = NOW() WHERE id = ?");
                $update_stmt->execute([$existing['id']]);
                $_SESSION['newsletter_message'] = "Welcome back! You have been re-subscribed.";
                $_SESSION['newsletter_type'] = "success";
                header('Location: ' . $_SERVER['HTTP_REFERER']);
                exit();
            }
        }
        
        // Generate verification token
        $verification_token = bin2hex(random_bytes(32));
        
        // Insert new subscriber
        try {
            $stmt = $pdo->prepare("
                INSERT INTO newsletter_subscribers 
                (name, email, ip_address, user_agent, verification_token) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([$name, $email, $ip_address, $user_agent, $verification_token]);
            $subscriber_id = $pdo->lastInsertId();
            
            // Send verification email (optional)
            sendVerificationEmail($email, $name, $verification_token);
            
            $_SESSION['newsletter_message'] = "Thank you for subscribing! Please check your email to verify your subscription.";
            $_SESSION['newsletter_type'] = "success";
            
        } catch (PDOException $e) {
            error_log("Newsletter subscription error: " . $e->getMessage());
            $_SESSION['newsletter_message'] = "Something went wrong. Please try again later.";
            $_SESSION['newsletter_type'] = "danger";
        }
        
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit();
    } else {
        $_SESSION['newsletter_message'] = implode(", ", $errors);
        $_SESSION['newsletter_type'] = "danger";
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit();
    }
}

function sendVerificationEmail($email, $name, $token) {
    $subject = "Verify Your Newsletter Subscription";
    $verification_link = "http://" . $_SERVER['HTTP_HOST'] . "/verify_newsletter.php?token=" . $token;
    
    $message = "
    <html>
    <head>
        <title>Newsletter Subscription Verification</title>
    </head>
    <body>
        <h2>Welcome to Our Newsletter!</h2>
        <p>Dear $name,</p>
        <p>Thank you for subscribing to our newsletter. Please click the link below to verify your email address:</p>
        <p><a href='$verification_link'>Verify Subscription</a></p>
        <p>If you didn't subscribe to our newsletter, please ignore this email.</p>
        <br>
        <p>Best regards,<br>Hotel Abc Team</p>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@hotelabc.com" . "\r\n";
    
    mail($email, $subject, $message, $headers);
}
?>