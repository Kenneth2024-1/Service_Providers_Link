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
            $errors[] = 'Invalid admin registration code. Please use: ADMIN2026!';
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
            $success = "Your registration is successful you can login";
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
</xai:function_call

<xai:function_call name="edit_file">
                    <!-- Header exactly as in the picture: no image, just text -->
                    <div class="text-center mb-4">
                        <h3 class="fw-bold">Join Service Providers Link</h3>
                        <p class="text-muted">Connect with clients • Find reliable jobs • Grow your skills</p>
                    </div>

                    <h2 class="card-title text-center mb-4 fs-3">Create Your Free Account</h2>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?= $error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?= $success ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="registerForm">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                        <!-- Full Name -->
                        <div class="mb-3">
                            <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name"
                                   value="<?= htmlspecialchars($form_data['full_name']) ?>" required autofocus>
                        </div>

                        <!-- Email -->
                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= htmlspecialchars($form_data['email']) ?>" required>
                        </div>

                        <!-- Phone -->
        <div class="mb-3">
                            <label for="phone" class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="phone" name="phone" pattern="[0-9+\\-\\s()]*" inputmode="numeric" maxlength="15"
                                   value="<?= htmlspecialchars($form_data['phone']) ?>"
                                   placeholder="0712345678" title="Numbers only (+ - space allowed)" required>
                            <div class="form-text small">Kenyan numbers: 07xxxxxxxx or +2547xxxxxxxx</div>
                        </div>

                        <!-- Password & Confirm -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword" aria-label="Show password"><i class="fas fa-eye"></i></button>
                                </div>
                                <div class="form-text small">Min 8 chars • 1 uppercase • 1 lowercase • 1 number</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword" aria-label="Show password"><i class="fas fa-eye"></i></button>
                                </div>
                                <div class="invalid-feedback" id="passwordMatchFeedback">Passwords do not match.</div>
                            </div>
                        </div>

                        <!-- Role Selection -->
                        <div class="mb-3">
                            <label for="role" class="form-label fw-semibold">I want to <span class="text-danger">*</span></label>
                            <select name="role" id="role" class="form-select" required>
                                <option value="client"  <?= $form_data['role'] === 'client'  ? 'selected' : '' ?>>Find & Hire Service Providers</option>
                                <option value="provider" <?= $form_data['role'] === 'provider' ? 'selected' : '' ?>>Offer My Services & Get Jobs</option>
                                <option value="admin" <?= $form_data['role'] === 'admin' ? 'selected' : '' ?>>Register as Admin</option>
                            </select>
                        </div>

                        <!-- Admin-specific fields (always present but hidden by default) -->
                        <div id="admin-fields" style="display: <?= $form_data['role'] === 'admin' ? 'block' : 'none' ?>;">
                            <hr class="my-4">
                            <h5 class="mb-3 text-center">Admin Registration</h5>
                            <div class="mb-3">
                                <label for="admin_code" class="form-label fw-semibold">Admin Registration Code <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="admin_code" name="admin_code"
                                           value="<?= htmlspecialchars($form_data['admin_code']) ?>"
                                           placeholder="Enter admin access code">
                                    <button class="btn btn-outline-secondary" type="button" id="toggleAdminCode" aria-label="Show admin code"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                        </div>

                        <!-- Provider-specific fields -->
                        <div id="provider-fields" style="display: <?= $form_data['role'] === 'provider' ? 'block' : 'none' ?>;">
                            <hr class="my-4">
                            <h5 class="mb-3 text-center">Provider Details</h5>
                            <div class="mb-3">
                                <label for="profession" class="form-label fw-semibold">Main Profession <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="profession" name="profession"
                                       value="<?= htmlspecialchars($form_data['profession']) ?>"
                                       placeholder="e.g. Plumber, Electrician, Cleaner, Carpenter">
                            </div>
                            <div class="mb-3">
                                <label for="bio" class="form-label fw-semibold">Short Bio <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="bio" name="bio" rows="3"
                                          placeholder="Describe your skills, experience and services..."><?= htmlspecialchars($form_data['bio']) ?></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="experience" class="form-label fw-semibold">Experience (years) <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="experience" name="experience"
                                           value="<?= htmlspecialchars($form_data['experience']) ?>" min="0" max="50" step="1">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="hourly_rate" class="form-label fw-semibold">Hourly Rate (KES) <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="hourly_rate" name="hourly_rate"
                                           value="<?= htmlspecialchars($form_data['hourly_rate']) ?>" min="100" step="50">
                                </div>
                            </div>
                        </div>

                        <!-- Terms -->
                        <div class="mb-4 form-check">
                            <input type="checkbox" class="form-check-input" id="terms" name="terms" <?= isset($_POST['terms']) ? 'checked' : '' ?> required>
                            <label class="form-check-label" for="terms">
                                I agree to the
                                <a href="terms.php" target="_blank" rel="noopener">Terms & Conditions</a>
                                and
                                <a href="terms.php#privacy" target="_blank" rel="noopener">Privacy Policy</a>
                                <span class="text-danger">*</span>
                            </label>
                        </div>

                        <!-- Submit -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg" id="registerBtn">
                                <span id="btn-text">Create Account</span>
                                <span id="btn-spinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                            </button>
                        </div>
                    </form>

                    <p class="text-center mt-4">
                        Already have an account?
                        <a href="login.php" class="fw-bold">Login here</a>
                    </p>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Role toggle: show/hide provider and admin fields
    const roleSelect = document.getElementById('role');
    const providerFields = document.getElementById('provider-fields');
    const adminFields = document.getElementById('admin-fields');

    function toggleSpecialFields() {
        providerFields.style.display = roleSelect.value === 'provider' ? 'block' : 'none';
        adminFields.style.display = roleSelect.value === 'admin' ? 'block' : 'none';
    }
    roleSelect.addEventListener('change', toggleSpecialFields);
    toggleSpecialFields();

    // Password visibility toggles
    const togglePairs = [
        {inputId: 'password', buttonId: 'togglePassword'},
        {inputId: 'confirm_password', buttonId: 'toggleConfirmPassword'},
        {inputId: 'admin_code', buttonId: 'toggleAdminCode'}
    ];

    togglePairs.forEach(({inputId, buttonId}) => {
        const input = document.getElementById(inputId);
        const button = document.getElementById(buttonId);
        if (!input || !button) return;

        button.addEventListener('click', function () {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            this.innerHTML = show ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
            this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    // Password match validation
    const password = document.getElementById('password');
    const confirm = document.getElementById('confirm_password');
    const matchFeedback = document.getElementById('passwordMatchFeedback');
    function validateMatch() {
        if (password.value !== confirm.value) {
            confirm.setCustomValidity('Passwords do not match');
            matchFeedback.style.display = 'block';
        } else {
            confirm.setCustomValidity('');
            matchFeedback.style.display = 'none';
        }
    }
    password.addEventListener('input', validateMatch);
    confirm.addEventListener('input', validateMatch);

    // Disable submit button on form submit to prevent double submission
    const form = document.getElementById('registerForm');
    const btn = document.getElementById('registerBtn');
    const btnText = document.getElementById('btn-text');
    const spinner = document.getElementById('btn-spinner');

    form.addEventListener('submit', function() {
        btn.disabled = true;
        btnText.classList.add('d-none');
        spinner.classList.remove('d-none');
    });
</script>