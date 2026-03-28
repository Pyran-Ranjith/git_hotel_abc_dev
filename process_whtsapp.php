<?php
/* process_whatsapp.php */
session_start();
require_once './config/database.php';

// Get form data
$whatsapp_number = trim($_POST['whatsapp_number'] ?? '');
$whatsapp_text = trim($_POST['whatsapp_text'] ?? '');

// Validate inputs
$errors = [];

// Validate WhatsApp number
if (empty($whatsapp_number)) {
    $errors[] = "WhatsApp number is required";
} else {
    // Clean the number (remove all non-numeric characters)
    $clean_number = preg_replace('/[^0-9]/', '', $whatsapp_number);
    if (strlen($clean_number) < 10) {
        $errors[] = "Please enter a valid WhatsApp number (minimum 10 digits)";
    }
}

// Validate WhatsApp text
if (empty($whatsapp_text)) {
    $errors[] = "Message is required";
} elseif (strlen($whatsapp_text) < 2) {
    $errors[] = "Message must be at least 2 characters";
}

// If no errors, redirect to WhatsApp
if (empty($errors)) {
    try {
        // Clean the number again
        $clean_number = preg_replace('/[^0-9]/', '', $whatsapp_number);
        
        // URL encode the message
        $encoded_text = urlencode($whatsapp_text);
        
        // Debug - uncomment to see the URL
        // echo "https://wa.me/$clean_number?text=$encoded_text";
        // exit;
        
        // Redirect to WhatsApp
        header("Location: https://wa.me/$clean_number?text=$encoded_text");
        exit;
        
    } catch (Exception $e) {
        $_SESSION['chat_message'] = "Error: " . $e->getMessage();
        $_SESSION['chat_type'] = "danger";
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }
} else {
    // Store errors in session and redirect back
    $_SESSION['chat_message'] = implode("<br>", $errors);
    $_SESSION['chat_type'] = "danger";
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}
?>