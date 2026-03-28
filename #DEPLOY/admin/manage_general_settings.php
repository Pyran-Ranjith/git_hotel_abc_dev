<!-- manage_general_settings.php -->
<?php
ob_start();
session_start();

// Debug mode - set to false for production, true for development
if (!isset($_SESSION['debug_mode'])) {
    $_SESSION['debug_mode'] = false;
}

// Toggle debug mode via URL parameter
if (isset($_GET['debug'])) {
    if ($_GET['debug'] === 'on') {
        $_SESSION['debug_mode'] = true;
    } elseif ($_GET['debug'] === 'off') {
        $_SESSION['debug_mode'] = false;
    }
}

// Check if user is logged in
if (!isset($_SESSION['admin'])) {
    header('Location: login_front.php');
    exit;
}

require '../config/database.php';

// Get current settings
try {
    $stmt = $pdo->query("SELECT * FROM general_settings WHERE id = 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    // If no settings exist, create default
    if (!$settings) {
        $insert = $pdo->prepare("INSERT INTO general_settings (site_name, phone, email, address, logo_path, logo_icon_path) VALUES (?, ?, ?, ?, ?, ?)");
        $insert->execute([
            'Red Lotus Bungalow',
            '+94 71 707 5724',
            'info@redlotusbungalow.com',
            'Kithalella, Ella, Sri Lanka',
            'https://images.unsplash.com/photo-1544984243-ec57ea16fe25?q=80&w=2574&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1544984243-ec57ea16fe25?q=80&w=2574&auto=format&fit=crop'
        ]);

        $stmt = $pdo->query("SELECT * FROM general_settings WHERE id = 1");
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    die("Database connection error: " . $e->getMessage());
}

// Variable to track if we need to show replace confirmation
$show_replace_confirm = false;
$temp_file = '';
$original_filename = '';
$upload_type = '';

// Check if we have a pending file upload for logo
if (isset($_SESSION['pending_upload_logo'])) {
    $show_replace_confirm = true;
    $temp_file = $_SESSION['pending_upload_logo']['temp_file'];
    $original_filename = $_SESSION['pending_upload_logo']['original_filename'];
    $upload_type = 'logo';
}

// Check if we have a pending file upload for icon
if (isset($_SESSION['pending_upload_icon'])) {
    $show_replace_confirm = true;
    $temp_file = $_SESSION['pending_upload_icon']['temp_file'];
    $original_filename = $_SESSION['pending_upload_icon']['original_filename'];
    $upload_type = 'icon';
}

/* ================= HANDLE REPLACE CONFIRMATION ================= */
if (isset($_POST['replace_confirm']) && $_POST['replace_confirm'] === 'yes') {
    $upload_type = $_SESSION['pending_upload_type'];

    if ($upload_type === 'logo') {
        $temp_file = $_SESSION['pending_upload_logo']['temp_file'];
        $target_filename = $_SESSION['pending_upload_logo']['target_filename'];
    } else {
        $temp_file = $_SESSION['pending_upload_icon']['temp_file'];
        $target_filename = $_SESSION['pending_upload_icon']['target_filename'];
    }

    $target_dir = $_SERVER['DOCUMENT_ROOT'] . "/git_abc_hotel/assets/images/";
    $target_file = $target_dir . $target_filename;

    // Move the temp file to final destination (overwrite)
    if (rename($temp_file, $target_file)) {
        $field_name = ($upload_type === 'logo') ? 'logo_path' : 'logo_icon_path';

        // Update the database with the filename
        try {
            $stmt = $pdo->prepare("UPDATE general_settings SET $field_name = ? WHERE id = 1");
            $stmt->execute([$target_filename]);
            $_SESSION['settings_alert_type'] = "success";
            $_SESSION['settings_status'] = ucfirst($upload_type) . " replaced successfully!";
        } catch (PDOException $e) {
            $_SESSION['settings_alert_type'] = "danger";
            $_SESSION['settings_status'] = "Database Error: " . $e->getMessage();
        }
    } else {
        $_SESSION['settings_alert_type'] = "danger";
        $_SESSION['settings_status'] = "Failed to replace file!";
    }

    // Clear pending upload
    unset($_SESSION['pending_upload_logo']);
    unset($_SESSION['pending_upload_icon']);
    unset($_SESSION['pending_upload_type']);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

if (isset($_POST['replace_confirm']) && $_POST['replace_confirm'] === 'no') {
    // User chose not to replace, delete temp file
    if (isset($_SESSION['pending_upload_logo']) && file_exists($_SESSION['pending_upload_logo']['temp_file'])) {
        unlink($_SESSION['pending_upload_logo']['temp_file']);
        unset($_SESSION['pending_upload_logo']);
    }
    if (isset($_SESSION['pending_upload_icon']) && file_exists($_SESSION['pending_upload_icon']['temp_file'])) {
        unlink($_SESSION['pending_upload_icon']['temp_file']);
        unset($_SESSION['pending_upload_icon']);
    }
    unset($_SESSION['pending_upload_type']);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= UPDATE SETTINGS ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['replace_confirm'])) {

    // Handle logo upload
    $logo_path = $settings['logo_path'] ?? null;
    $logo_icon_path = $settings['logo_icon_path'] ?? null;

    // Check if logo file was uploaded
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $target_dir = $_SERVER['DOCUMENT_ROOT'] . "/git_abc_hotel/assets/images/";

        // Create directory if it doesn't exist
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        // Also check permissions
        if (!is_writable($target_dir)) {
            chmod($target_dir, 0777);
        }

        // Use original filename
        $original_filename = $_FILES["logo"]["name"];
        $file_extension = pathinfo($original_filename, PATHINFO_EXTENSION);

        // Clean filename - remove special characters, spaces
        $clean_filename = preg_replace("/[^a-zA-Z0-9]/", "_", pathinfo($original_filename, PATHINFO_FILENAME));
        $new_filename = $clean_filename . "." . $file_extension;
        $target_file = $target_dir . $new_filename;

        // Check if file already exists
        if (file_exists($target_file)) {
            // Store file temporarily and ask for confirmation
            $temp_dir = $_SERVER['DOCUMENT_ROOT'] . "/git_abc_hotel/temp/";
            if (!file_exists($temp_dir)) {
                mkdir($temp_dir, 0777, true);
            }

            $temp_file = $temp_dir . "temp_logo_" . time() . "_" . $original_filename;
            move_uploaded_file($_FILES["logo"]["tmp_name"], $temp_file);

            // Store in session for confirmation
            $_SESSION['pending_upload_logo'] = [
                'temp_file' => $temp_file,
                'original_filename' => $original_filename,
                'target_filename' => $new_filename
            ];
            $_SESSION['pending_upload_type'] = 'logo';

            // Store other form data
            $_SESSION['pending_form_data'] = [
                'site_name' => $_POST['site_name'],
                'phone' => $_POST['phone'],
                'email' => $_POST['email'],
                'address' => $_POST['address'],
                'facebook_url' => $_POST['facebook_url'] ?? '',
                'instagram_url' => $_POST['instagram_url'] ?? '',
                'twitter_url' => $_POST['twitter_url'] ?? '',
                'booking_email' => $_POST['booking_email'] ?? '',
                'checkin_time' => $_POST['checkin_time'] ?? '14:00',
                'checkout_time' => $_POST['checkout_time'] ?? '11:00',
                'currency' => $_POST['currency'] ?? 'USD',
                'tax_rate' => $_POST['tax_rate'] ?? 10.00,
                'logo_icon_path' => $_POST['logo_icon_path'] ?? ''
            ];

            // Redirect to show confirmation
            header("Location: " . $_SERVER['PHP_SELF'] . "?confirm_replace=1");
            exit;
        } else {
            // File doesn't exist, just upload it
            if (move_uploaded_file($_FILES["logo"]["tmp_name"], $target_file)) {
                $logo_path = $new_filename;

                if ($_SESSION['debug_mode']) {
                    error_log("Logo uploaded successfully to: " . $target_file);
                }
            }
        }
    }

    // Check if icon file was uploaded
    if (isset($_FILES['logo_icon']) && $_FILES['logo_icon']['error'] == 0) {
        $target_dir = $_SERVER['DOCUMENT_ROOT'] . "/git_abc_hotel/assets/images/";

        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        if (!is_writable($target_dir)) {
            chmod($target_dir, 0777);
        }

        // Use original filename
        $original_filename = $_FILES["logo_icon"]["name"];
        $file_extension = pathinfo($original_filename, PATHINFO_EXTENSION);

        // Clean filename - remove special characters, spaces
        $clean_filename = preg_replace("/[^a-zA-Z0-9]/", "_", pathinfo($original_filename, PATHINFO_FILENAME));
        $new_filename = $clean_filename . "." . $file_extension;
        $target_file = $target_dir . $new_filename;

        if (file_exists($target_file)) {
            $temp_dir = $_SERVER['DOCUMENT_ROOT'] . "/git_abc_hotel/temp/";
            if (!file_exists($temp_dir)) {
                mkdir($temp_dir, 0777, true);
            }

            $temp_file = $temp_dir . "temp_icon_" . time() . "_" . $original_filename;
            move_uploaded_file($_FILES["logo_icon"]["tmp_name"], $temp_file);

            $_SESSION['pending_upload_icon'] = [
                'temp_file' => $temp_file,
                'original_filename' => $original_filename,
                'target_filename' => $new_filename
            ];
            $_SESSION['pending_upload_type'] = 'icon';

            $_SESSION['pending_form_data'] = [
                'site_name' => $_POST['site_name'],
                'phone' => $_POST['phone'],
                'email' => $_POST['email'],
                'address' => $_POST['address'],
                'facebook_url' => $_POST['facebook_url'] ?? '',
                'instagram_url' => $_POST['instagram_url'] ?? '',
                'twitter_url' => $_POST['twitter_url'] ?? '',
                'booking_email' => $_POST['booking_email'] ?? '',
                'checkin_time' => $_POST['checkin_time'] ?? '14:00',
                'checkout_time' => $_POST['checkout_time'] ?? '11:00',
                'currency' => $_POST['currency'] ?? 'USD',
                'tax_rate' => $_POST['tax_rate'] ?? 10.00,
                'logo_path' => $_POST['logo_path'] ?? ''
            ];

            header("Location: " . $_SERVER['PHP_SELF'] . "?confirm_replace=1");
            exit;
        } else {
            if (move_uploaded_file($_FILES["logo_icon"]["tmp_name"], $target_file)) {
                $logo_icon_path = $new_filename;

                if ($_SESSION['debug_mode']) {
                    error_log("Icon uploaded successfully to: " . $target_file);
                }
            }
        }
    }

    // Handle text field inputs if no files uploaded
    if (!empty($_POST['logo_path']) && (!isset($_FILES['logo']) || $_FILES['logo']['error'] != 0)) {
        if (filter_var($_POST['logo_path'], FILTER_VALIDATE_URL)) {
            $logo_path = $_POST['logo_path'];
        } else {
            $path_parts = pathinfo($_POST['logo_path']);
            $logo_path = $path_parts['basename'];
        }
    }

    if (!empty($_POST['logo_icon_path']) && (!isset($_FILES['logo_icon']) || $_FILES['logo_icon']['error'] != 0)) {
        if (filter_var($_POST['logo_icon_path'], FILTER_VALIDATE_URL)) {
            $logo_icon_path = $_POST['logo_icon_path'];
        } else {
            $path_parts = pathinfo($_POST['logo_icon_path']);
            $logo_icon_path = $path_parts['basename'];
        }
    }

    // Update all settings
    try {
        $stmt = $pdo->prepare("UPDATE general_settings SET 
            site_name = ?,
            phone = ?,
            email = ?,
            address = ?,
            logo_path = ?,
            logo_icon_path = ?,
            notice_title = ?,
            notice_message = ?,
            notice_date = ?,
            notice_enabled = ?,
            notice_button_text = ?,
            facebook_url = ?,
            instagram_url = ?,
            twitter_url = ?,
            booking_email = ?,
            checkin_time = ?,
            checkout_time = ?,
            currency = ?,
            tax_rate = ?
            WHERE id = 1");

        $result = $stmt->execute([
            $_POST['site_name'],
            $_POST['phone'],
            $_POST['email'],
            $_POST['address'],
            $logo_path,
            $logo_icon_path,
            $_POST['notice_title'] ?? 'Welcome to Our Website!',
            $_POST['notice_message'] ?? 'We are currently upgrading some features to serve you better. Everything is working normally. Thank you for your support!',
            $_POST['notice_date'] ?? date('d-M-Y') . ' at ' . date('H.i'),
            $_POST['notice_enabled'] ?? 1,
            $_POST['notice_button_text'] ?? 'Continue to Site',
            $_POST['facebook_url'] ?? '',
            $_POST['instagram_url'] ?? '',
            $_POST['twitter_url'] ?? '',
            $_POST['booking_email'] ?? '',
            $_POST['checkin_time'] ?? '14:00',
            $_POST['checkout_time'] ?? '11:00',
            $_POST['currency'] ?? 'USD',
            $_POST['tax_rate'] ?? 10.00
        ]);

        if ($result) {
            $_SESSION['settings_alert_type'] = "success";
            $_SESSION['settings_status'] = "Settings Updated Successfully!";
        } else {
            $_SESSION['settings_alert_type'] = "danger";
            $_SESSION['settings_status'] = "Update Failed! Please try again.";
        }
    } catch (PDOException $e) {
        $_SESSION['settings_alert_type'] = "danger";
        $_SESSION['settings_status'] = "Database Error: " . $e->getMessage();
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

/* ================= SESSION ALERT ================= */
$settings_status = $_SESSION['settings_status'] ?? '';
$settings_alert_type = $_SESSION['settings_alert_type'] ?? '';
unset($_SESSION['settings_status'], $_SESSION['settings_alert_type']);

// Debug info variables - only calculated if debug mode is on
if ($_SESSION['debug_mode']) {
    $upload_path = $_SERVER['DOCUMENT_ROOT'] . "/git_abc_hotel/assets/images/";
    $upload_exists = file_exists($upload_path) ? 'Yes' : 'No';
    $upload_writable = is_writable($upload_path) ? 'Yes' : 'No';
    $relative_upload_path = "/git_abc_hotel/assets/images/";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Settings | Red Lotus Bungalow CMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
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
            padding: 20px;
        }

        .welcome-header {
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
            border: none;
            border-radius: var(--radius);
            box-shadow: var(--shadow-card);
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

        .form-section {
            padding: 20px;
        }

        .form-group {
            margin-bottom: 25px;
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

        .form-control,
        .form-select {
            height: 45px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-red);
            box-shadow: 0 0 0 4px rgba(211, 47, 47, 0.1);
            outline: none;
        }

        textarea.form-control {
            height: auto;
            min-height: 100px;
        }

        .logo-upload-wrapper {
            display: flex;
            align-items: center;
            gap: 24px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .logo-preview {
            width: 120px;
            height: 120px;
            background-color: #f1f5f9;
            border-radius: 8px;
            border: 2px dashed #cbd5e1;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            color: #94a3b8;
        }

        .logo-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .upload-btn-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1;
            min-width: 250px;
        }

        .file-input {
            display: none;
        }

        .custom-file-upload {
            display: inline-block;
            padding: 10px 20px;
            cursor: pointer;
            background-color: var(--primary-red);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 0.95rem;
            transition: all 0.2s;
            text-align: center;
        }

        .custom-file-upload-a {
            display: inline-block;
            padding: 10px 20px;
            cursor: pointer;
            background-color: #3b82f6;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 0.95rem;
            transition: all 0.2s;
            text-align: center;
        }

        .custom-file-upload:hover {
            background-color: var(--primary-red-hover);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(211, 47, 47, 0.3);
        }

        .custom-file-upload-a:hover {
            background-color: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(33, 150, 243, 0.3);
        }

        .upload-helper-text {
            font-size: 0.85rem;
            color: #6c757d;
        }

        .logo-path-input {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px dashed #dee2e6;
        }

        .logo-path-input .input-group {
            display: flex;
            align-items: center;
        }

        .logo-path-input .input-group-text {
            background-color: var(--primary-red);
            color: white;
            border: none;
        }

        .action-buttons {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }

        .btn {
            padding: 10px 24px;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-cancel {
            background-color: #6c757d;
            color: white;
        }

        .btn-cancel:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }

        .btn-save {
            background-color: var(--primary-red);
            color: white;
        }

        .btn-save:hover {
            background-color: var(--primary-red-hover);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(211, 47, 47, 0.3);
        }

        .btn i {
            font-size: 1rem;
        }

        .row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }

        .col-md-6 {
            width: 50%;
            padding: 0 10px;
        }

        .col-md-12 {
            width: 100%;
            padding: 0 10px;
        }

        .btn-create-folder {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 10px;
        }

        .filename-example {
            background-color: #e9ecef;
            padding: 5px 10px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 0.9rem;
        }

        /* Debug styles */
        .debug-info {
            background: #f8f9fa;
            border-left: 4px solid #17a2b8;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            position: relative;
        }

        .debug-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #dee2e6;
        }

        .debug-toggle {
            position: fixed;
            bottom: 10px;
            left: 10px;
            z-index: 9999;
            opacity: 0.3;
            transition: opacity 0.3s ease;
        }

        .debug-toggle:hover {
            opacity: 1;
        }

        .debug-toggle a {
            background: #17a2b8;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        /* Modal styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.show {
            display: flex;
        }

        .modal-content {
            background-color: white;
            padding: 30px;
            border-radius: 12px;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }

        .modal-content h3 {
            color: var(--primary-red);
            margin-bottom: 15px;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .modal-buttons .btn {
            flex: 1;
        }

        .section-divider {
            margin: 40px 0 20px;
            border-top: 2px solid #e0e0e0;
            position: relative;
        }

        .section-divider span {
            position: absolute;
            top: -12px;
            left: 20px;
            background: white;
            padding: 0 15px;
            font-weight: 600;
            color: var(--primary-red);
            text-transform: uppercase;
            font-size: 0.9rem;
        }

        /* DateTime Picker Styles */
        .datetime-popup {
            position: absolute;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
            padding: 15px;
            z-index: 10000;
            width: 280px;
            margin-top: 5px;
        }

        .datetime-header {
            background: #17a2b8;
            color: white;
            padding: 10px;
            margin: -15px -15px 10px -15px;
            border-radius: 8px 8px 0 0;
            font-weight: 600;
            text-align: center;
        }

        .datetime-datepicker {
            margin-bottom: 10px;
        }

        .datetime-month {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding: 0 5px;
        }

        .datetime-month select {
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        .datetime-weekdays {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            text-align: center;
            font-weight: 600;
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }

        .datetime-days {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 2px;
        }

        .datetime-day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border-radius: 4px;
            font-size: 13px;
            transition: all 0.2s;
        }

        .datetime-day:hover {
            background-color: #e9ecef;
        }

        .datetime-day.selected {
            background-color: #17a2b8;
            color: white;
        }

        .datetime-day.other-month {
            color: #ccc;
        }

        .datetime-timepicker {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .datetime-timepicker label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #495057;
            font-size: 14px;
        }

        .datetime-time-selectors {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .datetime-time-selectors select {
            flex: 1;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            background: white;
        }

        .datetime-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .datetime-actions button {
            flex: 1;
            padding: 8px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.2s;
        }

        .datetime-actions .btn-now {
            background-color: #17a2b8;
            color: white;
        }

        .datetime-actions .btn-now:hover {
            background-color: #138496;
        }

        .datetime-actions .btn-clear {
            background-color: #6c757d;
            color: white;
        }

        .datetime-actions .btn-clear:hover {
            background-color: #5a6268;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .col-md-6 {
                width: 100%;
            }

            .logo-upload-wrapper {
                flex-direction: column;
                align-items: flex-start;
            }

            .upload-btn-group {
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <!-- Replace Confirmation Modal -->
    <!-- <?php if (isset($_GET['confirm_replace']) && (isset($_SESSION['pending_upload_logo']) || isset($_SESSION['pending_upload_icon']))): ?>
        <div class="modal-overlay show">
            <div class="modal-content">
                <h3><i class="fas fa-exclamation-triangle" style="color: #ffc107;"></i> File Already Exists</h3>
                <p>The file <strong><?= htmlspecialchars($original_filename) ?></strong> already exists in the images folder.</p>
                <p>What would you like to do?</p>
                <form method="POST">
                    <div class="modal-buttons">
                        <button type="submit" name="replace_confirm" value="yes" class="btn btn-save">
                            <i class="fas fa-check"></i> Replace
                        </button>
                        <button type="submit" name="replace_confirm" value="no" class="btn btn-cancel">
                            <i class="fas fa-times"></i> Keep Existing
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?> -->

    <!-- Debug Info - Only shows when debug mode is ON -->
    <?php if (isset($_SESSION['debug_mode']) && $_SESSION['debug_mode'] === true): ?>
        <div class="debug-info">
            <div class="debug-header">
                <strong><i class="fas fa-bug" style="color: #17a2b8;"></i> Debug Mode Active</strong>
                <a href="?debug=off" class="btn btn-sm" style="background: #dc3545; color: white; padding: 3px 12px; border-radius: 4px; text-decoration: none; font-size: 12px;">
                    <i class="fas fa-power-off"></i> Turn Debug Off
                </a>
            </div>
            <strong><i class="fas fa-info-circle"></i> Upload Info:</strong><br>
            Images Folder: <?= $relative_upload_path ?><br>
            Folder Exists: <strong><?= $upload_exists ?></strong><br>
            Folder Writable: <strong><?= $upload_writable ?></strong><br>
            <strong>Filename format:</strong> <span class="filename-example">original_filename.jpg</span> (keeps your original filename)<br>
            <?php if ($upload_exists === 'No'): ?>
                <button class="btn-create-folder" onclick="createUploadFolder()">
                    <i class="fas fa-folder-plus"></i> Create Upload Folder
                </button>
            <?php endif; ?>
            <small class="text-muted d-block mt-2">Both logo and icon keep their original filenames. If a file with the same name exists, you'll be asked to replace it.</small>

            <!-- Additional debug info -->
            <div style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed #dee2e6;">
                <small><strong>Session Data:</strong><br>
                    Debug Mode: <?= $_SESSION['debug_mode'] ? 'ON' : 'OFF' ?><br>
                    Admin: <?= $_SESSION['admin'] ?? 'Not set' ?><br>
                </small>
            </div>
        </div>
    <?php endif; ?>

    <!-- Debug Toggle Button (only visible when debug is OFF) -->
    <?php if (!isset($_SESSION['debug_mode']) || $_SESSION['debug_mode'] === false): ?>
        <div class="debug-toggle">
            <a href="?debug=on" title="Enable Debug Mode">
                <i class="fas fa-bug"></i> Debug
            </a>
        </div>
    <?php endif; ?>

    <div class="welcome-header">
        <h1><i class="fas fa-cog"></i><b>General Settings</b></h1>
        <p><i class="fas fa-sliders-h"></i>Configure your website settings and preferences</p>
    </div>

    <?php if ($settings_status): ?>
        <div class="alert alert-<?= $settings_alert_type ?> alert-dismissible fade show" role="alert">
            <i class="fas <?= $settings_alert_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> me-2"></i>
            <?= htmlspecialchars($settings_status); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="settingsForm" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
        <!-- Main Settings Card -->
        <div class="card shadow-lg">
            <div class="card-header">
                <i class="fas fa-building"></i> General Information
            </div>
            <div class="card-body">
                <div class="form-section">
                    <!-- Logo Upload Section -->
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-image"></i>Site Logo (Main Logo)
                        </label>

                        <div class="logo-upload-wrapper">
                            <div class="logo-preview">
                                <?php
                                $logo_src = "https://via.placeholder.com/120x120?text=No+Logo";
                                if (!empty($settings['logo_path'])) {
                                    if (filter_var($settings['logo_path'], FILTER_VALIDATE_URL)) {
                                        $logo_src = $settings['logo_path'];
                                    } else {
                                        $logo_src = "/git_abc_hotel/assets/images/" . $settings['logo_path'];
                                    }
                                }
                                ?>
                                <img src="<?= $logo_src ?>" alt="Site Logo not found. . " id="logoPreview" onerror="this.src='https://via.placeholder.com/120x120?text=Image+Not+Found'">
                            </div>
                            <div class="upload-btn-group">
                                <!-- FIXED: Changed for="iconInput" to for="logoInput" -->
                                <label for="logoInput" class="custom-file-upload">
                                    <i class="fas fa-folder-open"></i> Choose Logo File
                                </label>

                                <input type="file" id="logoInput" name="logo" class="file-input" accept="image/*" onchange="previewImage(event, 'logoPreview', 'logo_path')">
                                <span class="upload-helper-text" id="logoFileName">
                                    <i class="far fa-file-image"></i> No file chosen
                                </span>
                                <small class="text-muted">Max file size: 2MB | Keeps your original filename</small>
                            </div>
                        </div>

                        <div class="logo-path-input">
                            <label class="form-label">
                                <i class="fas fa-link"></i>Logo URL or Name
                            </label>

                            <noscript>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-globe"></i></span>
                                    <input type="text"
                                        name="logo_path"
                                        id="logo_path"
                                        class="form-control"

                                        placeholder="my-logo.jpg or https://example.com/logo.jpg"
                                        value="<?= htmlspecialchars($settings['logo_path'] ?? '') ?>"
                                        onchange="previewPath('logo_path', 'logoPreview', 'logoInput', 'logoFileName')">
                            </noscript>

                            <input type="text"
                                name="logo_path"
                                id="logo_path"
                                class="form-control"

                                value="<?= htmlspecialchars($settings['logo_path'] ?? '') ?>"
                                onchange="previewPath('logo_path', 'logoPreview', 'logoInput', 'logoFileName')">
                        </div>
                        <small class="text-muted">Enter filename (e.g., my-logo.jpg) or full URL</small>
                    </div>
                </div>

                <hr class="border border-3 border-dark">

                <!-- Icon Upload Section -->
                <div class="form-group mt-5">
                    <label class="form-label" style="color: blue;">
                        <i class="fas fa-icons" style="color:blue;"></i>
                        Site Logo Icon
                    </label>

                    <div class="logo-upload-wrapper">
                        <div class="logo-preview">
                            <?php
                            $icon_src = "https://via.placeholder.com/120x120?text=No+Icon";
                            if (!empty($settings['logo_icon_path'])) {
                                if (filter_var($settings['logo_icon_path'], FILTER_VALIDATE_URL)) {
                                    $icon_src = $settings['logo_icon_path'];
                                } else {
                                    $icon_src = "/git_abc_hotel/assets/images/" . $settings['logo_icon_path'];
                                }
                            }
                            ?>
                            <img src="<?= $icon_src ?>" alt="Site Icon" id="iconPreview" onerror="this.src='https://via.placeholder.com/120x120?text=Image+Not+Found'">
                        </div>
                        <div class="upload-btn-group-a">
                            <!-- This is already correct -->
                            <label for="iconInput" class="custom-file-upload-a">
                                <i class="fas fa-folder-open"></i>
                                Choose Logo Icon File
                            </label>
                            <input type="file" id="iconInput" name="logo_icon" class="file-input" accept="image/*" onchange="previewImage(event, 'iconPreview', 'logo_icon_path')">
                            <span class="upload-helper-text" id="iconFileName">
                                <i class="far fa-file-image"></i> No file chosen
                            </span>
                        </div>
                    </div>

                    <div class="logo-path-input">
                        <label class="form-label" style="color: blue;">
                            <i class="fas fa-link" style="color:blue;"></i>Icon URL or Name
                        </label>
                        <div class="input-group">
                            <span class="input-group-text" style="background-color: #3b82f6;"><i class="fas fa-globe" style="color:white;"></i></span>
                            <input type="text"
                                name="logo_icon_path"
                                id="logo_icon_path"
                                class="form-control"
                                placeholder="icon.png or https://example.com/icon.png"
                                value="<?= htmlspecialchars($settings['logo_icon_path'] ?? '') ?>"
                                onchange="previewPath('logo_icon_path', 'iconPreview', 'iconInput', 'iconFileName')">
                        </div>
                        <small class="text-muted">Enter filename (e.g., icon.png) or full URL</small>
                    </div>
                </div>

                <!-- Notice Modal Settings Section -->
                <div class="form-group mt-5">
                    <hr class="border border-3 border-info">
                    <label class="form-label" style="color: #17a2b8; font-size: 1.2rem;">
                        <i class="fas fa-bullhorn" style="color:#17a2b8;"></i>
                        Notice Modal Settings
                    </label>
                    <p class="text-muted small mb-3">Configure the announcement popup that appears when users visit the site.</p>

                    <div class="row">
                        <!-- Notice Title -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-heading"></i>Notice Title
                                </label>
                                <input type="text"
                                    name="notice_title"
                                    class="form-control"
                                    value="<?= htmlspecialchars($settings['notice_title'] ?? 'Welcome to Our Website!') ?>">
                            </div>
                        </div>

                        <!-- Notice Date with Picker -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-calendar-alt"></i>Notice Date/Time
                                </label>
                                <div class="input-group">
                                    <input type="text"
                                        name="notice_date"
                                        id="notice_date"
                                        class="form-control"
                                        value="<?= htmlspecialchars($settings['notice_date'] ?? date('d-M-Y') . ' at ' . date('H.i')) ?>"
                                        placeholder="Click to select date and time"
                                        readonly
                                        style="cursor: pointer; background-color: white;">
                                    <span class="input-group-text" id="datetimePickerBtn" style="cursor: pointer; background-color: #17a2b8; color: white;">
                                        <i class="fas fa-clock"></i>
                                    </span>
                                </div>
                                <small class="text-muted">Click the field or clock icon to select date and time</small>
                            </div>
                        </div>

                        <!-- Notice Message -->
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-envelope"></i>Notice Message
                                </label>
                                <textarea name="notice_message"
                                    class="form-control"
                                    rows="3"><?= htmlspecialchars($settings['notice_message'] ?? 'We are currently upgrading some features to serve you better. Everything is working normally. Thank you for your support!') ?></textarea>
                            </div>
                        </div>

                        <!-- Button Text -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-button"></i>Button Text
                                </label>
                                <input type="text"
                                    name="notice_button_text"
                                    class="form-control"
                                    value="<?= htmlspecialchars($settings['notice_button_text'] ?? 'Continue to Site') ?>">
                            </div>
                        </div>

                        <!-- Enable/Disable Notice -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-power-off"></i>Notice Status
                                </label>
                                <select name="notice_enabled" class="form-select">
                                    <option value="1" <?= ($settings['notice_enabled'] ?? 1) == 1 ? 'selected' : '' ?>>Enabled (Show Popup)</option>
                                    <option value="0" <?= ($settings['notice_enabled'] ?? 1) == 0 ? 'selected' : '' ?>>Disabled (Hide Popup)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <small class="text-muted d-block mt-2">
                        <i class="fas fa-info-circle"></i>
                        The notice popup will appear when users visit the site. You can enable/disable it anytime.
                    </small>
                </div>

                <div class="row mt-4">
                    <!-- Site Name -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-tag"></i>Site Name
                            </label>
                            <input type="text"
                                name="site_name"
                                class="form-control"
                                value="<?= htmlspecialchars($settings['site_name'] ?? 'Red Lotus Bungalow') ?>"
                                required>
                        </div>
                    </div>

                    <!-- Currency -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-dollar-sign"></i>Currency
                            </label>
                            <select name="currency" class="form-select">
                                <option value="USD" <?= ($settings['currency'] ?? 'USD') == 'USD' ? 'selected' : '' ?>>USD ($)</option>
                                <option value="EUR" <?= ($settings['currency'] ?? '') == 'EUR' ? 'selected' : '' ?>>EUR (€)</option>
                                <option value="GBP" <?= ($settings['currency'] ?? '') == 'GBP' ? 'selected' : '' ?>>GBP (£)</option>
                                <option value="LKR" <?= ($settings['currency'] ?? '') == 'LKR' ? 'selected' : '' ?>>LKR (Rs)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Phone -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-phone"></i>Phone
                            </label>
                            <input type="text"
                                name="phone"
                                class="form-control"
                                value="<?= htmlspecialchars($settings['phone'] ?? '+94 71 707 5724') ?>"
                                required>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-envelope"></i>Email
                            </label>
                            <input type="email"
                                name="email"
                                class="form-control"
                                value="<?= htmlspecialchars($settings['email'] ?? 'info@redlotusbungalow.com') ?>"
                                required>
                        </div>
                    </div>

                    <!-- Booking Email -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-calendar-check"></i>Booking Email
                            </label>
                            <input type="email"
                                name="booking_email"
                                class="form-control"
                                value="<?= htmlspecialchars($settings['booking_email'] ?? 'bookings@redlotusbungalow.com') ?>">
                            <small class="text-muted">Email for booking notifications</small>
                        </div>
                    </div>

                    <!-- Tax Rate -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-percent"></i>Tax Rate (%)
                            </label>
                            <input type="number"
                                name="tax_rate"
                                class="form-control"
                                step="0.01"
                                min="0"
                                max="100"
                                value="<?= htmlspecialchars($settings['tax_rate'] ?? '10.00') ?>">
                        </div>
                    </div>

                    <!-- Address (full width) -->
                    <div class="col-md-12">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-map-marker-alt"></i>Address
                            </label>
                            <textarea name="address"
                                class="form-control"
                                rows="3"><?= htmlspecialchars($settings['address'] ?? 'Kithalella, Ella, Sri Lanka') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>

        <!-- Social Media Card -->
        <div class="card shadow-lg">
            <div class="card-header">
                <i class="fas fa-share-alt"></i> Social Media Links
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fab fa-facebook" style="color: #1877f2;"></i>Facebook URL
                            </label>
                            <input type="url"
                                name="facebook_url"
                                class="form-control"
                                value="<?= htmlspecialchars($settings['facebook_url'] ?? '') ?>"
                                placeholder="https://facebook.com/...">
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fab fa-instagram" style="color: #e4405f;"></i>Instagram URL
                            </label>
                            <input type="url"
                                name="instagram_url"
                                class="form-control"
                                value="<?= htmlspecialchars($settings['instagram_url'] ?? '') ?>"
                                placeholder="https://instagram.com/...">
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fab fa-twitter" style="color: #1da1f2;"></i>Twitter URL
                            </label>
                            <input type="url"
                                name="twitter_url"
                                class="form-control"
                                value="<?= htmlspecialchars($settings['twitter_url'] ?? '') ?>"
                                placeholder="https://twitter.com/...">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Check-in/out Times Card -->
        <div class="card shadow-lg">
            <div class="card-header">
                <i class="fas fa-clock"></i> Check-in / Check-out Times
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-sign-in-alt"></i>Check-in Time
                            </label>
                            <input type="time"
                                name="checkin_time"
                                class="form-control"
                                value="<?= htmlspecialchars($settings['checkin_time'] ?? '14:00') ?>">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-sign-out-alt"></i>Check-out Time
                            </label>
                            <input type="time"
                                name="checkout_time"
                                class="form-control"
                                value="<?= htmlspecialchars($settings['checkout_time'] ?? '11:00') ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <button type="button" class="btn btn-cancel" onclick="resetForm()">
                <i class="fas fa-times"></i> Cancel
            </button>
            <button type="submit" name="update" class="btn btn-save">
                <i class="fas fa-save"></i> Save Changes
            </button>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Generic preview image function
        function previewImage(event, previewId, pathInputId) {
            const input = event.target;
            const preview = document.getElementById(previewId);
            const fileNameLabel = document.getElementById(input.id.replace('Input', 'FileName'));
            const pathInput = document.getElementById(pathInputId);

            if (input.files && input.files[0]) {
                const reader = new FileReader();

                reader.onload = function(e) {
                    preview.src = e.target.result;
                }

                reader.readAsDataURL(input.files[0]);
                fileNameLabel.innerHTML = '<i class="fas fa-check-circle text-success"></i> ' + input.files[0].name;
                pathInput.value = '';
            }
        }

        // Generic preview path function
        function previewPath(pathInputId, previewId, fileInputId, fileNameLabelId) {
            const path = document.getElementById(pathInputId).value;
            const preview = document.getElementById(previewId);
            const fileNameLabel = document.getElementById(fileNameLabelId);
            const fileInput = document.getElementById(fileInputId);

            if (path) {
                if (path.startsWith('http://') || path.startsWith('https://')) {
                    preview.src = path;
                } else {
                    preview.src = '/git_abc_hotel/assets/images/' + path;
                }

                preview.onerror = function() {
                    this.src = 'https://via.placeholder.com/120x120?text=Invalid+Path';
                };

                fileInput.value = '';
                fileNameLabel.innerHTML = '<i class="far fa-file-image"></i> Using: ' + path;
            }
        }

        // Create upload folder function
        function createUploadFolder() {
            fetch('create_upload_folder.php')
                .then(response => response.text())
                .then(data => {
                    alert(data);
                    location.reload();
                })
                .catch(error => {
                    alert('Error creating folder: ' + error);
                });
        }

        // Reset form to original values
        function resetForm() {
            if (confirm("Are you sure you want to cancel? Unsaved changes will be lost.")) {
                window.location.reload();
            }
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Form submission
        document.getElementById('settingsForm').addEventListener('submit', function(e) {
            const btn = document.querySelector('button[name="update"]');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
            btn.disabled = true;
            return true;
        });

        // Initialize previews on page load
        window.onload = function() {
            const logoPath = document.getElementById('logo_path');
            if (logoPath.value) {
                previewPath('logo_path', 'logoPreview', 'logoInput', 'logoFileName');
            }

            const iconPath = document.getElementById('logo_icon_path');
            if (iconPath.value) {
                previewPath('logo_icon_path', 'iconPreview', 'iconInput', 'iconFileName');
            }
        };

        // DateTime Picker Functionality
        document.addEventListener('DOMContentLoaded', function() {
            const dateInput = document.getElementById('notice_date');
            const pickerBtn = document.getElementById('datetimePickerBtn');
            let pickerPopup = null;

            function createDateTimePicker() {
                const popup = document.createElement('div');
                popup.className = 'datetime-popup';

                const now = new Date();
                let currentMonth = now.getMonth();
                let currentYear = now.getFullYear();
                let selectedDate = dateInput.value ? parseCustomDate(dateInput.value) : now;

                function parseCustomDate(dateStr) {
                    try {
                        const parts = dateStr.split(' at ');
                        const datePart = parts[0];
                        const timePart = parts[1] || '00.00';

                        const [day, month, year] = datePart.split('-');
                        const [hour, minute] = timePart.split('.');

                        const monthMap = {
                            'Jan': 0, 'Feb': 1, 'Mar': 2, 'Apr': 3, 'May': 4, 'Jun': 5,
                            'Jul': 6, 'Aug': 7, 'Sep': 8, 'Oct': 9, 'Nov': 10, 'Dec': 11
                        };

                        return new Date(year, monthMap[month], day, hour, minute);
                    } catch (e) {
                        return new Date();
                    }
                }

                function formatDate(date) {
                    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
                        'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
                    ];
                    const day = date.getDate().toString().padStart(2, '0');
                    const month = months[date.getMonth()];
                    const year = date.getFullYear();
                    const hour = date.getHours().toString().padStart(2, '0');
                    const minute = date.getMinutes().toString().padStart(2, '0');

                    return `${day}-${month}-${year} at ${hour}.${minute}`;
                }

                function renderCalendar() {
                    const firstDay = new Date(currentYear, currentMonth, 1);
                    const lastDay = new Date(currentYear, currentMonth + 1, 0);
                    const startingDay = firstDay.getDay();
                    const monthLength = lastDay.getDate();

                    const prevMonthLastDay = new Date(currentYear, currentMonth, 0).getDate();

                    let html = `
                <div class="datetime-header">
                    <i class="fas fa-calendar-alt me-2"></i>Select Date & Time
                </div>
                <div class="datetime-datepicker">
                    <div class="datetime-month">
                        <select class="month-select" style="width: 60%;">
                            ${['January', 'February', 'March', 'April', 'May', 'June',
                                'July', 'August', 'September', 'October', 'November', 'December'
                            ]
                            .map((m, i) => `<option value="${i}" ${i === currentMonth ? 'selected' : ''}>${m}</option>`)
                            .join('')}
                        </select>
                        <select class="year-select" style="width: 35%;">
                            ${Array.from({ length: 10 }, (_, i) => currentYear - 5 + i)
                            .map(y => `<option value="${y}" ${y === currentYear ? 'selected' : ''}>${y}</option>`)
                            .join('')}
                        </select>
                /div> <
                    <div class="datetime-weekdays">
                        <span>Su</span><span>Mo</span><span>Tu</span><span>We</span>
                        <span>Th</span><span>Fr</span><span>Sa</span>
                    </div>
                    <div class="datetime-days">
            `;

                    for (let i = 0; i < startingDay; i++) {
                        const day = prevMonthLastDay - startingDay + i + 1;
                        html += `<div class="datetime-day other-month" data-date="${currentYear}-${currentMonth}-${day}">${day}</div>`;
                    }

                    for (let d = 1; d <= monthLength; d++) {
                        const isSelected = selectedDate &&
                            d === selectedDate.getDate() &&
                            currentMonth === selectedDate.getMonth() &&
                            currentYear === selectedDate.getFullYear();
                        html += `<div class="datetime-day ${isSelected ? 'selected' : ''}" data-date="${currentYear}-${currentMonth}-${d}">${d}</div>`;
                    }

                    const totalCells = 42;
                    const remainingCells = totalCells - (startingDay + monthLength);
                    for (let i = 1; i <= remainingCells; i++) {
                        html += `<div class="datetime-day other-month" data-date="${currentYear}-${currentMonth + 1}-${i}">${i}</div>`;
                    }

            html += `
                    </div>
                </div>
                <div class="datetime-timepicker">
                    <label><i class="fas fa-clock me-2"></i>Select Time</label>
                    <div class="datetime-time-selectors">
                        <select class="hour-select">
                            ${Array.from({ length: 24 }, (_, i) => {
                                const hour = i.toString().padStart(2, '0');
                                const selected = selectedDate && i === selectedDate.getHours() ? 'selected' : '';
                                return `<option value="${i}" ${selected}>${hour}</option>`;
                            }).join('')}
                        </select>
                        <span>:</span>
                        <select class="minute-select">
                            ${Array.from({ length: 60 }, (_, i) => {
                                const minute = i.toString().padStart(2, '0');
                                const selected = selectedDate && i === selectedDate.getMinutes() ? 'selected' : '';
                                return `<option value="${i}" ${selected}>${minute}</option>`;
                            }).join('')}
                        </select>
                    </div>
                </div>
                <div class="datetime-actions">
                    <button class="btn-now" type="button"><i class="fas fa-clock me-1"></i>Now</button>
                    <button class="btn-clear" type="button"><i class="fas fa-times me-1"></i>Clear</button>
                </div>
            `;

                    popup.innerHTML = html;

                    popup.querySelector('.month-select').addEventListener('change', function(e) {
                        currentMonth = parseInt(e.target.value);
                        renderCalendar();
                    });

                    popup.querySelector('.year-select').addEventListener('change', function(e) {
                        currentYear = parseInt(e.target.value);
                        renderCalendar();
                    });

                    popup.querySelectorAll('.datetime-day').forEach(day => {
                        day.addEventListener('click', function() {
                            const [year, month, dayNum] = this.dataset.date.split('-').map(Number);
                            const newDate = new Date(year, month, dayNum);
                            const hour = parseInt(popup.querySelector('.hour-select').value);
                            const minute = parseInt(popup.querySelector('.minute-select').value);
                            newDate.setHours(hour, minute);

                            selectedDate = newDate;
                            dateInput.value = formatDate(newDate);

                            popup.querySelectorAll('.datetime-day').forEach(d => d.classList.remove('selected'));
                            this.classList.add('selected');
                        });
                    });

                    popup.querySelector('.hour-select').addEventListener('change', function() {
                        if (selectedDate) {
                            selectedDate.setHours(parseInt(this.value));
                            dateInput.value = formatDate(selectedDate);
                        }
                    });

                    popup.querySelector('.minute-select').addEventListener('change', function() {
                        if (selectedDate) {
                            selectedDate.setMinutes(parseInt(this.value));
                            dateInput.value = formatDate(selectedDate);
                        }
                    });

                    popup.querySelector('.btn-now').addEventListener('click', function() {
                        const now = new Date();
                        selectedDate = now;
                        currentMonth = now.getMonth();
                        currentYear = now.getFullYear();
                        dateInput.value = formatDate(now);
                        renderCalendar();
                    });

                    popup.querySelector('.btn-clear').addEventListener('click', function() {
                        dateInput.value = '';
                        if (pickerPopup) {
                            pickerPopup.remove();
                            pickerPopup = null;
                        }
                    });
                }

                renderCalendar();
                return popup;
            }

            function togglePicker() {
                if (pickerPopup) {
                    pickerPopup.remove();
                    pickerPopup = null;
                } else {
                    pickerPopup = createDateTimePicker();
                    document.body.appendChild(pickerPopup);

                    const rect = dateInput.getBoundingClientRect();
                    pickerPopup.style.top = rect.bottom + window.scrollY + 5 + 'px';
                    pickerPopup.style.left = rect.left + window.scrollX + 'px';

                    function closeOnClickOutside(e) {
                        if (!pickerPopup.contains(e.target) &&
                            e.target !== dateInput &&
                            e.target !== pickerBtn &&
                            !pickerBtn.contains(e.target)) {
                            pickerPopup.remove();
                            pickerPopup = null;
                            document.removeEventListener('click', closeOnClickOutside);
                        }
                    }

                    setTimeout(() => {
                        document.addEventListener('click', closeOnClickOutside);
                    }, 0);
                }
            }

            if (dateInput && pickerBtn) {
                dateInput.addEventListener('click', togglePicker);
                pickerBtn.addEventListener('click', togglePicker);
            }
        });
    </script>
</body>

</html>
<?php ob_end_flush(); ?>