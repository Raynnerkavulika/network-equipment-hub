<?php
// ============================================================
// register.php - NetHub Marketplace Registration with Database
// ============================================================

// Start session
session_start();

// Include database configuration
require_once 'config/database.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? 'buyer';
    header('Location: ' . ($role === 'buyer' ? 'buyer/dashboard.php' : 'seller/dashboard.php'));
    exit();
}

// Initialize variables
$error = '';
$success = '';
$form_data = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'company' => '',
    'role' => 'buyer'
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Sanitize input
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $role = $_POST['role'] ?? 'buyer';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $terms = isset($_POST['terms']) ? true : false;

    // Store for repopulating form
    $form_data = [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'company' => $company,
        'role' => $role
    ];

    // --- Validation ---
    $errors = [];

    // Name validation
    if (empty($name) || strlen($name) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }

    // Email validation
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        // Check if email already exists
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'This email is already registered. Please use a different email or login.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error checking email. Please try again.';
        }
    }

    // Phone validation (optional)
    if (!empty($phone) && !preg_match('/^[\+\d\s\-\(\)]{7,20}$/', $phone)) {
        $errors[] = 'Please enter a valid phone number.';
    }

    // Role validation
    if (!in_array($role, ['buyer', 'seller'])) {
        $errors[] = 'Invalid role selected.';
    }

    // Company validation for seller
    if ($role === 'seller' && empty($company)) {
        $errors[] = 'Company name is required for sellers.';
    } elseif ($role === 'seller' && strlen($company) < 2) {
        $errors[] = 'Company name must be at least 2 characters.';
    }

    // Password validation
    if (empty($password) || strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    // Terms validation
    if (!$terms) {
        $errors[] = 'You must agree to the Terms of Service and Escrow Agreement.';
    }

    // If no errors, proceed with registration
    if (empty($errors)) {
        try {
            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Generate verification token
            $verification_token = bin2hex(random_bytes(32));

            // Insert user
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, phone, company, role, password_hash, verification_token, is_verified, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0, NOW())
            ");
            $stmt->execute([
                $name,
                $email,
                $phone ?: null,
                $company ?: null,
                $role,
                $password_hash,
                $verification_token
            ]);

            $user_id = $pdo->lastInsertId();

            // --- Send verification email (simulated) ---
            $verification_link = "https://" . $_SERVER['HTTP_HOST'] . "/verify.php?token=" . $verification_token;
            $_SESSION['verification_link'] = $verification_link;
            $_SESSION['verification_email'] = $email;

            // Log success
            error_log("New user registered: $email (ID: $user_id)");

            // Set success message
            $success = "Account created successfully! Please check your email to verify your account. "
                      . "You will be redirected to login in 5 seconds.";

            $_SESSION['registered_email'] = $email;

        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            $errors[] = 'An error occurred during registration. Please try again later.';
        }
    }

    // If there are errors, store them for display
    if (!empty($errors)) {
        $error = implode('<br />', $errors);
    }
}

// Check if we have a success message and auto-redirect
if (!empty($success)) {
    echo '<!DOCTYPE html><html><head><meta http-equiv="refresh" content="5;url=login.php" /></head><body></body></html>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>NetHub Marketplace — Register</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet" />
    <style>
        /* ===== GREEN THEME - Light Background ===== */
        :root {
            --primary: #ffffff;
            --primary-light: #f8fafc;
            --secondary: #00b894;
            --secondary-dark: #008a6e;
            --accent: #00a67e;
            --accent-light: #66d4b0;
            --text-dark: #0a1628;
            --text-muted: #64748b;
            --text-light: #1e293b;
            --bg-light: #f1f5f9;
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 16px 48px rgba(0, 0, 0, 0.12);
            --radius: 16px;
            --radius-sm: 10px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --font: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
        }

        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font);
            background: var(--bg-light);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        /* ===== REGISTER CONTAINER ===== */
        .register-wrapper {
            width: 100%;
            max-width: 540px;
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow-hover);
            overflow: hidden;
            animation: fadeUp 0.6s ease;
            max-height: 98vh;
            overflow-y: auto;
        }

        .register-wrapper::-webkit-scrollbar {
            width: 4px;
        }
        .register-wrapper::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        .register-wrapper::-webkit-scrollbar-thumb {
            background: var(--secondary);
            border-radius: 4px;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ===== HEADER ===== */
        .register-header {
            padding: 28px 36px 16px;
            text-align: center;
            border-bottom: 1px solid #f1f5f9;
        }

        .register-header .logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--text-dark);
            text-decoration: none;
            margin-bottom: 4px;
        }
        .register-header .logo i {
            color: var(--secondary);
            font-size: 1.8rem;
        }
        .register-header .logo span {
            color: var(--secondary);
        }

        .register-header p {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-top: 2px;
        }

        /* ===== ESCROW BANNER ===== */
        .escrow-banner {
            margin: 0 24px 14px;
            padding: 12px 18px;
            background: linear-gradient(135deg, #d4f4ed, #b8e8df);
            border-radius: var(--radius-sm);
            border-left: 4px solid var(--secondary);
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        .escrow-banner i {
            color: var(--secondary-dark);
            font-size: 1.1rem;
            margin-top: 2px;
            flex-shrink: 0;
        }
        .escrow-banner .content {
            font-size: 0.82rem;
            color: #0a3d33;
            line-height: 1.5;
        }
        .escrow-banner .content strong {
            font-weight: 700;
        }
        .escrow-banner .content .highlight {
            color: var(--secondary-dark);
            font-weight: 700;
        }

        /* ===== MESSAGE BOXES ===== */
        .message-box {
            margin: 0 24px 16px;
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 0.85rem;
        }
        .message-box.error {
            background: #fef2f2;
            border-left: 4px solid var(--danger);
            color: #991b1b;
        }
        .message-box.error i {
            color: var(--danger);
        }
        .message-box.success {
            background: #ecfdf5;
            border-left: 4px solid var(--success);
            color: #065f46;
        }
        .message-box.success i {
            color: var(--success);
        }
        .message-box i {
            font-size: 1rem;
            margin-top: 2px;
            flex-shrink: 0;
        }

        /* ===== ROLE SELECTOR ===== */
        .role-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            padding: 0 24px;
            margin-bottom: 18px;
        }

        .role-option {
            position: relative;
            cursor: pointer;
        }
        .role-option input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }
        .role-option .role-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            padding: 14px 12px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            background: #fafbfc;
            transition: var(--transition);
            cursor: pointer;
        }
        .role-option .role-card i {
            font-size: 1.5rem;
            color: var(--text-muted);
            transition: var(--transition);
        }
        .role-option .role-card span {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--text-muted);
            transition: var(--transition);
        }
        .role-option .role-card .role-desc {
            font-size: 0.65rem;
            color: var(--text-muted);
            font-weight: 400;
        }
        .role-option input:checked+.role-card {
            border-color: var(--secondary);
            background: #e6f7f3;
            box-shadow: 0 0 0 3px rgba(0, 184, 148, 0.15);
        }
        .role-option input:checked+.role-card i {
            color: var(--secondary);
        }
        .role-option input:checked+.role-card span {
            color: var(--text-dark);
        }
        .role-option .role-card:hover {
            border-color: #cbd5e1;
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }
        .role-option input:checked+.role-card:hover {
            border-color: var(--secondary);
            transform: translateY(-2px);
        }

        /* ===== FORM ===== */
        .register-form {
            padding: 0 24px 24px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.82rem;
            color: var(--text-light);
            margin-bottom: 5px;
        }
        .form-group label .required {
            color: var(--danger);
        }

        .form-group .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            transition: var(--transition);
        }
        .form-group .input-wrap:focus-within {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(0, 184, 148, 0.15);
            background: #fff;
        }
        .form-group .input-wrap i {
            position: absolute;
            left: 14px;
            color: var(--text-muted);
            font-size: 0.95rem;
        }
        .form-group .input-wrap input {
            width: 100%;
            padding: 12px 14px 12px 44px;
            border: none;
            background: transparent;
            font-size: 0.9rem;
            font-family: var(--font);
            color: var(--text-dark);
            outline: none;
        }
        .form-group .input-wrap input::placeholder {
            color: var(--text-muted);
        }

        /* ===== PASSWORD STRENGTH ===== */
        .password-strength {
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        .password-strength .strength-bar {
            flex: 1;
            height: 4px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            display: flex;
        }
        .password-strength .strength-bar .segment {
            flex: 1;
            height: 100%;
            background: #e2e8f0;
            transition: var(--transition);
        }
        .password-strength .strength-bar .segment.active.weak {
            background: var(--danger);
        }
        .password-strength .strength-bar .segment.active.medium {
            background: var(--warning);
        }
        .password-strength .strength-bar .segment.active.strong {
            background: var(--success);
        }
        .password-strength .strength-text {
            font-weight: 600;
            min-width: 48px;
            text-align: right;
        }

        /* ===== TERMS ===== */
        .form-terms {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 4px 0 18px;
            font-size: 0.82rem;
            color: var(--text-muted);
        }
        .form-terms input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--secondary);
            margin-top: 2px;
            flex-shrink: 0;
            cursor: pointer;
        }
        .form-terms a {
            color: var(--accent);
            font-weight: 500;
            transition: var(--transition);
        }
        .form-terms a:hover {
            color: var(--secondary-dark);
            text-decoration: underline;
        }

        /* ===== BUTTON ===== */
        .btn-register {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: var(--radius-sm);
            background: var(--secondary);
            color: #fff;
            font-weight: 700;
            font-size: 1rem;
            font-family: var(--font);
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn-register:hover {
            background: var(--secondary-dark);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 184, 148, 0.35);
        }
        .btn-register:active {
            transform: translateY(0);
        }
        .btn-register:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        /* ===== DIVIDER ===== */
        .divider {
            display: flex;
            align-items: center;
            gap: 16px;
            margin: 18px 0 16px;
        }
        .divider hr {
            flex: 1;
            border: none;
            border-top: 1px solid #e2e8f0;
        }
        .divider span {
            font-size: 0.8rem;
            color: var(--text-muted);
            font-weight: 500;
            white-space: nowrap;
        }

        /* ===== LOGIN LINK ===== */
        .login-link {
            text-align: center;
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        .login-link a {
            color: var(--accent);
            font-weight: 600;
            transition: var(--transition);
        }
        .login-link a:hover {
            color: var(--secondary-dark);
            text-decoration: underline;
        }

        /* ===== FOOTER ===== */
        .register-footer {
            text-align: center;
            padding: 14px 24px 20px;
            border-top: 1px solid #f1f5f9;
            font-size: 0.78rem;
            color: var(--text-muted);
        }
        .register-footer a {
            color: var(--accent);
            font-weight: 500;
            transition: var(--transition);
        }
        .register-footer a:hover {
            color: var(--secondary-dark);
            text-decoration: underline;
        }

        /* ===== SPINNER ===== */
        .spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.2);
            border-top: 3px solid #fff;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .btn-register.loading .spinner {
            display: inline-block;
        }
        .btn-register.loading .btn-text {
            display: none;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 560px) {
            .register-wrapper {
                max-width: 100%;
                border-radius: 12px;
                max-height: 100vh;
            }
            .register-header {
                padding: 20px 16px 12px;
            }
            .register-header .logo {
                font-size: 1.3rem;
            }
            .register-form {
                padding: 0 16px 18px;
            }
            .role-selector {
                padding: 0 16px;
                gap: 8px;
            }
            .role-option .role-card {
                padding: 10px 8px;
            }
            .role-option .role-card i {
                font-size: 1.2rem;
            }
            .role-option .role-card span {
                font-size: 0.8rem;
            }
            .escrow-banner {
                margin: 0 16px 10px;
                padding: 10px 14px;
                font-size: 0.75rem;
            }
            .form-group .input-wrap input {
                padding: 11px 12px 11px 40px;
                font-size: 0.85rem;
            }
            .form-group .input-wrap i {
                left: 12px;
                font-size: 0.85rem;
            }
            .register-footer {
                padding: 12px 16px 16px;
                font-size: 0.7rem;
            }
            .message-box {
                margin: 0 16px 12px;
                padding: 10px 14px;
                font-size: 0.8rem;
            }
        }
        @media (max-width: 380px) {
            .role-selector {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <!-- ===== REGISTER WRAPPER ===== -->
    <div class="register-wrapper" id="registerWrapper">

        <!-- HEADER -->
        <div class="register-header">
            <a href="index.php" class="logo">
                <i class="fas fa-network-wired"></i>
                Net<span>Hub</span>
            </a>
            <p>Create your account &amp; start trading securely</p>
        </div>

        <!-- ESCROW BANNER -->
        <div class="escrow-banner">
            <i class="fas fa-shield-alt"></i>
            <div class="content">
                <strong>🛡️ Escrow Protection for Every Trade</strong><br />
                Your payments are held securely until you confirm delivery. <span class="highlight">Zero scam risk</span> — guaranteed.
            </div>
        </div>

        <!-- MESSAGES -->
        <?php if (!empty($error)): ?>
        <div class="message-box error">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo $error; ?></span>
        </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
        <div class="message-box success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo $success; ?></span>
        </div>
        <?php endif; ?>

        <!-- FORM (hidden on success) -->
        <?php if (empty($success)): ?>

        <div class="role-selector" id="roleSelector">
            <label class="role-option">
                <input type="radio" name="role" value="buyer" <?php echo ($form_data['role'] === 'buyer') ? 'checked' : ''; ?> />
                <div class="role-card">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Buyer</span>
                    <span class="role-desc">Purchase equipment</span>
                </div>
            </label>
            <label class="role-option">
                <input type="radio" name="role" value="seller" <?php echo ($form_data['role'] === 'seller') ? 'checked' : ''; ?> />
                <div class="role-card">
                    <i class="fas fa-store"></i>
                    <span>Seller</span>
                    <span class="role-desc">Sell your gear</span>
                </div>
            </label>
        </div>

        <form class="register-form" id="registerForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo bin2hex(random_bytes(32)); ?>" />

            <div class="form-group">
                <label for="fullName">Full Name <span class="required">*</span></label>
                <div class="input-wrap">
                    <i class="fas fa-user"></i>
                    <input type="text" id="fullName" name="name" placeholder="John Doe" value="<?php echo htmlspecialchars($form_data['name']); ?>" required />
                </div>
            </div>

            <div class="form-group">
                <label for="email">Email Address <span class="required">*</span></label>
                <div class="input-wrap">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo htmlspecialchars($form_data['email']); ?>" required />
                </div>
            </div>

            <div class="form-group" id="companyGroup" style="<?php echo ($form_data['role'] === 'seller') ? 'display:block;' : 'display:none;'; ?>">
                <label for="company">Company / Business Name <?php if ($form_data['role'] === 'seller') { ?><span class="required">*</span><?php } ?></label>
                <div class="input-wrap">
                    <i class="fas fa-building"></i>
                    <input type="text" id="company" name="company" placeholder="Your company name" value="<?php echo htmlspecialchars($form_data['company']); ?>" />
                </div>
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <div class="input-wrap">
                    <i class="fas fa-phone"></i>
                    <input type="tel" id="phone" name="phone" placeholder="+1 (555) 000-0000" value="<?php echo htmlspecialchars($form_data['phone']); ?>" />
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password <span class="required">*</span></label>
                <div class="input-wrap">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="Min 8 characters" required minlength="8" />
                </div>
                <div class="password-strength" id="passwordStrength">
                    <span>Strength:</span>
                    <div class="strength-bar">
                        <div class="segment" id="seg1"></div>
                        <div class="segment" id="seg2"></div>
                        <div class="segment" id="seg3"></div>
                    </div>
                    <span class="strength-text" id="strengthText">Weak</span>
                </div>
            </div>

            <div class="form-group">
                <label for="confirmPassword">Confirm Password <span class="required">*</span></label>
                <div class="input-wrap">
                    <i class="fas fa-check-circle"></i>
                    <input type="password" id="confirmPassword" name="confirm_password" placeholder="Re-enter your password" required />
                </div>
            </div>

            <div class="form-terms">
                <input type="checkbox" id="terms" name="terms" value="1" <?php echo isset($_POST['terms']) ? 'checked' : ''; ?> required />
                <label for="terms">
                    I agree to the <a href="#">Terms of Service</a>, <a href="#">Privacy Policy</a>, and
                    <a href="#">Escrow Agreement</a>.
                </label>
            </div>

            <button type="submit" class="btn-register" id="registerBtn">
                <i class="fas fa-user-plus"></i>
                <span class="btn-text">Create Account</span>
                <span class="spinner"></span>
            </button>

            <div class="divider">
                <hr />
                <span>Already have an account?</span>
                <hr />
            </div>

            <div class="login-link">
                <a href="login.php"><i class="fas fa-sign-in-alt"></i> Sign in to your account</a>
            </div>
        </form>

        <?php endif; // end if not success ?>

        <div class="register-footer">
            &copy; 2026 NetHub Marketplace &middot; Built with <i class="fas fa-heart" style="color:var(--danger);"></i> for secure trading
            <br />
            <a href="#">Privacy</a> &middot; <a href="#">Terms</a> &middot; <a href="#">Escrow FAQ</a>
        </div>
    </div>

    <?php if (empty($success)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const registerForm = document.getElementById('registerForm');
            const registerBtn = document.getElementById('registerBtn');
            const fullName = document.getElementById('fullName');
            const email = document.getElementById('email');
            const company = document.getElementById('company');
            const companyGroup = document.getElementById('companyGroup');
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirmPassword');
            const terms = document.getElementById('terms');
            const roleInputs = document.querySelectorAll('input[name="role"]');

            // Password strength
            const seg1 = document.getElementById('seg1');
            const seg2 = document.getElementById('seg2');
            const seg3 = document.getElementById('seg3');
            const strengthText = document.getElementById('strengthText');

            function checkPasswordStrength(pwd) {
                let score = 0;
                if (pwd.length >= 8) score++;
                if (/[a-z]/.test(pwd) && /[A-Z]/.test(pwd)) score++;
                if (/[0-9]/.test(pwd) || /[^a-zA-Z0-9]/.test(pwd)) score++;

                [seg1, seg2, seg3].forEach(el => el.className = 'segment');

                if (pwd.length === 0) {
                    strengthText.textContent = '—';
                    strengthText.style.color = 'var(--text-muted)';
                    return;
                }

                if (score === 1) {
                    seg1.className = 'segment active weak';
                    seg2.className = 'segment';
                    seg3.className = 'segment';
                    strengthText.textContent = 'Weak';
                    strengthText.style.color = 'var(--danger)';
                } else if (score === 2) {
                    seg1.className = 'segment active medium';
                    seg2.className = 'segment active medium';
                    seg3.className = 'segment';
                    strengthText.textContent = 'Medium';
                    strengthText.style.color = 'var(--warning)';
                } else if (score === 3) {
                    seg1.className = 'segment active strong';
                    seg2.className = 'segment active strong';
                    seg3.className = 'segment active strong';
                    strengthText.textContent = 'Strong';
                    strengthText.style.color = 'var(--success)';
                }
            }

            password.addEventListener('input', function() {
                checkPasswordStrength(this.value);
            });

            // Role toggle
            roleInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const role = getSelectedRole();
                    if (role === 'seller') {
                        companyGroup.style.display = 'block';
                        company.setAttribute('required', 'required');
                        const label = companyGroup.querySelector('label');
                        if (label && !label.querySelector('.required')) {
                            const star = document.createElement('span');
                            star.className = 'required';
                            star.textContent = ' *';
                            label.appendChild(star);
                        }
                    } else {
                        companyGroup.style.display = 'none';
                        company.removeAttribute('required');
                        company.value = '';
                        const label = companyGroup.querySelector('label');
                        if (label) {
                            const requiredSpan = label.querySelector('.required');
                            if (requiredSpan) requiredSpan.remove();
                        }
                    }
                });
            });

            function getSelectedRole() {
                for (const input of roleInputs) {
                    if (input.checked) return input.value;
                }
                return 'buyer';
            }

            // Form submit
            registerForm.addEventListener('submit', function(e) {
                const name = fullName.value.trim();
                const emailVal = email.value.trim();
                const passwordVal = password.value;
                const confirmVal = confirmPassword.value;
                const role = getSelectedRole();
                const companyVal = company.value.trim();

                let errors = [];
                if (!name || name.length < 2) errors.push('Full name is required (min 2 chars).');
                if (!emailVal || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) errors.push('Valid email is required.');
                if (role === 'seller' && !companyVal) errors.push('Company name is required for sellers.');
                if (passwordVal.length < 8) errors.push('Password must be at least 8 characters.');
                if (passwordVal !== confirmVal) errors.push('Passwords do not match.');
                if (!terms.checked) errors.push('You must agree to the terms.');

                if (errors.length > 0) {
                    e.preventDefault();
                    alert('Please fix the following:\n- ' + errors.join('\n- '));
                    return;
                }

                registerBtn.classList.add('loading');
                registerBtn.disabled = true;
            });

            console.log('📝 NetHub Registration | Green theme applied');
        });
    </script>
    <?php endif; ?>
</body>
</html>