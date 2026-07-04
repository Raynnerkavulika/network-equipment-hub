<?php
// ============================================================
// buyer/cart.php - Shopping Cart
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
// Handle Cart Actions
// ============================================================

$message = '';

// Add to cart
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    if ($quantity < 1) $quantity = 1;

    try {
        // Check if already in cart
        $stmt = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Update quantity
            $new_qty = $existing['quantity'] + $quantity;
            $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$new_qty, $existing['id']]);
        } else {
            // Insert new
            $stmt = $pdo->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $product_id, $quantity]);
        }
        // Redirect to cart page with success message
        header('Location: cart.php?added=1');
        exit();
    } catch (PDOException $e) {
        $message = '<div class="message-box error"><i class="fas fa-exclamation-circle"></i> Error adding to cart.</div>';
    }
}

// Update quantities
if (isset($_POST['update_cart'])) {
    $quantities = $_POST['quantities'] ?? [];
    foreach ($quantities as $item_id => $qty) {
        $qty = (int)$qty;
        if ($qty < 1) {
            // Remove item if quantity is 0
            $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
            $stmt->execute([$item_id, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
            $stmt->execute([$qty, $item_id, $user_id]);
        }
    }
    header('Location: cart.php?updated=1');
    exit();
}

// Remove single item
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $item_id = (int)$_GET['remove'];
    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
    $stmt->execute([$item_id, $user_id]);
    header('Location: cart.php?removed=1');
    exit();
}

// ============================================================
// Fetch Cart Items
// ============================================================
try {
    $stmt = $pdo->prepare("
        SELECT ci.id as cart_id, ci.quantity, p.*, u.name as seller_name
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        JOIN users u ON p.seller_id = u.id
        WHERE ci.user_id = ?
        ORDER BY ci.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll();

    $total_price = 0;
    foreach ($cart_items as $item) {
        $total_price += $item['price'] * $item['quantity'];
    }

} catch (PDOException $e) {
    $cart_items = [];
    $total_price = 0;
}

// Check for status messages
if (isset($_GET['added'])) $message = '<div class="message-box success"><i class="fas fa-check-circle"></i> Item added to cart!</div>';
if (isset($_GET['updated'])) $message = '<div class="message-box success"><i class="fas fa-check-circle"></i> Cart updated!</div>';
if (isset($_GET['removed'])) $message = '<div class="message-box success"><i class="fas fa-check-circle"></i> Item removed from cart.</div>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>NetHub — Shopping Cart</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet" />
    <style>
        /* ===== Same variables & sidebar styles ===== */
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

        /* ===== Include sidebar styles (same as before) ===== */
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

        /* Cart Table */
        .cart-table {
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            overflow: hidden;
            width: 100%;
        }
        .cart-table table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        .cart-table thead {
            background: var(--bg-light);
        }
        .cart-table th {
            text-align: left;
            padding: 14px 18px;
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .cart-table td {
            padding: 14px 18px;
            border-top: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .cart-table .product-info {
            display: flex;
            flex-direction: column;
        }
        .cart-table .product-info .name {
            font-weight: 600;
            color: var(--text-dark);
        }
        .cart-table .product-info .seller {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        .cart-table .qty-input {
            width: 60px;
            padding: 6px 8px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-sm);
            font-size: 0.9rem;
            font-family: var(--font);
            text-align: center;
        }
        .cart-table .qty-input:focus {
            border-color: var(--secondary);
            outline: none;
        }
        .cart-table .remove-link {
            color: var(--danger);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
            transition: var(--transition);
        }
        .cart-table .remove-link:hover {
            text-decoration: underline;
        }

        .cart-summary {
            margin-top: 24px;
            padding: 20px 24px;
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        .cart-summary .total {
            font-size: 1.4rem;
            font-weight: 800;
        }
        .cart-summary .total span {
            color: var(--secondary);
        }
        .cart-summary .btn-checkout {
            padding: 12px 32px;
            border: none;
            border-radius: var(--radius-sm);
            background: var(--secondary);
            color: var(--text-dark);
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .cart-summary .btn-checkout:hover {
            background: var(--secondary-dark);
        }
        .cart-summary .btn-checkout:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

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
            .cart-table {
                overflow-x: auto;
            }
            .cart-summary {
                flex-direction: column;
                align-items: stretch;
                text-align: center;
            }
        }
    </style>
</head>
<body>

    <!-- ===== INCLUDE SIDEBAR ===== -->
    <?php include 'sidebar.php'; ?>

    <!-- ===== MAIN CONTENT ===== -->
    <main class="main-content">

        <div class="page-header">
            <div style="display:flex;align-items:center;gap:12px;">
                <button class="hamburger" id="hamburger">
                    <span></span><span></span><span></span>
                </button>
                <h1>🛒 Shopping Cart</h1>
            </div>
            <div class="date"><?php echo date('l, F j, Y'); ?></div>
        </div>

        <?php echo $message; ?>

        <?php if (count($cart_items) > 0): ?>
        <form method="POST" action="cart.php">
            <div class="cart-table">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                        <tr>
                            <td>
                                <div class="product-info">
                                    <span class="name"><?php echo htmlspecialchars($item['name']); ?></span>
                                    <span class="seller">by <?php echo htmlspecialchars($item['seller_name']); ?></span>
                                </div>
                            </td>
                            <td>$<?php echo number_format($item['price'], 2); ?></td>
                            <td>
                                <input type="number" name="quantities[<?php echo $item['cart_id']; ?>]" value="<?php echo $item['quantity']; ?>" min="0" max="99" class="qty-input" />
                            </td>
                            <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                            <td>
                                <a href="cart.php?remove=<?php echo $item['cart_id']; ?>" class="remove-link" onclick="return confirm('Remove this item?')"><i class="fas fa-trash-alt"></i> Remove</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div style="margin-top:16px;display:flex;gap:12px;flex-wrap:wrap;">
                <button type="submit" name="update_cart" class="btn-filter" style="background:var(--accent);color:#fff;border:none;padding:10px 24px;border-radius:var(--radius-sm);font-weight:600;cursor:pointer;font-family:var(--font);">
                    <i class="fas fa-sync-alt"></i> Update Cart
                </button>
                <a href="marketplace.php" class="btn-reset" style="padding:10px 24px;border:2px solid #e2e8f0;border-radius:var(--radius-sm);background:transparent;color:var(--text-muted);font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:8px;">
                    <i class="fas fa-arrow-left"></i> Continue Shopping
                </a>
            </div>
        </form>

        <div class="cart-summary">
            <div>
                <strong>Total Items:</strong> <?php echo count($cart_items); ?>
            </div>
            <div class="total">
                Total: <span>$<?php echo number_format($total_price, 2); ?></span>
            </div>
            <a href="checkout.php" class="btn-checkout">
                <i class="fas fa-lock"></i> Proceed to Checkout
            </a>
        </div>

        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-shopping-cart"></i>
            <h3>Your cart is empty</h3>
            <p>Browse the <a href="marketplace.php">Marketplace</a> to add items to your cart.</p>
        </div>
        <?php endif; ?>

    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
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
        });
    </script>
</body>
</html>