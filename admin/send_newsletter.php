<!-- send_newsletter.php -->
<?php
ob_start();
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['admin']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login_front.php');
    exit;
}

require '../config/database.php';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="newsletter_subscribers_' . date('Y-m-d') . '.csv"');

$stmt = $pdo->query("SELECT name, email, subscribed_at FROM newsletter_subscribers WHERE status = 'active' AND verified = 1");
$subscribers = $stmt->fetchAll();

$output = fopen('php://output', 'w');
fputcsv($output, ['Name', 'Email', 'Subscribed Date']);

foreach ($subscribers as $sub) {
    fputcsv($output, [$sub['name'], $sub['email'], $sub['subscribed_at']]);
}

fclose($output);
exit();
?>