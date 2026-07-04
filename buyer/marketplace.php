<?php
// ============================================================
// buyer/marketplace.php - Browse All Products with Add to Cart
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
// Handle filters
// ============================================================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';

// ============================================================
// Fetch products
// ============================================================
try {
    $sql = "SELECT p.*, u.name as seller_name 
            FROM products p
            JOIN users u ON p.seller_id = u.id
            WHERE p.status = 'active'";
    $params = [];

    if (!empty($search)) {
        $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if (!empty($category)) {
        $sql .= " AND p.category = ?";
        $params[] = $category;
    }

    $sql .= " ORDER BY p.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    // Fetch all categories for filter dropdown
    $stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE status = 'active' AND category IS NOT NULL ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    error_log("Marketplace error: " . $e->getMessage());
    $products = [];
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>NetHub — Marketplace</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet" />
    <style>
        /* ===== Same variables & sidebar styles as dashboard ===== */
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

        /* ===== Include sidebar styles (same as dashboard) ===== */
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

        /* ===== FILTER BAR ===== */
        .filter-bar {
            background: #fff;
            border-radius: var(--radius);
            padding: 16px 20px;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            align-items: center;
            margin-bottom: 28px;
        }
        .filter-bar .search-wrap {
            flex: 1;
            min-width: 200px;
            position: relative;
        }
        .filter-bar .search-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }
        .filter-bar .search-wrap input {
            width: 100%;
            padding: 10px 14px 10px 40px;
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
            padding: 10px 16px;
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
            padding: 10px 24px;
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
            padding: 10px 20px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            background: transparent;
            color: var(--text-muted);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
        }
        .filter-bar .btn-reset:hover {
            border-color: var(--text-muted);
            color: var(--text-dark);
        }

        /* ===== PRODUCT GRID ===== */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 24px;
        }
        .product-card {
            background: #fff;
            border-radius: var(--radius);
            border: 1px solid #f1f5f9;
            box-shadow: var(--shadow);
            padding: 20px 18px 18px;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
        }
        .product-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
        }
        .product-card .product-icon {
            font-size: 2.6rem;
            color: var(--secondary);
            margin-bottom: 8px;
        }
        .product-card h3 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 4px;
            color: var(--text-dark);
        }
        .product-card .product-meta {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-bottom: 4px;
        }
        .product-card .product-meta .seller {
            font-weight: 500;
            color: var(--text-dark);
        }
        .product-card .product-condition {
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
        .product-card .product-condition.new {
            background: #d1fae5;
            color: #065f46;
        }
        .product-card .product-condition.like-new {
            background: #dbeafe;
            color: #1d4ed8;
        }
        .product-card .product-condition.used {
            background: #fef3c7;
            color: #b45309;
        }
        .product-card .product-condition.refurbished {
            background: #fce4ec;
            color: #991b1b;
        }
        .product-card .product-price {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--text-dark);
            margin: 8px 0 12px;
        }
        .product-card .product-price small {
            font-size: 0.8rem;
            font-weight: 400;
            color: var(--text-muted);
        }
        .product-card .product-actions {
            display: flex;
            gap: 10px;
            margin-top: auto;
        }
        .product-card .product-actions form {
            flex: 1;
            display: inline;
        }
        .product-card .product-actions .btn-add-cart {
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
        .product-card .product-actions .btn-add-cart:hover {
            background: var(--secondary-dark);
        }
        .product-card .product-actions .btn-add-cart:disabled {
            background: #e2e8f0;
            color: var(--text-muted);
            cursor: not-allowed;
        }
        .product-card .product-actions .btn-wishlist {
            padding: 10px 14px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            background: transparent;
            color: var(--text-muted);
            cursor: pointer;
            transition: var(--transition);
            flex-shrink: 0;
        }
        .product-card .product-actions .btn-wishlist:hover {
            border-color: var(--secondary);
            color: var(--secondary);
        }
        .product-card .product-actions .btn-wishlist.active {
            background: #fef3c7;
            border-color: var(--secondary);
            color: var(--secondary);
        }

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
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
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
                <h1>🛒 Marketplace</h1>
            </div>
            <div class="date"><?php echo date('l, F j, Y'); ?></div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" class="filter-bar">
            <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>" />
            </div>
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($category === $cat) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars(ucfirst($cat)); ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Filter</button>
            <?php if (!empty($search) || !empty($category)): ?>
            <a href="marketplace.php" class="btn-reset"><i class="fas fa-times"></i> Reset</a>
            <?php endif; ?>
        </form>

        <!-- Product Grid -->
        <div class="product-grid">
            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-icon">
                        <i class="fas fa-microchip"></i>
                    </div>
                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                    <div class="product-meta">
                        by <span class="seller"><?php echo htmlspecialchars($product['seller_name']); ?></span>
                    </div>
                    <span class="product-condition <?php echo $product['product_condition'] ?? 'new'; ?>">
                        <?php echo ucfirst($product['product_condition'] ?? 'New'); ?>
                    </span>
                    <div class="product-price">
                        $<?php echo number_format($product['price'], 2); ?>
                        <small><?php echo $product['quantity'] > 0 ? 'In Stock' : 'Out of Stock'; ?></small>
                    </div>
                    <div class="product-actions">
                        <form method="POST" action="cart.php?action=add">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>" />
                            <input type="hidden" name="quantity" value="1" />
                            <button type="submit" class="btn-add-cart" <?php echo $product['quantity'] <= 0 ? 'disabled' : ''; ?>>
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>
                        </form>
                        <button class="btn-wishlist" data-product="<?php echo $product['id']; ?>">
                            <i class="far fa-heart"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>No products found</h3>
                    <p>Try adjusting your search or filters, or check back later for new listings.</p>
                </div>
            <?php endif; ?>
        </div>

    </main>

    <!-- ===== JAVASCRIPT ===== -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Hamburger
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

            // Wishlist toggle (placeholder)
            document.querySelectorAll('.btn-wishlist').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const icon = this.querySelector('i');
                    icon.classList.toggle('far');
                    icon.classList.toggle('fas');
                    this.classList.toggle('active');
                    if (icon.classList.contains('fas')) {
                        alert('Added to wishlist! (placeholder)');
                    } else {
                        alert('Removed from wishlist. (placeholder)');
                    }
                });
            });

            console.log('🛒 Marketplace loaded with Add to Cart.');
        });
    </script>

</body>
</html>