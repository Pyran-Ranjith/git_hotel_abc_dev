<?php
session_start();
require_once 'config/database.php';

$token = $_GET['token'] ?? '';

if (empty($token)) {
    die("Invalid verification token.");
}

try {
    $stmt = $pdo->prepare("
        UPDATE newsletter_subscribers 
        SET verified = 1, 
            verified_at = NOW(), 
            status = 'active' 
        WHERE verification_token = ? 
        AND verified = 0
    ");
    
    $stmt->execute([$token]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['newsletter_message'] = "Email verified successfully! You will now receive our newsletters.";
        $_SESSION['newsletter_type'] = "success";
    } else {
        $_SESSION['newsletter_message'] = "Invalid or already verified token.";
        $_SESSION['newsletter_type'] = "warning";
    }
    
} catch (PDOException $e) {
    error_log("Newsletter verification error: " . $e->getMessage());
    $_SESSION['newsletter_message'] = "Verification failed. Please try again.";
    $_SESSION['newsletter_type'] = "danger";
}

header('Location: index.php');
exit();
?>