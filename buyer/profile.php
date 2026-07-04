<?php
// ============================================================
// buyer/profile.php - Profile Management for Buyers
// ============================================================

session_start();
require_once '../config/database.php';

// Check login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Buyer';
$current_page = basename($_SERVER['PHP_SELF']);

// ============================================================
// Fetch User Data
// ============================================================
try {
    $stmt = $pdo->prepare("SELECT name, email, phone, company, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user_data) {
        // Should not happen, but handle gracefully
        $user_data = [
            'name' => $user_name,
            'email' => '',
            'phone' => '',
            'company' => '',
            'created_at' => date('Y-m-d H:i:s')
        ];
    }
} catch (PDOException $e) {
    error_log("Profile fetch error: " . $e->getMessage());
    $user_data = [
        'name' => $user_name,
        'email' => '',
        'phone' => '',
        'company' => '',
        'created_at' => date('Y-m-d H:i:s')
    ];
}

// ============================================================
// Handle Profile Update
// ============================================================
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $errors = [];

    // Validate name
    if (empty($name) || strlen($name) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }

    // Validate phone (optional)
    if (!empty($phone) && !preg_match('/^[\+\d\s\-\(\)]{7,20}$/', $phone)) {
        $errors[] = 'Please enter a valid phone number.';
    }

    // Validate company (optional)
    if (!empty($company) && strlen($company) < 2) {
        $errors[] = 'Company name must be at least 2 characters.';
    }

    // If changing password
    $changing_password = !empty($current_password) || !empty($new_password) || !empty($confirm_password);
    if ($changing_password) {
        // Verify current password
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($current_password, $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }

        if (strlen($new_password) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        }

        if ($new_password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($current_password) && !empty($new_password)) {
            $errors[] = 'Current password is required to change password.';
        }
    }

    if (empty($errors)) {
        try {
            // Update basic info
            $sql = "UPDATE users SET name = ?, phone = ?, company = ? WHERE id = ?";
            $params = [$name, $phone, $company, $user_id];

            // If password change, add password hash
            if ($changing_password && !empty($new_password)) {
                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET name = ?, phone = ?, company = ?, password_hash = ? WHERE id = ?";
                $params = [$name, $phone, $company, $password_hash, $user_id];
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            // Update session name
            $_SESSION['user_name'] = $name;

            $message = 'Profile updated successfully!';
            $message_type = 'success';

            // Refresh user data
            $user_data['name'] = $name;
            $user_data['phone'] = $phone;
            $user_data['company'] = $company;

        } catch (PDOException $e) {
            $message = 'Error updating profile: ' . $e->getMessage();
            $message_type = 'error';
        }
    } else {
        $message = implode('<br>', $errors);
        $message_type = 'error';
    }
}

// ============================================================
// Fetch Account Statistics
// ============================================================
try {
    // Total orders
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE buyer_id = ?");
    $stmt->execute([$user_id]);
    $total_orders = $stmt->fetchColumn() ?: 0;

    // Total spent
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM orders WHERE buyer_id = ? AND status = 'completed'");
    $stmt->execute([$user_id]);
    $total_spent = $stmt->fetchColumn() ?: 0;

    // Active escrow
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM escrow_transactions WHERE buyer_id = ? AND status = 'held'");
    $stmt->execute([$user_id]);
    $active_escrow = $stmt->fetchColumn() ?: 0;

    // Wishlist count
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM wishlist WHERE buyer_id = ?");
    $stmt->execute([$user_id]);
    $wishlist_count = $stmt->fetchColumn() ?: 0;

} catch (PDOException $e) {
    $total_orders = 0;
    $total_spent = 0;
    $active_escrow = 0;
    $wishlist_count = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>NetHub — Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet" />
    <style>
        /* ===== VARIABLES ===== */
        :root {
            --primary: #ffffff;
            --primary-light: #f8fafc;
            --secondary: #f59e0b;
            --secondary-dark: #d97706;
            --accent: #3b82f6;
            --accent-light: #60a5fa;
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
            --sidebar-width: 260px;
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
            display: flex;
            min-height: 100vh;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: var(--sidebar-width);
            background: #fff;
            border-right: 1px solid #e2e8f0;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            padding: 24px 0;
            overflow-y: auto;
            z-index: 100;
            transition: var(--transition);
        }

        .sidebar .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--text-dark);
            padding: 0 24px 24px;
            border-bottom: 1px solid #f1f5f9;
            text-decoration: none;
        }
        .sidebar .logo i {
            color: var(--secondary);
        }
        .sidebar .logo span {
            color: var(--secondary);
        }

        .sidebar .user-info {
            padding: 20px 24px;
            border-bottom: 1px solid #f1f5f9;
        }
        .sidebar .user-info .avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--secondary);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.2rem;
            margin-bottom: 8px;
        }
        .sidebar .user-info .name {
            font-weight: 600;
            font-size: 0.95rem;
        }
        .sidebar .user-info .role {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .sidebar nav {
            flex: 1;
            padding: 16px 12px;
        }
        .sidebar nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: var(--transition);
            margin-bottom: 4px;
        }
        .sidebar nav a i {
            width: 20px;
            text-align: center;
            font-size: 1rem;
        }
        .sidebar nav a:hover {
            background: var(--bg-light);
            color: var(--text-dark);
        }
        .sidebar nav a.active {
            background: #fffbeb;
            color: var(--secondary);
            font-weight: 600;
        }
        .sidebar nav a.active i {
            color: var(--secondary);
        }

        .sidebar .logout-link {
            padding: 16px 24px;
            border-top: 1px solid #f1f5f9;
            margin-top: auto;
        }
        .sidebar .logout-link a {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }
        .sidebar .logout-link a:hover {
            color: var(--danger);
        }

        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.4);
            z-index: 99;
        }
        .overlay.show {
            display: block;
        }

        .hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 6px;
            margin-right: 12px;
        }
        .hamburger span {
            display: block;
            width: 26px;
            height: 2.5px;
            background: var(--text-dark);
            border-radius: 4px;
            transition: var(--transition);
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: var(--sidebar-width);
            flex: 1;
            padding: 24px 32px 40px;
            min-height: 100vh;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 800;
        }
        .page-header .date {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        /* ===== MESSAGE BOX ===== */
        .message-box {
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 0.85rem;
            margin-bottom: 16px;
        }
        .message-box.error {
            background: #fef2f2;
            border-left: 4px solid var(--danger);
            color: #991b1b;
        }
        .message-box.success {
            background: #ecfdf5;
            border-left: 4px solid var(--success);
            color: #065f46;
        }
        .message-box i {
            font-size: 1rem;
            margin-top: 2px;
            flex-shrink: 0;
        }

        /* ===== PROFILE GRID ===== */
        .profile-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
        }
        @media (max-width: 992px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: #fff;
            border-radius: var(--radius);
            padding: 24px 28px;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            margin-bottom: 24px;
        }
        .card-title {
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .card-title i {
            color: var(--secondary);
        }

        /* ===== PROFILE FORM ===== */
        .profile-form .form-group {
            margin-bottom: 16px;
        }
        .profile-form .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--text-light);
            margin-bottom: 5px;
        }
        .profile-form .form-group .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            transition: var(--transition);
        }
        .profile-form .form-group .input-wrap:focus-within {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.15);
            background: #fff;
        }
        .profile-form .form-group .input-wrap i {
            position: absolute;
            left: 14px;
            color: var(--text-muted);
            font-size: 0.95rem;
        }
        .profile-form .form-group .input-wrap input {
            width: 100%;
            padding: 12px 14px 12px 44px;
            border: none;
            background: transparent;
            font-size: 0.9rem;
            font-family: var(--font);
            color: var(--text-dark);
            outline: none;
        }
        .profile-form .form-group .input-wrap input:disabled {
            background: #f1f5f9;
            cursor: not-allowed;
            opacity: 0.7;
        }
        .profile-form .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 8px;
        }
        .profile-form .btn-save {
            padding: 12px 32px;
            border: none;
            border-radius: var(--radius-sm);
            background: var(--secondary);
            color: var(--text-dark);
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
        }
        .profile-form .btn-save:hover {
            background: var(--secondary-dark);
            transform: translateY(-2px);
        }
        .profile-form .btn-reset {
            padding: 12px 24px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            background: transparent;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
        }
        .profile-form .btn-reset:hover {
            border-color: var(--text-muted);
            color: var(--text-dark);
        }

        /* ===== STATS SIDEBAR ===== */
        .stat-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .stat-item:last-child {
            border-bottom: none;
        }
        .stat-item .stat-label {
            color: var(--text-muted);
            font-weight: 500;
        }
        .stat-item .stat-value {
            font-weight: 600;
        }

        .member-since {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 2px solid #e2e8f0;
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        .member-since strong {
            color: var(--text-dark);
        }

        /* ===== SECURITY SECTION ===== */
        .security-section {
            margin-top: 8px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                padding: 16px;
            }
            .hamburger {
                display: flex !important;
            }
            .profile-grid {
                grid-template-columns: 1fr;
            }
            .card {
                padding: 18px 16px;
            }
            .profile-form .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

    <!-- ===== INCLUDE SIDEBAR ===== -->
    <?php include 'sidebar.php'; ?>

    <!-- ===== MAIN CONTENT ===== -->
    <main class="main-content">

        <!-- Page Header -->
        <div class="page-header">
            <div style="display:flex;align-items:center;gap:12px;">
                <button class="hamburger" id="hamburger">
                    <span></span><span></span><span></span>
                </button>
                <h1>👤 Profile</h1>
            </div>
            <div class="date"><?php echo date('l, F j, Y'); ?></div>
        </div>

        <!-- Messages -->
        <?php if (!empty($message)): ?>
        <div class="message-box <?php echo $message_type; ?>">
            <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
            <span><?php echo $message; ?></span>
        </div>
        <?php endif; ?>

        <!-- Profile Grid -->
        <div class="profile-grid">

            <!-- LEFT COLUMN: Profile Form -->
            <div>

                <!-- Basic Info -->
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-user"></i> Personal Information
                    </div>
                    <form method="POST" class="profile-form">
                        <div class="form-group">
                            <label for="name">Full Name <span class="required" style="color:var(--danger);">*</span></label>
                            <div class="input-wrap">
                                <i class="fas fa-user"></i>
                                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user_data['name']); ?>" required />
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <div class="input-wrap">
                                <i class="fas fa-envelope"></i>
                                <input type="email" id="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" disabled />
                            </div>
                            <small style="color:var(--text-muted);font-size:0.75rem;">Email cannot be changed.</small>
                        </div>

                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <div class="input-wrap">
                                <i class="fas fa-phone"></i>
                                <input type="tel" id="phone" name="phone" placeholder="+1 (555) 000-0000" value="<?php echo htmlspecialchars($user_data['phone']); ?>" />
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="company">Company / Business Name</label>
                            <div class="input-wrap">
                                <i class="fas fa-building"></i>
                                <input type="text" id="company" name="company" placeholder="Your company (optional)" value="<?php echo htmlspecialchars($user_data['company']); ?>" />
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="update_profile" class="btn-save"><i class="fas fa-save"></i> Save Changes</button>
                            <button type="reset" class="btn-reset">Reset</button>
                        </div>
                    </form>
                </div>

                <!-- Security / Change Password -->
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-lock"></i> Security
                    </div>
                    <form method="POST" class="profile-form">
                        <div class="security-section">
                            <div class="form-group">
                                <label for="current_password">Current Password</label>
                                <div class="input-wrap">
                                    <i class="fas fa-key"></i>
                                    <input type="password" id="current_password" name="current_password" placeholder="Enter your current password" />
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="new_password">New Password</label>
                                <div class="input-wrap">
                                    <i class="fas fa-lock"></i>
                                    <input type="password" id="new_password" name="new_password" placeholder="Min 8 characters" />
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password</label>
                                <div class="input-wrap">
                                    <i class="fas fa-check-circle"></i>
                                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter new password" />
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="update_profile" class="btn-save"><i class="fas fa-key"></i> Update Password</button>
                            </div>
                        </div>
                    </form>
                </div>

            </div>

            <!-- RIGHT COLUMN: Account Stats -->
            <div>

                <!-- Account Summary -->
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-chart-pie"></i> Account Summary
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Total Orders</span>
                        <span class="stat-value"><?php echo $total_orders; ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Total Spent</span>
                        <span class="stat-value">$<?php echo number_format($total_spent, 2); ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Active Escrow</span>
                        <span class="stat-value" style="color:var(--accent);">$<?php echo number_format($active_escrow, 2); ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Wishlist Items</span>
                        <span class="stat-value"><?php echo $wishlist_count; ?></span>
                    </div>
                    <div class="member-since">
                        <strong>Member Since:</strong> <?php echo date('F j, Y', strtotime($user_data['created_at'])); ?>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-bolt"></i> Quick Actions
                    </div>
                    <div style="display:flex;flex-direction:column;gap:10px;">
                        <a href="orders.php" style="display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:var(--radius-sm);background:var(--bg-light);color:var(--text-dark);text-decoration:none;transition:var(--transition);">
                            <i class="fas fa-shopping-bag" style="color:var(--secondary);width:20px;"></i>
                            <span>View My Orders</span>
                            <i class="fas fa-chevron-right" style="margin-left:auto;color:var(--text-muted);"></i>
                        </a>
                        <a href="wishlist.php" style="display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:var(--radius-sm);background:var(--bg-light);color:var(--text-dark);text-decoration:none;transition:var(--transition);">
                            <i class="fas fa-heart" style="color:var(--danger);width:20px;"></i>
                            <span>Wishlist</span>
                            <i class="fas fa-chevron-right" style="margin-left:auto;color:var(--text-muted);"></i>
                        </a>
                        <a href="escrow.php" style="display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:var(--radius-sm);background:var(--bg-light);color:var(--text-dark);text-decoration:none;transition:var(--transition);">
                            <i class="fas fa-shield-alt" style="color:var(--accent);width:20px;"></i>
                            <span>Escrow Status</span>
                            <i class="fas fa-chevron-right" style="margin-left:auto;color:var(--text-muted);"></i>
                        </a>
                        <a href="marketplace.php" style="display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:var(--radius-sm);background:var(--bg-light);color:var(--text-dark);text-decoration:none;transition:var(--transition);">
                            <i class="fas fa-store" style="color:var(--secondary);width:20px;"></i>
                            <span>Browse Marketplace</span>
                            <i class="fas fa-chevron-right" style="margin-left:auto;color:var(--text-muted);"></i>
                        </a>
                    </div>
                </div>

                <!-- Account Type -->
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-user-tag"></i> Account Details
                    </div>
                    <div style="padding:8px 0;">
                        <span style="display:inline-block;padding:4px 16px;border-radius:50px;background:#fffbeb;color:var(--secondary);font-weight:600;font-size:0.85rem;">
                            <i class="fas fa-shopping-cart"></i> Buyer Account
                        </span>
                    </div>
                    <div style="margin-top:12px;font-size:0.85rem;color:var(--text-muted);">
                        <p><i class="fas fa-check-circle" style="color:var(--success);"></i> Email verified</p>
                        <p><i class="fas fa-shield-alt" style="color:var(--accent);"></i> Escrow protection active</p>
                    </div>
                </div>

            </div>
        </div>

    </main>

    <!-- ===== JAVASCRIPT ===== -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Hamburger menu
            const hamburger = document.getElementById('hamburger');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');

            hamburger.addEventListener('click', function() {
                sidebar.classList.toggle('open');
                overlay.classList.toggle('show');
            });

            overlay.addEventListener('click', function() {
                sidebar.classList.remove('open');
                overlay.classList.remove('show');
            });

            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    sidebar.classList.remove('open');
                    overlay.classList.remove('show');
                }
            });

            console.log('👤 Profile page loaded.');
        });
    </script>

</body>
</html>