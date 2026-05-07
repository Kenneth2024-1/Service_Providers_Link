<?php
if (!defined('BASE_URL')) {
    define('BASE_URL', '/SERVICE%20PROVIDERS%20LINK%20WEB%20SYSTEM/');
}

// auth/register.php

require_once 'Includes/header.php';
require_once 'config.php';

// Temporary: define constant directly if not loaded
if (!defined('ADMIN_REGISTRATION_CODE')) {
    define('ADMIN_REGISTRATION_CODE', 'ADMIN2026!');
}

$error = '';
$success = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$form_data = [
    'full_name'   => '',
    'email'       => '',
    'phone'       => '',
    'role'        => 'client',
    'profession'  => '',
    'bio'         => '',
    'experience'  => '',
    'hourly_rate' => '',
    'admin_code'  => ''
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify CSRF token
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token.');
    }

    // Sanitize inputs
    $form_data['full_name']  = trim($_POST['full_name'] ?? '');
    $form_data['email']      = trim($_POST['email'] ?? '');
    $form_data['phone']      = trim($_POST['phone'] ?? '');
    $form_data['role']       = $_POST['role'] ?? 'client';
    $form_data['profession'] = trim($_POST['profession'] ?? '');
    $form_data['bio']        = trim($_POST['bio'] ?? '');
    $form_data['experience'] = (int) ($_POST['experience'] ?? 0);
    $form_data['hourly_rate']= (float) ($_POST['hourly_rate'] ?? 0);
    $form_data['admin_code'] = trim($_POST['admin_code'] ?? '');

    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $terms            = isset($_POST['terms']);

    // Validation
    $errors = [];

    // Full name
    if (empty($form_data['full_name'])) {
        $errors[] = 'Full name is required.';
    }

    // Email
    if (empty($form_data['email'])) {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([trim($form_data['email'])]);
        $user = $stmt->fetch();
        if ($user) {
            $errors[] = 'Email "' . htmlspecialchars(trim($form_data['email'])) . '" is already registered.';
        }
    }

    // Phone
    if (empty($form_data['phone'])) {
        $errors[] = 'Phone number is required.';
    } elseif (!preg_match('/^(\+254|0)[1-9]\d{8}$/', $form_data['phone'])) {
        $errors[] = 'Invalid Kenyan phone number (e.g., 0712345678 or +254712345678).';
    }

    // Password
    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'Password must contain at least one special character (!@#$%^&*).';
    }

    // Confirm password
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    // Terms
    if (!$terms) {
        $errors[] = 'You must agree to the Terms & Conditions.';
    }

    // Provider-specific fields
    if ($form_data['role'] === 'provider') {
        if (empty($form_data['profession'])) {
            $errors[] = 'Profession is required for providers.';
        }
        if (empty($form_data['bio'])) {
            $errors[] = 'Bio is required for providers.';
        }
        if ($form_data['experience'] < 0 || $form_data['experience'] > 50) {
            $errors[] = 'Experience must be between 0 and 50 years.';
        }
        if ($form_data['hourly_rate'] <= 0) {
            $errors[] = 'Hourly rate must be greater than 0.';
        }
    }

    // Admin-specific validation
    if ($form_data['role'] === 'admin') {
        $entered_code = trim($form_data['admin_code']);
        $expected_code = 'ADMIN2026!';

        if (empty($entered_code)) {
            $errors[] = 'Admin registration code is required.';
        } elseif (strcasecmp($entered_code, $expected_code) !== 0) {
            $errors[] = 'Invalid admin registration code.';
        }
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            $pdo->beginTransaction();

            // Insert user
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, email, password, phone, role, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $form_data['full_name'],
                $form_data['email'],
                $hashed_password,
                $form_data['phone'],
                $form_data['role']
            ]);
            $user_id = $pdo->lastInsertId();

            // If provider, insert into providers table
            if ($form_data['role'] === 'provider') {
                $stmt2 = $pdo->prepare("
                    INSERT INTO providers (user_id, profession, bio, experience_years, hourly_rate, created_at) 
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $stmt2->execute([
                    $user_id,
                    $form_data['profession'],
                    $form_data['bio'],
                    $form_data['experience'],
                    $form_data['hourly_rate']
                ]);
            }

            $pdo->commit();
            echo json_encode(["success" => true, "message" => "Registration submitted successfully"]);
            $success = "Registration submitted successfully. Login to continue.";
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Registration failed. Please try again later.';
            // Optionally log $e->getMessage()
        }
    }

    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
}
?>

<!-- Add a full-page background image behind the registration panel -->
<style>
    body {
        background: url('Images/Image01.jpg') no-repeat center center fixed;
        background-size: cover;
        margin: 0;
        padding: 0;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    /* Reduced opacity overlay for better readability */
    body::before {
        content: "";
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.3);
        z-index: -1;
    }
    .card {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    .card {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
</style>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-6">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-5">

