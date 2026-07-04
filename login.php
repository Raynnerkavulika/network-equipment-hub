<?php
// ============================================================
// login.php - NetHub Marketplace Login with Database
// ============================================================

// Start session
session_start();

// Include database configuration
require_once 'config/database.php';

// Redirect if already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    if ($role === 'buyer') {
        header('Location: buyer/dashboard.php');
    } else if ($role === 'seller') {
        header('Location: seller/dashboard.php');
    }
    exit();
}

// Initialize variables
$error = '';
$email = '';
$role_selected = 'buyer';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role_selected = $_POST['role'] ?? 'buyer';
    $remember = isset($_POST['remember']) ? true : false;

    // Validate input
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            // Query database for user
            $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role, is_verified, created_at FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Verify password
                if (password_verify($password, $user['password_hash'])) {
                    // Check if user is verified (optional)
                    if ($user['is_verified'] == 0) {
                        $error = 'Please verify your email address before logging in. Check your inbox.';
                    } else {
                        // Check if role matches selected role
                        if ($user['role'] !== $role_selected) {
                            $error = 'This account is registered as a ' . ucfirst($user['role']) . 
                                    '. Please select the correct role or use the right account.';
                        } else {
                            // Login successful - set session
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['user_name'] = $user['name'];
                            $_SESSION['user_email'] = $user['email'];
                            $_SESSION['role'] = $user['role'];
                            $_SESSION['logged_in'] = true;
                            $_SESSION['login_time'] = time();

                            // Set remember me cookie (7 days)
                            if ($remember) {
                                $token = bin2hex(random_bytes(32));
                                $expires = time() + (7 * 24 * 60 * 60);
                                setcookie('nethub_remember', $token, $expires, '/', '', false, true);
                            }

                            // Redirect based on role
                            $redirect = $user['role'] === 'buyer' ? 'buyer/dashboard.php' : 'seller/dashboard.php';
                            header('Location: ' . $redirect);
                            exit();
                        }
                    }
                } else {
                    $error = 'Invalid password. Please try again.';
                }
            } else {
                $error = 'No account found with this email address.';
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $error = 'An error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>NetHub Marketplace — Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet" />
    <style>
        /* ===== VARIABLES - GREEN THEME (Light Background) ===== */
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

        /* ===== LOGIN CONTAINER ===== */
        .login-wrapper {
            width: 100%;
            max-width: 480px;
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow-hover);
            overflow: hidden;
            animation: fadeUp 0.6s ease;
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
        .login-header {
            padding: 32px 36px 20px;
            text-align: center;
            border-bottom: 1px solid #f1f5f9;
        }

        .login-header .logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--text-dark);
            text-decoration: none;
            margin-bottom: 6px;
        }
        .login-header .logo i {
            color: var(--secondary);
            font-size: 1.8rem;
        }
        .login-header .logo span {
            color: var(--secondary);
        }

        .login-header p {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-top: 4px;
        }

        /* ===== ESCROW BANNER ===== */
        .escrow-banner {
            margin: 0 24px 16px;
            padding: 14px 18px;
            background: linear-gradient(135deg, #d4f4ed, #b8e8df);
            border-radius: var(--radius-sm);
            border-left: 4px solid var(--secondary);
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        .escrow-banner i {
            color: var(--secondary-dark);
            font-size: 1.2rem;
            margin-top: 2px;
            flex-shrink: 0;
        }
        .escrow-banner .content {
            font-size: 0.85rem;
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

        /* ===== ERROR MESSAGE ===== */
        .error-message {
            margin: 0 24px 16px;
            padding: 12px 16px;
            background: #fef2f2;
            border-radius: var(--radius-sm);
            border-left: 4px solid var(--danger);
            display: <?php echo !empty($error) ? 'flex' : 'none'; ?>;
            align-items: center;
            gap: 10px;
            color: #991b1b;
            font-size: 0.85rem;
        }
        .error-message i {
            color: var(--danger);
            font-size: 1rem;
            flex-shrink: 0;
        }

        /* ===== ROLE SELECTOR ===== */
        .role-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            padding: 0 24px;
            margin-bottom: 20px;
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
            gap: 8px;
            padding: 16px 12px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            background: #fafbfc;
            transition: var(--transition);
            cursor: pointer;
        }

        .role-option .role-card i {
            font-size: 1.6rem;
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
            font-size: 0.7rem;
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
        .login-form {
            padding: 0 24px 24px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--text-light);
            margin-bottom: 6px;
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
            font-size: 1rem;
        }

        .form-group .input-wrap input {
            width: 100%;
            padding: 14px 14px 14px 44px;
            border: none;
            background: transparent;
            font-size: 0.95rem;
            font-family: var(--font);
            color: var(--text-dark);
            outline: none;
        }

        .form-group .input-wrap input::placeholder {
            color: var(--text-muted);
        }

        /* ===== OPTIONS ===== */
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            font-size: 0.85rem;
        }

        .form-options .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-muted);
            cursor: pointer;
        }

        .form-options .remember input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--secondary);
            cursor: pointer;
        }

        .form-options .forgot-link {
            color: var(--accent);
            font-weight: 500;
            transition: var(--transition);
        }

        .form-options .forgot-link:hover {
            color: var(--secondary-dark);
            text-decoration: underline;
        }

        /* ===== BUTTON ===== */
        .btn-login {
            width: 100%;
            padding: 16px;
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

        .btn-login:hover {
            background: var(--secondary-dark);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 184, 148, 0.35);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .btn-login i {
            font-size: 1rem;
        }

        /* ===== DIVIDER ===== */
        .divider {
            display: flex;
            align-items: center;
            gap: 16px;
            margin: 20px 0 18px;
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

        /* ===== REGISTER LINKS ===== */
        .register-links {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .register-links .register-btn {
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            background: transparent;
            font-family: var(--font);
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: var(--text-muted);
            text-decoration: none;
        }

        .register-links .register-btn:hover {
            border-color: var(--secondary);
            color: var(--secondary);
            background: #e6f7f3;
            transform: translateY(-2px);
        }

        .register-links .register-btn.buyer-reg i {
            color: var(--accent);
        }

        .register-links .register-btn.seller-reg i {
            color: var(--secondary);
        }

        /* ===== FOOTER ===== */
        .login-footer {
            text-align: center;
            padding: 16px 24px 24px;
            border-top: 1px solid #f1f5f9;
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .login-footer a {
            color: var(--accent);
            font-weight: 500;
            transition: var(--transition);
        }

        .login-footer a:hover {
            color: var(--secondary-dark);
            text-decoration: underline;
        }

        /* ===== LOADING SPINNER ===== */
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
            to {
                transform: rotate(360deg);
            }
        }

        .btn-login.loading .spinner {
            display: inline-block;
        }
        .btn-login.loading .btn-text {
            display: none;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 520px) {
            .login-wrapper {
                max-width: 100%;
                border-radius: 12px;
            }

            .login-header {
                padding: 24px 20px 16px;
            }

            .login-header .logo {
                font-size: 1.3rem;
            }

            .login-form {
                padding: 0 16px 20px;
            }

            .role-selector {
                padding: 0 16px;
                gap: 8px;
            }

            .role-option .role-card {
                padding: 12px 8px;
            }

            .role-option .role-card i {
                font-size: 1.3rem;
            }

            .role-option .role-card span {
                font-size: 0.8rem;
            }

            .escrow-banner {
                margin: 0 16px 12px;
                padding: 12px 14px;
                font-size: 0.8rem;
            }

            .error-message {
                margin: 0 16px 12px;
                padding: 10px 14px;
                font-size: 0.8rem;
            }

            .form-options {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }

            .register-links {
                grid-template-columns: 1fr;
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

    <!-- ===== LOGIN WRAPPER ===== -->
    <div class="login-wrapper" id="loginWrapper">

        <!-- HEADER -->
        <div class="login-header">
            <a href="index.php" class="logo">
                <i class="fas fa-network-wired"></i>
                Net<span>Hub</span>
            </a>
            <p>Secure marketplace for networking equipment</p>
        </div>

        <!-- ESCROW BANNER -->
        <div class="escrow-banner">
            <i class="fas fa-shield-alt"></i>
            <div class="content">
                <strong>🔒 Escrow Protection</strong><br />
                Your payment is held securely until you confirm delivery. <span class="highlight">100% scam-free</span> guarantee on all transactions.
            </div>
        </div>

        <!-- ERROR MESSAGE -->
        <?php if (!empty($error)): ?>
        <div class="error-message" style="display:flex;">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <!-- ROLE SELECTOR -->
        <div class="role-selector" id="roleSelector">
            <label class="role-option">
                <input type="radio" name="role" value="buyer" <?php echo ($role_selected === 'buyer') ? 'checked' : ''; ?> />
                <div class="role-card">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Buyer</span>
                    <span class="role-desc">Purchase equipment</span>
                </div>
            </label>
            <label class="role-option">
                <input type="radio" name="role" value="seller" <?php echo ($role_selected === 'seller') ? 'checked' : ''; ?> />
                <div class="role-card">
                    <i class="fas fa-store"></i>
                    <span>Seller</span>
                    <span class="role-desc">Sell your gear</span>
                </div>
            </label>
        </div>

        <!-- FORM -->
        <form class="login-form" id="loginForm" method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" novalidate>
            <!-- CSRF Token -->
            <input type="hidden" name="csrf_token" value="<?php echo bin2hex(random_bytes(32)); ?>" />

            <div class="form-group">
                <label for="email">Email Address <span class="required">*</span></label>
                <div class="input-wrap">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo htmlspecialchars($email); ?>" required />
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password <span class="required">*</span></label>
                <div class="input-wrap">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="••••••••" required />
                </div>
            </div>

            <div class="form-options">
                <label class="remember">
                    <input type="checkbox" name="remember" <?php echo isset($_POST['remember']) ? 'checked' : ''; ?> /> Remember me
                </label>
                <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
            </div>

            <button type="submit" class="btn-login" id="loginBtn">
                <i class="fas fa-sign-in-alt"></i>
                <span class="btn-text">Sign In</span>
                <span class="spinner"></span>
            </button>

            <div class="divider">
                <hr />
                <span>New to NetHub?</span>
                <hr />
            </div>

            <div class="register-links">
                <a href="register.php?role=buyer" class="register-btn buyer-reg">
                    <i class="fas fa-user-plus"></i> Join as Buyer
                </a>
                <a href="register.php?role=seller" class="register-btn seller-reg">
                    <i class="fas fa-store-alt"></i> Join as Seller
                </a>
            </div>
        </form>

        <!-- FOOTER -->
        <div class="login-footer">
            &copy; 2026 NetHub Marketplace &mdash; Built with <i class="fas fa-heart" style="color:var(--danger);"></i> for secure trading
            <br />
            <a href="#">Privacy</a> &middot; <a href="#">Terms</a> &middot; <a href="#">Escrow FAQ</a>
        </div>
    </div>

    <!-- ===== JAVASCRIPT ===== -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {

            // ===== DOM REFS =====
            const loginForm = document.getElementById('loginForm');
            const loginBtn = document.getElementById('loginBtn');

            // ===== FORM SUBMIT - Show loading state =====
            loginForm.addEventListener('submit', function(e) {
                const email = document.getElementById('email').value.trim();
                const password = document.getElementById('password').value.trim();

                if (!email || !password) {
                    e.preventDefault();
                    return;
                }

                // Show loading state
                loginBtn.classList.add('loading');
                loginBtn.disabled = true;
            });

            console.log('🔐 NetHub Login | Green theme (light background)');
        });
    </script>

</body>
</html>