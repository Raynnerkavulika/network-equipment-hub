<?php
// ============================================================
// buyer/dashboard.php - Feature-Rich Buyer Dashboard
// ============================================================

// Start session
session_start();

// Include database configuration
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: ../login.php');
    exit();
}

// Check if user is a buyer
if ($_SESSION['role'] !== 'buyer') {
    header('Location: ../seller/dashboard.php');
    exit();
}

// Get user info
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Buyer';

// ============================================================
// Fetch Dashboard Statistics
// ============================================================

try {
    // Total orders
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_orders FROM orders WHERE buyer_id = ?");
    $stmt->execute([$user_id]);
    $total_orders = $stmt->fetchColumn() ?: 0;

    // Pending orders
    $stmt = $pdo->prepare("SELECT COUNT(*) as pending_orders FROM orders WHERE buyer_id = ? AND status = 'pending'");
    $stmt->execute([$user_id]);
    $pending_orders = $stmt->fetchColumn() ?: 0;

    // Completed orders
    $stmt = $pdo->prepare("SELECT COUNT(*) as completed_orders FROM orders WHERE buyer_id = ? AND status = 'completed'");
    $stmt->execute([$user_id]);
    $completed_orders = $stmt->fetchColumn() ?: 0;

    // Cancelled orders
    $stmt = $pdo->prepare("SELECT COUNT(*) as cancelled_orders FROM orders WHERE buyer_id = ? AND status = 'cancelled'");
    $stmt->execute([$user_id]);
    $cancelled_orders = $stmt->fetchColumn() ?: 0;

    // Total spent (sum of completed order amounts)
    $stmt = $pdo->prepare("SELECT SUM(amount) as total_spent FROM orders WHERE buyer_id = ? AND status = 'completed'");
    $stmt->execute([$user_id]);
    $total_spent = $stmt->fetchColumn() ?: 0;

    // Escrow balance (total amount held in escrow for this buyer)
    $stmt = $pdo->prepare("SELECT SUM(amount) as escrow_balance FROM escrow_transactions WHERE buyer_id = ? AND status = 'held'");
    $stmt->execute([$user_id]);
    $escrow_balance = $stmt->fetchColumn() ?: 0;

    // Escrow breakdown by status
    $stmt = $pdo->prepare("
        SELECT status, SUM(amount) as total 
        FROM escrow_transactions 
        WHERE buyer_id = ? 
        GROUP BY status
    ");
    $stmt->execute([$user_id]);
    $escrow_breakdown = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // Recent orders (last 5)
    $stmt = $pdo->prepare("
        SELECT o.*, p.name as product_name, u.name as seller_name 
        FROM orders o
        LEFT JOIN products p ON o.product_id = p.id
        LEFT JOIN users u ON o.seller_id = u.id
        WHERE o.buyer_id = ?
        ORDER BY o.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $recent_orders = $stmt->fetchAll();

    // Top sellers (based on completed orders)
    $stmt = $pdo->prepare("
        SELECT u.name as seller_name, COUNT(o.id) as order_count, SUM(o.amount) as total_amount
        FROM orders o
        JOIN users u ON o.seller_id = u.id
        WHERE o.buyer_id = ? AND o.status = 'completed'
        GROUP BY o.seller_id
        ORDER BY total_amount DESC
        LIMIT 3
    ");
    $stmt->execute([$user_id]);
    $top_sellers = $stmt->fetchAll();

    // Monthly order trend (last 6 months)
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
        FROM orders
        WHERE buyer_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY month
        ORDER BY month ASC
    ");
    $stmt->execute([$user_id]);
    $monthly_trend = $stmt->fetchAll();

    // Wishlist count
    $stmt = $pdo->prepare("SELECT COUNT(*) as wishlist_count FROM wishlist WHERE buyer_id = ?");
    $stmt->execute([$user_id]);
    $wishlist_count = $stmt->fetchColumn() ?: 0;

    // Recent activity (combined order and escrow events)
    $stmt = $pdo->prepare("
        (SELECT 'order' as type, id, created_at, 'New order placed' as description FROM orders WHERE buyer_id = ?)
        UNION
        (SELECT 'escrow' as type, id, created_at, 'Escrow transaction' as description FROM escrow_transactions WHERE buyer_id = ?)
        ORDER BY created_at DESC
        LIMIT 6
    ");
    $stmt->execute([$user_id, $user_id]);
    $recent_activity = $stmt->fetchAll();

    // Check if there are pending disputes (optional)
    $stmt = $pdo->prepare("SELECT COUNT(*) as pending_disputes FROM escrow_transactions WHERE buyer_id = ? AND status = 'disputed'");
    $stmt->execute([$user_id]);
    $pending_disputes = $stmt->fetchColumn() ?: 0;

} catch (PDOException $e) {
    error_log("Buyer dashboard error: " . $e->getMessage());
    // Set defaults
    $total_orders = 0;
    $pending_orders = 0;
    $completed_orders = 0;
    $cancelled_orders = 0;
    $total_spent = 0;
    $escrow_balance = 0;
    $escrow_breakdown = [];
    $recent_orders = [];
    $top_sellers = [];
    $monthly_trend = [];
    $wishlist_count = 0;
    $recent_activity = [];
    $pending_disputes = 0;
}

// ============================================================
// Handle Order Actions (Cancel, View Details) - if any
// ============================================================
$order_message = '';
if (isset($_GET['cancel_order']) && is_numeric($_GET['cancel_order'])) {
    $order_id = (int)$_GET['cancel_order'];
    try {
        $stmt = $pdo->prepare("SELECT status FROM orders WHERE id = ? AND buyer_id = ?");
        $stmt->execute([$order_id, $user_id]);
        $order = $stmt->fetch();
        if ($order && $order['status'] === 'pending') {
            $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$order_id]);
            $order_message = '<div class="message-box success"><i class="fas fa-check-circle"></i> Order cancelled successfully.</div>';
        } else {
            $order_message = '<div class="message-box error"><i class="fas fa-exclamation-circle"></i> Cannot cancel this order.</div>';
        }
    } catch (PDOException $e) {
        $order_message = '<div class="message-box error"><i class="fas fa-exclamation-circle"></i> Error cancelling order.</div>';
    }
}

// Determine current page for active link
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>NetHub Marketplace — Buyer Dashboard</title>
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

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: var(--sidebar-width);
            flex: 1;
            padding: 24px 32px 40px;
            min-height: 100vh;
        }

        .main-content .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .main-content .page-header h1 {
            font-size: 1.8rem;
            font-weight: 800;
        }
        .main-content .page-header .date {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-dark) 100%);
            border-radius: var(--radius);
            padding: 24px 32px;
            margin-bottom: 28px;
            color: var(--text-dark);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        .welcome-banner h2 {
            font-size: 1.5rem;
            font-weight: 700;
        }
        .welcome-banner p {
            opacity: 0.85;
            font-size: 0.95rem;
        }
        .welcome-banner .btn-browse {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(4px);
            padding: 10px 24px;
            border-radius: 50px;
            border: 1px solid rgba(255,255,255,0.3);
            color: var(--text-dark);
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .welcome-banner .btn-browse:hover {
            background: rgba(255,255,255,0.35);
            transform: scale(1.03);
        }
        .welcome-banner .badge-dispute {
            background: var(--danger);
            color: #fff;
            padding: 4px 14px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 8px;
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

        /* ===== STATS CARDS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }
        .stat-card {
            background: #fff;
            border-radius: var(--radius);
            padding: 20px 20px 16px;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--secondary);
            opacity: 0.5;
        }
        .stat-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
        }
        .stat-card .stat-icon {
            font-size: 1.8rem;
            color: var(--secondary);
            margin-bottom: 6px;
            opacity: 0.7;
        }
        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-dark);
        }
        .stat-card .stat-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 2px;
        }
        .stat-card .stat-change {
            font-size: 0.7rem;
            font-weight: 600;
            margin-top: 6px;
        }
        .stat-card .stat-change.positive {
            color: var(--success);
        }
        .stat-card .stat-change.negative {
            color: var(--danger);
        }

        /* ===== QUICK ACTIONS ===== */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 16px;
            margin-bottom: 32px;
        }
        .quick-action {
            background: #fff;
            border-radius: var(--radius);
            padding: 20px 16px;
            text-align: center;
            border: 1px solid #f1f5f9;
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-decoration: none;
            color: var(--text-dark);
        }
        .quick-action:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
            border-color: var(--secondary);
        }
        .quick-action i {
            font-size: 2rem;
            color: var(--secondary);
            margin-bottom: 8px;
            display: block;
        }
        .quick-action span {
            font-weight: 600;
            font-size: 0.9rem;
            display: block;
        }
        .quick-action small {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        /* ===== TWO COLUMN LAYOUT ===== */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 32px;
        }
        @media (max-width: 992px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: #fff;
            border-radius: var(--radius);
            padding: 20px 24px;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
        }
        .card-title {
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .card-title a {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--accent);
            text-decoration: none;
        }
        .card-title a:hover {
            text-decoration: underline;
        }

        /* ===== ORDERS TABLE ===== */
        .table-wrapper {
            overflow-x: auto;
        }
        .table-wrapper table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
        }
        .table-wrapper thead {
            background: var(--bg-light);
        }
        .table-wrapper th {
            text-align: left;
            padding: 10px 12px;
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .table-wrapper td {
            padding: 10px 12px;
            border-top: 1px solid #f1f5f9;
            color: var(--text-dark);
        }
        .table-wrapper .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 0.65rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-badge.pending {
            background: #fef3c7;
            color: #b45309;
        }
        .status-badge.completed {
            background: #d1fae5;
            color: #065f46;
        }
        .status-badge.cancelled {
            background: #fee2e2;
            color: #991b1b;
        }
        .status-badge.held {
            background: #dbeafe;
            color: #1d4ed8;
        }
        .status-badge.released {
            background: #d1fae5;
            color: #065f46;
        }
        .status-badge.refunded {
            background: #fef3c7;
            color: #b45309;
        }
        .status-badge.disputed {
            background: #fef2f2;
            color: #991b1b;
        }

        .action-btn {
            padding: 3px 10px;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 0.7rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
        }
        .action-btn.cancel {
            background: #fee2e2;
            color: #991b1b;
        }
        .action-btn.cancel:hover {
            background: #fecaca;
        }
        .action-btn.view {
            background: #dbeafe;
            color: #1d4ed8;
        }
        .action-btn.view:hover {
            background: #bfdbfe;
        }

        /* ===== ACTIVITY FEED ===== */
        .activity-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .activity-item:last-child {
            border-bottom: none;
        }
        .activity-item .activity-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--bg-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--secondary);
            flex-shrink: 0;
        }
        .activity-item .activity-content {
            flex: 1;
            font-size: 0.85rem;
        }
        .activity-item .activity-content .desc {
            font-weight: 500;
        }
        .activity-item .activity-content .time {
            font-size: 0.7rem;
            color: var(--text-muted);
        }

        /* ===== ESCROW BREAKDOWN ===== */
        .escrow-breakdown {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 8px;
        }
        .escrow-item {
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
            padding: 4px 0;
        }
        .escrow-item .status-label {
            text-transform: capitalize;
        }
        .escrow-item .amount {
            font-weight: 600;
        }
        .escrow-total {
            border-top: 2px solid #e2e8f0;
            padding-top: 10px;
            margin-top: 8px;
            font-weight: 700;
            display: flex;
            justify-content: space-between;
        }

        /* ===== TOP SELLERS ===== */
        .seller-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .seller-item:last-child {
            border-bottom: none;
        }
        .seller-item .seller-name {
            font-weight: 500;
        }
        .seller-item .seller-stats {
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        /* ===== MONTHLY TREND (simple bar) ===== */
        .trend-bars {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            height: 120px;
            margin-top: 12px;
        }
        .trend-bar-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }
        .trend-bar {
            width: 100%;
            max-width: 30px;
            background: var(--secondary);
            border-radius: 4px 4px 0 0;
            min-height: 4px;
            transition: var(--transition);
            opacity: 0.7;
        }
        .trend-bar-wrapper:hover .trend-bar {
            opacity: 1;
            transform: scaleY(1.05);
        }
        .trend-label {
            font-size: 0.6rem;
            color: var(--text-muted);
            text-align: center;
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
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
            }
            .welcome-banner {
                flex-direction: column;
                text-align: center;
            }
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

        .empty-state {
            text-align: center;
            padding: 30px 10px;
            color: var(--text-muted);
        }
        .empty-state i {
            font-size: 2.4rem;
            opacity: 0.3;
            margin-bottom: 8px;
        }
        .empty-state h4 {
            color: var(--text-dark);
            margin-bottom: 2px;
        }

        /* ===== ESCROW BREAKDOWN STYLES ===== */
        .escrow-breakdown .escrow-item .status-label {
            font-weight: 500;
        }
        .escrow-breakdown .escrow-item .status-label.held {
            color: var(--accent);
        }
        .escrow-breakdown .escrow-item .status-label.released {
            color: var(--success);
        }
        .escrow-breakdown .escrow-item .status-label.refunded {
            color: var(--warning);
        }
        .escrow-breakdown .escrow-item .status-label.disputed {
            color: var(--danger);
        }

        .text-success {
            color: var(--success);
        }
        .text-danger {
            color: var(--danger);
        }
        .text-warning {
            color: var(--warning);
        }
        .text-accent {
            color: var(--accent);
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
                <h1>Dashboard</h1>
            </div>
            <div class="date"><?php echo date('l, F j, Y'); ?></div>
        </div>

        <?php if (!empty($order_message)) echo $order_message; ?>

        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div>
                <h2>👋 Welcome back, <?php echo htmlspecialchars($user_name); ?>!</h2>
                <p>Your networking equipment marketplace is ready. Track orders, manage escrow, and discover new gear.</p>
            </div>
            <div>
                <a href="marketplace.php" class="btn-browse">
                    <i class="fas fa-store"></i> Browse Products
                </a>
                <?php if ($pending_disputes > 0): ?>
                <span class="badge-dispute"><i class="fas fa-exclamation-triangle"></i> <?php echo $pending_disputes; ?> dispute(s)</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-shopping-bag"></i></div>
                <div class="stat-number"><?php echo $total_orders; ?></div>
                <div class="stat-label">Total Orders</div>
                <div class="stat-change positive">+<?php echo $completed_orders; ?> completed</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-number"><?php echo $pending_orders; ?></div>
                <div class="stat-label">Pending Orders</div>
                <?php if ($pending_orders > 0): ?>
                <div class="stat-change negative">Action required</div>
                <?php else: ?>
                <div class="stat-change positive">All clear</div>
                <?php endif; ?>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-number">$<?php echo number_format($total_spent, 0); ?></div>
                <div class="stat-label">Total Spent</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-shield-alt"></i></div>
                <div class="stat-number">$<?php echo number_format($escrow_balance, 2); ?></div>
                <div class="stat-label">Escrow Balance</div>
                <?php if ($escrow_balance > 0): ?>
                <div class="stat-change positive">Held securely</div>
                <?php else: ?>
                <div class="stat-change">No funds held</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="orders.php" class="quick-action">
                <i class="fas fa-shopping-bag"></i>
                <span>View Orders</span>
                <small>Track all your purchases</small>
            </a>
            <a href="escrow.php" class="quick-action">
                <i class="fas fa-shield-alt"></i>
                <span>Escrow Status</span>
                <small>Check held funds</small>
            </a>
            <a href="wishlist.php" class="quick-action">
                <i class="fas fa-heart"></i>
                <span>Wishlist (<?php echo $wishlist_count; ?>)</span>
                <small>Saved products</small>
            </a>
            <a href="marketplace.php" class="quick-action">
                <i class="fas fa-store"></i>
                <span>Shop Now</span>
                <small>Find new equipment</small>
            </a>
        </div>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid">

            <!-- LEFT COLUMN: Recent Orders & Activity -->
            <div>

                <!-- Recent Orders -->
                <div class="card" style="margin-bottom:24px;">
                    <div class="card-title">
                        <span>📦 Recent Orders</span>
                        <a href="orders.php">View All →</a>
                    </div>
                    <?php if (count($recent_orders) > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Product</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($order['product_name'] ?? 'N/A'); ?></td>
                                    <td>$<?php echo number_format($order['amount'] ?? 0, 2); ?></td>
                                    <td><span class="status-badge <?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                    <td><?php echo date('M d', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <?php if ($order['status'] === 'pending'): ?>
                                        <a href="?cancel_order=<?php echo $order['id']; ?>" class="action-btn cancel" onclick="return confirm('Cancel this order?')">Cancel</a>
                                        <?php endif; ?>
                                        <a href="#" class="action-btn view">View</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-bag"></i>
                        <h4>No orders yet</h4>
                        <p>Start shopping to see your orders here.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Recent Activity Feed -->
                <div class="card">
                    <div class="card-title">
                        <span>🕒 Recent Activity</span>
                    </div>
                    <?php if (count($recent_activity) > 0): ?>
                    <div>
                        <?php foreach ($recent_activity as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fas <?php echo $activity['type'] === 'order' ? 'fa-shopping-bag' : 'fa-shield-alt'; ?>"></i>
                            </div>
                            <div class="activity-content">
                                <div class="desc"><?php echo htmlspecialchars($activity['description']); ?> #<?php echo $activity['id']; ?></div>
                                <div class="time"><?php echo time_elapsed_string($activity['created_at']); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-clock"></i>
                        <h4>No activity yet</h4>
                        <p>Your recent actions will appear here.</p>
                    </div>
                    <?php endif; ?>
                </div>

            </div>

            <!-- RIGHT COLUMN: Escrow Breakdown, Top Sellers, Trend -->
            <div>

                <!-- Escrow Breakdown -->
                <div class="card" style="margin-bottom:24px;">
                    <div class="card-title">
                        <span>🔐 Escrow Breakdown</span>
                        <a href="escrow.php">Details →</a>
                    </div>
                    <?php if (!empty($escrow_breakdown)): ?>
                    <div class="escrow-breakdown">
                        <?php 
                            $status_names = ['held' => 'Held', 'released' => 'Released', 'refunded' => 'Refunded', 'disputed' => 'Disputed'];
                            $status_classes = ['held' => 'held', 'released' => 'released', 'refunded' => 'refunded', 'disputed' => 'disputed'];
                            foreach ($escrow_breakdown as $status => $amount):
                        ?>
                        <div class="escrow-item">
                            <span class="status-label <?php echo $status_classes[$status] ?? ''; ?>"><?php echo $status_names[$status] ?? ucfirst($status); ?></span>
                            <span class="amount">$<?php echo number_format($amount, 2); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="escrow-total">
                        <span>Total Escrow</span>
                        <span>$<?php echo number_format($escrow_balance, 2); ?></span>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-shield-alt"></i>
                        <h4>No escrow transactions</h4>
                        <p>Your escrow activity will appear here.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Top Sellers -->
                <div class="card" style="margin-bottom:24px;">
                    <div class="card-title">
                        <span>🏆 Top Sellers</span>
                    </div>
                    <?php if (count($top_sellers) > 0): ?>
                    <div>
                        <?php foreach ($top_sellers as $seller): ?>
                        <div class="seller-item">
                            <span class="seller-name"><?php echo htmlspecialchars($seller['seller_name']); ?></span>
                            <span class="seller-stats"><?php echo $seller['order_count']; ?> orders · $<?php echo number_format($seller['total_amount'], 0); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <h4>No sellers yet</h4>
                        <p>Complete orders to see your top sellers.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Monthly Trend (simple bars) -->
                <div class="card">
                    <div class="card-title">
                        <span>📈 Order Trend (Last 6 Months)</span>
                    </div>
                    <?php if (count($monthly_trend) > 0): ?>
                    <div class="trend-bars">
                        <?php 
                            $max_count = max(array_column($monthly_trend, 'count'));
                            if ($max_count == 0) $max_count = 1;
                            foreach ($monthly_trend as $data):
                                $height = ($data['count'] / $max_count) * 100;
                                $height = max($height, 4);
                        ?>
                        <div class="trend-bar-wrapper">
                            <div class="trend-bar" style="height: <?php echo $height; ?>%;"></div>
                            <span class="trend-label"><?php echo date('M', strtotime($data['month'] . '-01')); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-chart-line"></i>
                        <h4>No data yet</h4>
                        <p>Order activity will appear here.</p>
                    </div>
                    <?php endif; ?>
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

            console.log('👤 NetHub Buyer Dashboard loaded.');
        });
    </script>

    <?php
    // ============================================================
    // Helper function to display time elapsed
    // ============================================================
    function time_elapsed_string($datetime) {
        $now = new DateTime();
        $ago = new DateTime($datetime);
        $diff = $now->diff($ago);

        if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
        if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
        if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
        if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
        if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
        return 'just now';
    }
    ?>
</body>
</html>