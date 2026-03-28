<?php
// process_chat.php
session_start();
require_once './config/database.php';

// Get form data
$name = trim($_POST['chat_name'] ?? '');
$email = trim($_POST['chat_email'] ?? '');
$phone = trim($_POST['chat_phone'] ?? '');
$message = trim($_POST['chat_message'] ?? '');

// Validate inputs
$errors = [];

if (empty($name)) {
    $errors[] = "Name is required";
} elseif (strlen($name) < 2) {
    $errors[] = "Name must be at least 2 characters";
}

if (empty($message)) {
    $errors[] = "Message is required";
} elseif (strlen($message) < 5) {
    $errors[] = "Message must be at least 5 characters";
}

if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Please enter a valid email address";
}

if (!empty($phone) && !preg_match('/^[0-9+\-\s()]+$/', $phone)) {
    $errors[] = "Please enter a valid phone number";
}

// If no errors, save to database
if (empty($errors)) {
    try {
        // First, check if the chat_messages table exists, if not create it
        $table_check = $pdo->query("SHOW TABLES LIKE 'chat_messages'");
        if ($table_check->rowCount() == 0) {
            // Create the table if it doesn't exist
            $create_table = "
                CREATE TABLE IF NOT EXISTS chat_messages (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    email VARCHAR(255),
                    phone VARCHAR(50),
                    message TEXT NOT NULL,
                    status ENUM('pending', 'read', 'replied') DEFAULT 'pending',
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    read_at DATETIME NULL
                )
            ";
            $pdo->exec($create_table);
        }
        
        // Insert the chat message
        $stmt = $pdo->prepare("
            INSERT INTO chat_messages (name, email, phone, message, status, created_at) 
            VALUES (?, ?, ?, ?, 'pending', NOW())
        ");
        
        $result = $stmt->execute([$name, $email, $phone, $message]);
        
        if ($result) {
            $_SESSION['chat_message'] = "Thank you for reaching out! We'll get back to you shortly.";
            $_SESSION['chat_type'] = "success";
            
            // Optional: Send email notification to admin
            $admin_email = $settings['booking_email'] ?? 'admin@hotelabc.com';
            $subject = "New Chat Message from " . $name;
            $body = "Name: $name\nEmail: $email\nPhone: $phone\n\nMessage:\n$message";
            mail($admin_email, $subject, $body, "From: noreply@hotelabc.com");
            
        } else {
            $_SESSION['chat_message'] = "Failed to send message. Please try again.";
            $_SESSION['chat_type'] = "danger";
        }
        
    } catch (PDOException $e) {
        $_SESSION['chat_message'] = "Database error. Please try again later.";
        $_SESSION['chat_type'] = "danger";
        error_log("Chat message error: " . $e->getMessage());
    }
} else {
    // Store errors in session
    $_SESSION['chat_message'] = implode("<br>", $errors);
    $_SESSION['chat_type'] = "danger";
}

// Redirect back to the previous page
header('Location: ' . $_SERVER['HTTP_REFERER']);
exit;
?>
