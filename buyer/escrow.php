<?php
// ============================================================
// buyer/escrow.php - Escrow Management for Buyers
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
// Handle Filters & Search
// ============================================================
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$order_by = isset($_GET['order_by']) ? trim($_GET['order_by']) : 'newest';

// ============================================================
// Fetch Escrow Transactions
// ============================================================
try {
    $sql = "SELECT et.*, 
                   u_seller.name as seller_name, 
                   p.name as product_name,
                   p.id as product_id
            FROM escrow_transactions et
            LEFT JOIN users u_seller ON et.seller_id = u_seller.id
            LEFT JOIN products p ON et.product_id = p.id
            WHERE et.buyer_id = ?";
    $params = [$user_id];

    if (!empty($status_filter)) {
        $sql .= " AND et.status = ?";
        $params[] = $status_filter;
    }

    if (!empty($search)) {
        $sql .= " AND (p.name LIKE ? OR u_seller.name LIKE ? OR et.id LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = "%$search%";
    }

    // Order by
    switch ($order_by) {
        case 'oldest':
            $sql .= " ORDER BY et.created_at ASC";
            break;
        case 'amount_high':
            $sql .= " ORDER BY et.amount DESC";
            break;
        case 'amount_low':
            $sql .= " ORDER BY et.amount ASC";
            break;
        default:
            $sql .= " ORDER BY et.created_at DESC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll();

    // Calculate summary statistics
    $total_held = 0;
    $total_released = 0;
    $total_refunded = 0;
    $total_disputed = 0;
    $total_pending = 0;

    foreach ($transactions as $tx) {
        switch ($tx['status']) {
            case 'held': $total_held += $tx['amount']; break;
            case 'released': $total_released += $tx['amount']; break;
            case 'refunded': $total_refunded += $tx['amount']; break;
            case 'disputed': $total_disputed += $tx['amount']; break;
            case 'pending': $total_pending += $tx['amount']; break;
        }
    }

    // Fetch status counts for all transactions (for filter badges)
    $stmt_count = $pdo->prepare("
        SELECT status, COUNT(*) as count 
        FROM escrow_transactions 
        WHERE buyer_id = ? 
        GROUP BY status
    ");
    $stmt_count->execute([$user_id]);
    $status_counts = $stmt_count->fetchAll(PDO::FETCH_KEY_PAIR);

} catch (PDOException $e) {
    error_log("Escrow error: " . $e->getMessage());
    $transactions = [];
    $total_held = 0;
    $total_released = 0;
    $total_refunded = 0;
    $total_disputed = 0;
    $total_pending = 0;
    $status_counts = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>NetHub — Escrow</title>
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

        /* ===== STATS CARDS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: #fff;
            border-radius: var(--radius);
            padding: 16px 18px;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            text-align: center;
        }
        .stat-card .stat-number {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--text-dark);
        }
        .stat-card .stat-label {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        .stat-card .stat-number.held { color: var(--accent); }
        .stat-card .stat-number.released { color: var(--success); }
        .stat-card .stat-number.refunded { color: var(--warning); }
        .stat-card .stat-number.disputed { color: var(--danger); }
        .stat-card .stat-number.pending { color: var(--text-muted); }

        /* ===== FILTER BAR ===== */
        .filter-bar {
            background: #fff;
            border-radius: var(--radius);
            padding: 16px 20px;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            margin-bottom: 20px;
        }
        .filter-bar .search-wrap {
            flex: 1;
            min-width: 180px;
            position: relative;
        }
        .filter-bar .search-wrap i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }
        .filter-bar .search-wrap input {
            width: 100%;
            padding: 9px 12px 9px 36px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            font-size: 0.9rem;
            font-family: var(--font);
            background: var(--bg-light);
            transition: var(--transition);
            outline: none;
        }
        .filter-bar .search-wrap input:focus {
            border-color: var(--secondary);
            background: #fff;
        }
        .filter-bar select {
            padding: 9px 14px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            font-size: 0.9rem;
            font-family: var(--font);
            background: var(--bg-light);
            cursor: pointer;
            outline: none;
        }
        .filter-bar select:focus {
            border-color: var(--secondary);
        }
        .filter-bar .btn-filter {
            padding: 9px 20px;
            border: none;
            border-radius: var(--radius-sm);
            background: var(--secondary);
            color: var(--text-dark);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
        }
        .filter-bar .btn-filter:hover {
            background: var(--secondary-dark);
        }
        .filter-bar .btn-reset {
            padding: 9px 18px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            background: transparent;
            color: var(--text-muted);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
            text-decoration: none;
        }
        .filter-bar .btn-reset:hover {
            border-color: var(--text-muted);
            color: var(--text-dark);
        }

        /* ===== TRANSACTIONS TABLE ===== */
        .table-wrapper {
            background: #fff;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
        }
        .table-wrapper table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        .table-wrapper thead {
            background: var(--bg-light);
        }
        .table-wrapper th {
            text-align: left;
            padding: 14px 18px;
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .table-wrapper td {
            padding: 14px 18px;
            border-top: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .table-wrapper .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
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
        .status-badge.pending {
            background: #f1f5f9;
            color: var(--text-muted);
        }

        .action-btn {
            padding: 4px 12px;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            margin: 2px 4px 2px 0;
        }
        .action-btn.view {
            background: #dbeafe;
            color: #1d4ed8;
        }
        .action-btn.view:hover {
            background: #bfdbfe;
        }
        .action-btn.dispute {
            background: #fee2e2;
            color: #991b1b;
        }
        .action-btn.dispute:hover {
            background: #fecaca;
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }
        .empty-state i {
            font-size: 3rem;
            opacity: 0.3;
            margin-bottom: 12px;
        }
        .empty-state h3 {
            font-size: 1.2rem;
            color: var(--text-dark);
            margin-bottom: 4px;
        }
        .empty-state a {
            color: var(--accent);
            font-weight: 600;
            text-decoration: none;
        }
        .empty-state a:hover {
            text-decoration: underline;
        }

        /* ===== MODAL ===== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal.show {
            display: flex;
        }
        .modal-content {
            background: #fff;
            border-radius: var(--radius);
            padding: 32px;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-hover);
            animation: fadeUp 0.3s ease;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .modal-content .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .modal-content .modal-header h2 {
            font-size: 1.3rem;
            font-weight: 700;
        }
        .modal-content .modal-header .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-muted);
            transition: var(--transition);
        }
        .modal-content .modal-header .close-modal:hover {
            color: var(--text-dark);
        }
        .modal-content .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .modal-content .detail-row:last-child {
            border-bottom: none;
        }
        .modal-content .detail-row .label {
            font-weight: 500;
            color: var(--text-muted);
        }
        .modal-content .detail-row .value {
            font-weight: 600;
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
            .table-wrapper {
                overflow-x: auto;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .filter-bar {
                flex-direction: column;
                align-items: stretch;
            }
            .filter-bar .search-wrap {
                min-width: auto;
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
                <h1>🔐 Escrow</h1>
            </div>
            <div class="date"><?php echo date('l, F j, Y'); ?></div>
        </div>

        <!-- Summary Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number held">$<?php echo number_format($total_held, 2); ?></div>
                <div class="stat-label">Held</div>
            </div>
            <div class="stat-card">
                <div class="stat-number released">$<?php echo number_format($total_released, 2); ?></div>
                <div class="stat-label">Released</div>
            </div>
            <div class="stat-card">
                <div class="stat-number refunded">$<?php echo number_format($total_refunded, 2); ?></div>
                <div class="stat-label">Refunded</div>
            </div>
            <div class="stat-card">
                <div class="stat-number disputed">$<?php echo number_format($total_disputed, 2); ?></div>
                <div class="stat-label">Disputed</div>
            </div>
            <div class="stat-card">
                <div class="stat-number pending">$<?php echo number_format($total_pending, 2); ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" class="filter-bar">
            <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Search by product, seller, or ID..." value="<?php echo htmlspecialchars($search); ?>" />
            </div>
            <select name="status">
                <option value="">All Statuses</option>
                <option value="held" <?php echo $status_filter === 'held' ? 'selected' : ''; ?>>Held</option>
                <option value="released" <?php echo $status_filter === 'released' ? 'selected' : ''; ?>>Released</option>
                <option value="refunded" <?php echo $status_filter === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                <option value="disputed" <?php echo $status_filter === 'disputed' ? 'selected' : ''; ?>>Disputed</option>
                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
            </select>
            <select name="order_by">
                <option value="newest" <?php echo $order_by === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                <option value="oldest" <?php echo $order_by === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                <option value="amount_high" <?php echo $order_by === 'amount_high' ? 'selected' : ''; ?>>Highest Amount</option>
                <option value="amount_low" <?php echo $order_by === 'amount_low' ? 'selected' : ''; ?>>Lowest Amount</option>
            </select>
            <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Apply</button>
            <?php if (!empty($status_filter) || !empty($search) || $order_by !== 'newest'): ?>
            <a href="escrow.php" class="btn-reset"><i class="fas fa-times"></i> Reset</a>
            <?php endif; ?>
        </form>

        <!-- Transactions Table -->
        <?php if (count($transactions) > 0): ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Seller</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $tx): ?>
                    <tr>
                        <td><strong>#<?php echo str_pad($tx['id'], 6, '0', STR_PAD_LEFT); ?></strong></td>
                        <td><?php echo htmlspecialchars($tx['product_name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($tx['seller_name'] ?? 'Unknown'); ?></td>
                        <td>$<?php echo number_format($tx['amount'], 2); ?></td>
                        <td><span class="status-badge <?php echo $tx['status']; ?>"><?php echo ucfirst($tx['status']); ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($tx['created_at'])); ?></td>
                        <td>
                            <a href="#" class="action-btn view" onclick="viewTransaction(<?php echo $tx['id']; ?>, '<?php echo addslashes($tx['product_name'] ?? 'N/A'); ?>', '<?php echo addslashes($tx['seller_name'] ?? 'Unknown'); ?>', '<?php echo $tx['amount']; ?>', '<?php echo $tx['status']; ?>', '<?php echo $tx['created_at']; ?>')">View</a>
                            <?php if ($tx['status'] === 'held'): ?>
                            <a href="#" class="action-btn dispute" onclick="alert('Dispute functionality coming soon.')">Dispute</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-shield-alt"></i>
            <h3>No escrow transactions</h3>
            <p>Your escrow activity will appear here once you make purchases.</p>
        </div>
        <?php endif; ?>

    </main>

    <!-- ===== TRANSACTION DETAILS MODAL ===== -->
    <div class="modal" id="transactionModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>📄 Escrow Transaction Details</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <div id="transactionDetails">
                <div class="detail-row">
                    <span class="label">Transaction ID</span>
                    <span class="value" id="modalTxId">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Product</span>
                    <span class="value" id="modalProduct">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Seller</span>
                    <span class="value" id="modalSeller">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Amount</span>
                    <span class="value" id="modalAmount">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Status</span>
                    <span class="value" id="modalStatus">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Date</span>
                    <span class="value" id="modalDate">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Escrow Protection</span>
                    <span class="value" style="color:var(--success);">Active</span>
                </div>
                <div style="margin-top:16px;padding-top:16px;border-top:1px solid #f1f5f9;background:#f8fafc;padding:12px;border-radius:var(--radius-sm);font-size:0.9rem;color:var(--text-muted);">
                    <i class="fas fa-shield-alt" style="color:var(--secondary);"></i> 
                    Funds are held securely until you confirm receipt of the product.
                </div>
            </div>
        </div>
    </div>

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

            console.log('🔐 Escrow page loaded.');
        });

        // ============================================================
        // Modal Functions
        // ============================================================
        function viewTransaction(id, product, seller, amount, status, date) {
            const modal = document.getElementById('transactionModal');
            document.getElementById('modalTxId').textContent = '#' + String(id).padStart(6, '0');
            document.getElementById('modalProduct').textContent = product || 'N/A';
            document.getElementById('modalSeller').textContent = seller || 'Unknown';
            document.getElementById('modalAmount').textContent = '$' + parseFloat(amount).toFixed(2);
            
            const statusColors = {
                'held': '#1d4ed8',
                'released': '#065f46',
                'refunded': '#b45309',
                'disputed': '#991b1b',
                'pending': '#64748b'
            };
            const statusEl = document.getElementById('modalStatus');
            statusEl.textContent = status.charAt(0).toUpperCase() + status.slice(1);
            statusEl.style.color = statusColors[status] || '#64748b';
            
            document.getElementById('modalDate').textContent = new Date(date).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            const modal = document.getElementById('transactionModal');
            modal.classList.remove('show');
            document.body.style.overflow = '';
        }

        // Close modal on overlay click
        document.addEventListener('click', function(e) {
            const modal = document.getElementById('transactionModal');
            if (e.target === modal) {
                closeModal();
            }
        });

        // Close modal on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>

</body>
</html>