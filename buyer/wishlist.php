<?php
// ============================================================
// buyer/wishlist.php - Wishlist Management for Buyers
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
// Handle Actions (Remove, Add to Cart)
// ============================================================
$message = '';
$message_type = '';

// Remove from wishlist
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $product_id = (int)$_GET['remove'];
    try {
        $stmt = $pdo->prepare("DELETE FROM wishlist WHERE buyer_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        if ($stmt->rowCount() > 0) {
            $message = 'Item removed from wishlist successfully.';
            $message_type = 'success';
        } else {
            $message = 'Item not found in your wishlist.';
            $message_type = 'error';
        }
    } catch (PDOException $e) {
        $message = 'Error removing item from wishlist.';
        $message_type = 'error';
    }
}

// Add to cart from wishlist (via POST to cart.php)
// We'll handle this with a form submission to cart.php?action=add
// But we can also directly process here with a POST to same page
if (isset($_POST['add_to_cart']) && isset($_POST['product_id'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)($_POST['quantity'] ?? 1);
    
    // Check if product is in stock
    try {
        $stmt = $pdo->prepare("SELECT quantity FROM products WHERE id = ? AND status = 'active'");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        if (!$product || $product['quantity'] <= 0) {
            $message = 'Product is out of stock.';
            $message_type = 'error';
        } else {
            // Check if already in cart
            $stmt = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$user_id, $product_id]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                $new_qty = $existing['quantity'] + $quantity;
                $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$new_qty, $existing['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $stmt->execute([$user_id, $product_id, $quantity]);
            }
            $message = 'Product added to cart successfully!';
            $message_type = 'success';
        }
    } catch (PDOException $e) {
        $message = 'Error adding to cart.';
        $message_type = 'error';
    }
}

// ============================================================
// Fetch Wishlist Items
// ============================================================
try {
    $sql = "SELECT w.*, p.name as product_name, p.price, p.product_condition, 
                   p.quantity as stock, p.description, u.name as seller_name,
                   p.category, p.created_at as product_created
            FROM wishlist w
            JOIN products p ON w.product_id = p.id
            JOIN users u ON p.seller_id = u.id
            WHERE w.buyer_id = ?
            ORDER BY w.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $wishlist_items = $stmt->fetchAll();

    // Calculate total items and total value
    $total_items = count($wishlist_items);
    $total_value = 0;
    foreach ($wishlist_items as $item) {
        $total_value += $item['price'];
    }

} catch (PDOException $e) {
    error_log("Wishlist error: " . $e->getMessage());
    $wishlist_items = [];
    $total_items = 0;
    $total_value = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>NetHub — Wishlist</title>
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

        /* ===== WISHLIST GRID ===== */
        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 24px;
        }
        .wishlist-item {
            background: #fff;
            border-radius: var(--radius);
            border: 1px solid #f1f5f9;
            box-shadow: var(--shadow);
            padding: 20px 18px 18px;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            position: relative;
        }
        .wishlist-item:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
        }
        .wishlist-item .product-icon {
            font-size: 2.6rem;
            color: var(--secondary);
            margin-bottom: 8px;
        }
        .wishlist-item .product-category {
            font-size: 0.7rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        .wishlist-item h3 {
            font-size: 1rem;
            font-weight: 700;
            margin: 4px 0;
            color: var(--text-dark);
        }
        .wishlist-item .product-meta {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-bottom: 4px;
        }
        .wishlist-item .product-meta .seller {
            font-weight: 500;
            color: var(--text-dark);
        }
        .wishlist-item .product-condition {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 50px;
            font-size: 0.65rem;
            font-weight: 600;
            text-transform: uppercase;
            background: var(--bg-light);
            color: var(--text-muted);
            margin-bottom: 8px;
        }
        .wishlist-item .product-condition.new {
            background: #d1fae5;
            color: #065f46;
        }
        .wishlist-item .product-condition.like-new {
            background: #dbeafe;
            color: #1d4ed8;
        }
        .wishlist-item .product-condition.used {
            background: #fef3c7;
            color: #b45309;
        }
        .wishlist-item .product-condition.refurbished {
            background: #fce4ec;
            color: #991b1b;
        }
        .wishlist-item .product-price {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--text-dark);
            margin: 8px 0 12px;
        }
        .wishlist-item .product-price small {
            font-size: 0.8rem;
            font-weight: 400;
            color: var(--text-muted);
        }
        .wishlist-item .product-actions {
            display: flex;
            gap: 10px;
            margin-top: auto;
            flex-wrap: wrap;
        }
        .wishlist-item .product-actions form {
            flex: 1;
            min-width: 120px;
        }
        .wishlist-item .product-actions .btn-add-cart {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: var(--radius-sm);
            background: var(--secondary);
            color: var(--text-dark);
            font-weight: 700;
            font-size: 0.85rem;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
            text-align: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .wishlist-item .product-actions .btn-add-cart:hover {
            background: var(--secondary-dark);
        }
        .wishlist-item .product-actions .btn-add-cart:disabled {
            background: #e2e8f0;
            color: var(--text-muted);
            cursor: not-allowed;
        }
        .wishlist-item .product-actions .btn-remove {
            padding: 10px 14px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            background: transparent;
            color: var(--text-muted);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            font-size: 0.85rem;
            font-family: var(--font);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .wishlist-item .product-actions .btn-remove:hover {
            border-color: var(--danger);
            color: var(--danger);
            background: #fef2f2;
        }
        .wishlist-item .product-actions .btn-view {
            padding: 10px 14px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            background: transparent;
            color: var(--text-muted);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            font-size: 0.85rem;
            font-family: var(--font);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .wishlist-item .product-actions .btn-view:hover {
            border-color: var(--accent);
            color: var(--accent);
            background: #eff6ff;
        }

        .wishlist-item .added-date {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-top: 8px;
            border-top: 1px solid #f1f5f9;
            padding-top: 8px;
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            grid-column: 1 / -1;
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
            .wishlist-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .wishlist-item .product-actions {
                flex-direction: column;
            }
            .wishlist-item .product-actions form {
                min-width: auto;
            }
        }

        @media (max-width: 480px) {
            .wishlist-grid {
                grid-template-columns: 1fr;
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
                <h1>❤️ Wishlist</h1>
            </div>
            <div class="date"><?php echo date('l, F j, Y'); ?></div>
        </div>

        <!-- Display Messages -->
        <?php if (!empty($message)): ?>
        <div class="message-box <?php echo $message_type; ?>">
            <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_items; ?></div>
                <div class="stat-label">Total Items</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">$<?php echo number_format($total_value, 0); ?></div>
                <div class="stat-label">Total Value</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($wishlist_items, function($item) { return $item['stock'] > 0; })); ?></div>
                <div class="stat-label">In Stock</div>
            </div>
        </div>

        <!-- Wishlist Grid -->
        <div class="wishlist-grid">
            <?php if (count($wishlist_items) > 0): ?>
                <?php foreach ($wishlist_items as $item): ?>
                <div class="wishlist-item">
                    <div class="product-icon">
                        <i class="fas fa-microchip"></i>
                    </div>
                    <div class="product-category"><?php echo htmlspecialchars($item['category'] ?? 'Uncategorized'); ?></div>
                    <h3><?php echo htmlspecialchars($item['product_name']); ?></h3>
                    <div class="product-meta">
                        by <span class="seller"><?php echo htmlspecialchars($item['seller_name']); ?></span>
                    </div>
                    <span class="product-condition <?php echo $item['product_condition'] ?? 'new'; ?>">
                        <?php echo ucfirst($item['product_condition'] ?? 'New'); ?>
                    </span>
                    <div class="product-price">
                        $<?php echo number_format($item['price'], 2); ?>
                        <small><?php echo $item['stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?></small>
                    </div>
                    <div class="product-actions">
                        <form method="POST" action="">
                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>" />
                            <input type="hidden" name="quantity" value="1" />
                            <button type="submit" name="add_to_cart" class="btn-add-cart" <?php echo $item['stock'] <= 0 ? 'disabled' : ''; ?>>
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>
                        </form>
                        <a href="product-details.php?id=<?php echo $item['product_id']; ?>" class="btn-view">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="?remove=<?php echo $item['product_id']; ?>" class="btn-remove" onclick="return confirm('Remove this item from your wishlist?')">
                            <i class="fas fa-trash-alt"></i>
                        </a>
                    </div>
                    <div class="added-date">Added <?php echo time_elapsed_string($item['created_at']); ?></div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-heart"></i>
                    <h3>Your wishlist is empty</h3>
                    <p>Browse the <a href="marketplace.php">Marketplace</a> and save your favorite items.</p>
                </div>
            <?php endif; ?>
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

            console.log('❤️ Wishlist page loaded.');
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