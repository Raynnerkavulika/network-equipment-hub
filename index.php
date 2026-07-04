<?php
// ============================================================
// index.php - Public Landing Page (No Login Required)
// ============================================================

// Start session to check login status
session_start();

// Include database configuration
require_once 'config/database.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $_SESSION['user_name'] ?? 'Guest';
$user_role = $_SESSION['role'] ?? '';

// ============================================================
// Handle Filters & Search from GET
// ============================================================
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'newest';

// ============================================================
// Fetch Products from Database
// ============================================================
try {
    $sql = "SELECT p.*, u.name as seller_name 
            FROM products p
            JOIN users u ON p.seller_id = u.id
            WHERE p.status = 'active'";
    $params = [];

    if (!empty($category_filter)) {
        $sql .= " AND p.category = ?";
        $params[] = $category_filter;
    }

    if (!empty($search_query)) {
        $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search_query%";
        $params[] = "%$search_query%";
    }

    // Sorting
    switch ($sort) {
        case 'price_low':
            $sql .= " ORDER BY p.price ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY p.price DESC";
            break;
        case 'rating':
            $sql .= " ORDER BY p.rating DESC";
            break;
        default: // newest
            $sql .= " ORDER BY p.created_at DESC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    // Fetch all categories for filter dropdown
    $stmt_cat = $pdo->query("SELECT DISTINCT category FROM products WHERE status = 'active' AND category IS NOT NULL ORDER BY category");
    $categories = $stmt_cat->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    error_log("Landing page error: " . $e->getMessage());
    $products = [];
    $categories = [];
}

// ============================================================
// Get cart count (only for logged-in users)
// ============================================================
$cart_count = 0;
if ($is_logged_in) {
    try {
        $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart_items WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $cart_count = (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        $cart_count = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>NetHub - All Networking Equipment</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet" />
    <style>
        /* ===== CSS VARIABLES - GREEN THEME ===== */
        :root {
            --primary: #ffffff;
            --primary-light: #f8fafc;
            --secondary: #00b894;
            --secondary-dark: #008a6e;
            --accent: #00a67e;
            --accent-light: #66d4b0;
            --text-light: #1e293b;
            --text-muted: #64748b;
            --text-dark: #0a1628;
            --bg-light: #f1f5f9;
            --bg-card: #ffffff;
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 16px 48px rgba(0, 0, 0, 0.12);
            --radius: 16px;
            --radius-sm: 8px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --font: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        /* ===== RESET & BASE ===== */
        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: var(--font);
            background: var(--bg-light);
            color: var(--text-dark);
            line-height: 1.6;
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
        }
        ul {
            list-style: none;
        }
        img {
            max-width: 100%;
            display: block;
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
        }

        /* ===== BUTTONS ===== */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 28px;
            border: none;
            border-radius: var(--radius-sm);
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
        }

        .btn-primary {
            background: var(--secondary);
            color: #fff;
        }
        .btn-primary:hover {
            background: var(--secondary-dark);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 184, 148, 0.4);
        }

        .btn-outline {
            background: transparent;
            color: var(--text-dark);
            border: 2px solid #cbd5e1;
        }
        .btn-outline:hover {
            background: rgba(0, 184, 148, 0.08);
            border-color: var(--secondary);
            color: var(--secondary);
        }

        .btn-accent {
            background: var(--accent);
            color: #fff;
        }
        .btn-accent:hover {
            background: #008a6e;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 166, 126, 0.35);
        }

        /* ===== HEADER ===== */
        .header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid #e2e8f0;
            transition: var(--transition);
        }

        .header.scrolled {
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.06);
        }

        .navbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 72px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--text-dark);
            flex-shrink: 0;
        }
        .logo i {
            color: var(--secondary);
            font-size: 1.8rem;
        }
        .logo span {
            color: var(--secondary);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 32px;
        }
        .nav-links a {
            color: var(--text-muted);
            font-weight: 500;
            font-size: 0.9rem;
            transition: var(--transition);
            position: relative;
        }
        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: -4px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--secondary);
            transition: var(--transition);
        }
        .nav-links a:hover {
            color: var(--text-dark);
        }
        .nav-links a:hover::after {
            width: 100%;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .search-toggle,
        .cart-toggle,
        .user-toggle {
            background: rgba(0, 0, 0, 0.04);
            border: none;
            color: var(--text-muted);
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
        }
        .search-toggle:hover,
        .cart-toggle:hover,
        .user-toggle:hover {
            background: rgba(0, 184, 148, 0.08);
            color: var(--secondary);
        }

        .cart-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            background: var(--secondary);
            color: #fff;
            font-size: 0.65rem;
            font-weight: 700;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        /* ===== USER DROPDOWN ===== */
        .user-dropdown {
            position: relative;
            display: inline-block;
        }

        .user-dropdown .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 48px;
            background: #fff;
            min-width: 180px;
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-hover);
            border: 1px solid #e2e8f0;
            padding: 8px 0;
            z-index: 1001;
        }

        .user-dropdown .dropdown-menu.show {
            display: block;
        }

        .user-dropdown .dropdown-menu a,
        .user-dropdown .dropdown-menu .dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            color: var(--text-dark);
            font-size: 0.9rem;
            font-weight: 500;
            transition: var(--transition);
            text-decoration: none;
            cursor: pointer;
        }
        .user-dropdown .dropdown-menu a:hover,
        .user-dropdown .dropdown-menu .dropdown-item:hover {
            background: rgba(0, 184, 148, 0.06);
            color: var(--secondary);
        }
        .user-dropdown .dropdown-menu .divider {
            height: 1px;
            background: #e2e8f0;
            margin: 4px 12px;
        }
        .user-dropdown .dropdown-menu .user-info {
            padding: 8px 16px;
            font-weight: 600;
            color: var(--text-dark);
            border-bottom: 1px solid #f1f5f9;
            margin-bottom: 4px;
        }
        .user-dropdown .dropdown-menu .user-info small {
            display: block;
            font-weight: 400;
            color: var(--text-muted);
            font-size: 0.8rem;
        }

        .hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 6px;
        }
        .hamburger span {
            display: block;
            width: 26px;
            height: 2.5px;
            background: var(--text-dark);
            border-radius: 4px;
            transition: var(--transition);
        }

        /* ===== SEARCH BAR ===== */
        .search-bar {
            background: var(--primary-light);
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
            display: none;
        }
        .search-bar.active {
            display: block;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .search-bar .container {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .search-bar input {
            flex: 1;
            padding: 12px 18px;
            border: none;
            border-radius: var(--radius-sm);
            background: #fff;
            color: var(--text-dark);
            font-size: 1rem;
            font-family: var(--font);
            outline: none;
            transition: var(--transition);
            border: 1px solid #e2e8f0;
        }
        .search-bar input::placeholder {
            color: var(--text-muted);
        }
        .search-bar input:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(0, 184, 148, 0.2);
        }
        .search-bar button {
            background: var(--secondary);
            border: none;
            color: #fff;
            padding: 12px 24px;
            border-radius: var(--radius-sm);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
        }
        .search-bar button:hover {
            background: var(--secondary-dark);
        }

        /* ===== HERO - GREEN GRADIENT ===== */
        .hero {
            padding: 140px 0 80px;
            background: linear-gradient(135deg, #00b894 0%, #00a67e 100%);
            position: relative;
            overflow: hidden;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 70%;
            height: 150%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            pointer-events: none;
        }

        .hero::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 120px;
            background: linear-gradient(to top, var(--bg-light), transparent);
            pointer-events: none;
        }

        .hero .container {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
        }

        .hero-content h1 {
            font-size: 3.8rem;
            font-weight: 900;
            color: #fff;
            line-height: 1.1;
            margin-bottom: 20px;
        }
        .hero-content h1 .highlight {
            color: #fff;
            position: relative;
            text-shadow: 0 0 20px rgba(255,255,255,0.3);
        }
        .hero-content h1 .highlight::after {
            content: '';
            position: absolute;
            bottom: 4px;
            left: 0;
            right: 0;
            height: 6px;
            background: rgba(255,255,255,0.4);
            border-radius: 4px;
        }

        .hero-content p {
            font-size: 1.2rem;
            color: rgba(255,255,255,0.85);
            max-width: 520px;
            margin-bottom: 32px;
            line-height: 1.8;
        }

        .hero-buttons {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }

        .hero-stats {
            display: flex;
            gap: 48px;
            margin-top: 48px;
            padding-top: 32px;
            border-top: 1px solid rgba(255,255,255,0.2);
        }
        .hero-stats .stat h3 {
            font-size: 2rem;
            font-weight: 800;
            color: #fff;
        }
        .hero-stats .stat h3 span {
            color: #fff;
        }
        .hero-stats .stat p {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.75);
        }

        .hero-visual {
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }

        .hero-image-container {
            background: rgba(255, 255, 255, 0.12);
            border-radius: var(--radius);
            padding: 40px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            width: 100%;
            max-width: 500px;
            position: relative;
            box-shadow: 0 16px 48px rgba(0,0,0,0.1);
        }

        .hero-image-container .icon-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            justify-items: center;
        }
        .hero-image-container .icon-grid .icon-item {
            background: rgba(255, 255, 255, 0.08);
            border-radius: var(--radius-sm);
            padding: 16px 8px;
            text-align: center;
            transition: var(--transition);
            border: 1px solid transparent;
            width: 100%;
        }
        .hero-image-container .icon-grid .icon-item:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.4);
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
        }
        .hero-image-container .icon-grid .icon-item i {
            font-size: 2rem;
            color: #fff;
            margin-bottom: 6px;
        }
        .hero-image-container .icon-grid .icon-item span {
            display: block;
            font-size: 0.7rem;
            color: rgba(255,255,255,0.8);
            font-weight: 500;
        }

        .floating-badge {
            position: absolute;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 50px;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.8rem;
            color: var(--text-dark);
            animation: float 3s ease-in-out infinite;
            box-shadow: var(--shadow);
        }
        .floating-badge i {
            color: var(--secondary);
            font-size: 1rem;
        }
        .floating-badge.badge-1 {
            top: -10px;
            right: -20px;
        }
        .floating-badge.badge-2 {
            bottom: 20px;
            left: -30px;
            animation-delay: 1.5s;
        }

        @keyframes float {
            0%,
            100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-10px);
            }
        }

        /* ===== SECTION TITLES ===== */
        .section-title {
            text-align: center;
            margin-bottom: 48px;
        }
        .section-title h2 {
            font-size: 2.4rem;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 8px;
        }
        .section-title p {
            color: var(--text-muted);
            font-size: 1.05rem;
        }
        .section-title .accent-line {
            width: 60px;
            height: 4px;
            background: var(--secondary);
            border-radius: 4px;
            margin: 12px auto 0;
        }

        /* ===== CATEGORIES ===== */
        .categories {
            padding: 80px 0;
            background: #fff;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 20px;
        }

        .category-card {
            background: var(--bg-light);
            border-radius: var(--radius);
            padding: 24px 12px;
            text-align: center;
            transition: var(--transition);
            cursor: pointer;
            border: 2px solid transparent;
        }
        .category-card:hover {
            border-color: var(--secondary);
            transform: translateY(-6px);
            box-shadow: var(--shadow);
        }
        .category-card .icon-wrap {
            width: 56px;
            height: 56px;
            background: rgba(0, 184, 148, 0.12);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 1.4rem;
            color: var(--secondary);
            transition: var(--transition);
        }
        .category-card:hover .icon-wrap {
            background: var(--secondary);
            color: #fff;
            transform: scale(1.1);
        }
        .category-card h4 {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--text-dark);
        }
        .category-card p {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        /* ===== PRODUCTS ===== */
        .products {
            padding: 80px 0;
            background: var(--bg-light);
        }

        .products-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 32px;
            background: #fff;
            padding: 16px 24px;
            border-radius: var(--radius);
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
        }

        .products-toolbar .filter-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .products-toolbar .filter-group a {
            padding: 6px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 50px;
            background: transparent;
            font-weight: 500;
            font-size: 0.8rem;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
            color: var(--text-dark);
            white-space: nowrap;
            text-decoration: none;
        }
        .products-toolbar .filter-group a.active,
        .products-toolbar .filter-group a:hover {
            border-color: var(--secondary);
            background: var(--secondary);
            color: #fff;
        }

        .products-toolbar .sort-select {
            padding: 8px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 50px;
            background: transparent;
            font-family: var(--font);
            font-weight: 500;
            font-size: 0.85rem;
            cursor: pointer;
            outline: none;
            color: var(--text-dark);
        }
        .products-toolbar .sort-select:focus {
            border-color: var(--secondary);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 24px;
        }

        .product-card {
            background: #fff;
            border-radius: var(--radius);
            overflow: hidden;
            transition: var(--transition);
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            border: 1px solid #f1f5f9;
            position: relative;
        }
        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
        }

        .product-card .product-image {
            height: 180px;
            background: linear-gradient(135deg, #e2f0ed 0%, #c8e8e0 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.6rem;
            color: var(--text-dark);
            position: relative;
        }

        .product-card .product-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: var(--secondary);
            color: #fff;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 4px 14px;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .product-card .product-badge.sale {
            background: #ef4444;
            color: #fff;
        }
        .product-card .product-badge.new {
            background: var(--accent);
            color: #fff;
        }

        .product-card .product-wishlist {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(255, 255, 255, 0.9);
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            color: #94a3b8;
            font-size: 1rem;
        }
        .product-card .product-wishlist:hover {
            background: #fff;
            color: #ef4444;
            transform: scale(1.1);
        }

        .product-card .product-info {
            padding: 16px 18px 18px;
        }
        .product-card .product-info .product-category {
            font-size: 0.65rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        .product-card .product-info h3 {
            font-size: 0.95rem;
            font-weight: 600;
            margin: 4px 0 4px;
            color: var(--text-dark);
            line-height: 1.3;
        }
        .product-card .product-info .product-rating {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        .product-card .product-info .product-rating .stars {
            color: var(--secondary);
        }

        .product-card .product-info .product-price {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 10px;
        }
        .product-card .product-info .product-price .current {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--text-dark);
        }
        .product-card .product-info .product-price .original {
            font-size: 0.85rem;
            color: var(--text-muted);
            text-decoration: line-through;
        }

        .product-card .product-info .add-to-cart-btn {
            width: 100%;
            margin-top: 12px;
            padding: 10px;
            border: none;
            border-radius: var(--radius-sm);
            background: var(--secondary);
            color: #fff;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .product-card .product-info .add-to-cart-btn:hover {
            background: var(--secondary-dark);
        }
        .product-card .product-info .add-to-cart-btn:disabled {
            background: #e2e8f0;
            color: var(--text-muted);
            cursor: not-allowed;
        }

        /* ===== DEALS - GREEN ACCENT ===== */
        .deals {
            padding: 60px 0;
            background: linear-gradient(135deg, #e6f7f3 0%, #c8f0e8 100%);
            position: relative;
            overflow: hidden;
            border-top: 1px solid rgba(0,184,148,0.1);
            border-bottom: 1px solid rgba(0,184,148,0.1);
        }
        .deals::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 50%;
            height: 200%;
            background: radial-gradient(circle, rgba(0,184,148,0.05) 0%, transparent 70%);
        }

        .deals .container {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 48px;
            align-items: center;
        }

        .deals-content h2 {
            font-size: 2.6rem;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1.2;
        }
        .deals-content h2 span {
            color: var(--secondary);
        }
        .deals-content p {
            color: var(--text-muted);
            font-size: 1.05rem;
            margin: 16px 0 24px;
            max-width: 440px;
        }

        .deals-timer {
            display: flex;
            gap: 16px;
        }
        .deals-timer .time-block {
            background: #fff;
            border-radius: var(--radius-sm);
            padding: 12px 18px;
            text-align: center;
            min-width: 64px;
            border: 1px solid rgba(0,184,148,0.2);
            box-shadow: var(--shadow);
        }
        .deals-timer .time-block .num {
            font-size: 2rem;
            font-weight: 800;
            color: var(--secondary);
            display: block;
            line-height: 1;
        }
        .deals-timer .time-block .label {
            font-size: 0.7rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .deals-image {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .deals-image .deal-box {
            background: #fff;
            border-radius: var(--radius);
            padding: 40px;
            border: 1px solid rgba(0,184,148,0.15);
            text-align: center;
            width: 100%;
            max-width: 400px;
            box-shadow: var(--shadow);
        }
        .deals-image .deal-box i {
            font-size: 4rem;
            color: var(--secondary);
            margin-bottom: 16px;
        }
        .deals-image .deal-box h3 {
            color: var(--text-dark);
            font-size: 1.5rem;
            font-weight: 700;
        }
        .deals-image .deal-box p {
            color: var(--text-muted);
            margin: 8px 0 16px;
        }

        /* ===== TESTIMONIALS ===== */
        .testimonials {
            padding: 80px 0;
            background: #fff;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 28px;
        }

        .testimonial-card {
            background: var(--bg-light);
            border-radius: var(--radius);
            padding: 32px;
            transition: var(--transition);
            border: 1px solid transparent;
        }
        .testimonial-card:hover {
            border-color: var(--secondary);
            transform: translateY(-4px);
            box-shadow: var(--shadow);
        }

        .testimonial-card .stars {
            color: var(--secondary);
            font-size: 0.9rem;
            margin-bottom: 12px;
        }
        .testimonial-card blockquote {
            font-size: 0.95rem;
            line-height: 1.7;
            color: var(--text-dark);
            margin-bottom: 16px;
            font-style: italic;
        }
        .testimonial-card .author {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .testimonial-card .author .avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary), var(--secondary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 1.1rem;
        }
        .testimonial-card .author .info h4 {
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--text-dark);
        }
        .testimonial-card .author .info p {
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        /* ===== NEWSLETTER ===== */
        .newsletter {
            padding: 80px 0;
            background: var(--bg-light);
        }

        .newsletter-wrapper {
            background: var(--text-dark);
            border-radius: var(--radius);
            padding: 60px 48px;
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 48px;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        .newsletter-wrapper::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -10%;
            width: 40%;
            height: 160%;
            background: radial-gradient(circle, rgba(0,184,148,0.08) 0%, transparent 70%);
        }

        .newsletter-content h2 {
            color: #fff;
            font-size: 2rem;
            font-weight: 800;
        }
        .newsletter-content p {
            color: var(--text-muted);
            margin-top: 8px;
        }

        .newsletter-form {
            display: flex;
            gap: 12px;
            position: relative;
            z-index: 1;
        }
        .newsletter-form input {
            flex: 1;
            padding: 14px 20px;
            border: none;
            border-radius: var(--radius-sm);
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            font-size: 1rem;
            font-family: var(--font);
            outline: none;
            transition: var(--transition);
        }
        .newsletter-form input::placeholder {
            color: var(--text-muted);
        }
        .newsletter-form input:focus {
            background: rgba(255, 255, 255, 0.12);
            box-shadow: 0 0 0 2px var(--secondary);
        }
        .newsletter-form button {
            padding: 14px 32px;
            background: var(--secondary);
            border: none;
            border-radius: var(--radius-sm);
            font-weight: 700;
            color: #fff;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
            white-space: nowrap;
        }
        .newsletter-form button:hover {
            background: var(--secondary-dark);
            transform: scale(1.02);
        }

        /* ===== FOOTER ===== */
        .footer {
            background: var(--text-dark);
            padding: 60px 0 24px;
            border-top: 1px solid rgba(255, 255, 255, 0.04);
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 48px;
            padding-bottom: 40px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .footer-brand .logo {
            font-size: 1.3rem;
            margin-bottom: 12px;
            color: #fff;
        }
        .footer-brand .logo i {
            color: var(--secondary);
        }
        .footer-brand .logo span {
            color: var(--secondary);
        }
        .footer-brand p {
            color: var(--text-muted);
            font-size: 0.9rem;
            max-width: 300px;
            line-height: 1.7;
        }
        .footer-brand .socials {
            display: flex;
            gap: 12px;
            margin-top: 16px;
        }
        .footer-brand .socials a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.06);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            transition: var(--transition);
        }
        .footer-brand .socials a:hover {
            background: var(--secondary);
            color: #fff;
        }

        .footer-col h4 {
            color: #fff;
            font-weight: 600;
            margin-bottom: 16px;
            font-size: 1rem;
        }
        .footer-col ul li {
            margin-bottom: 10px;
        }
        .footer-col ul li a {
            color: var(--text-muted);
            font-size: 0.9rem;
            transition: var(--transition);
        }
        .footer-col ul li a:hover {
            color: var(--secondary);
        }

        .footer-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 24px;
            font-size: 0.85rem;
            color: var(--text-muted);
        }
        .footer-bottom .payments i {
            font-size: 1.6rem;
            margin-left: 8px;
            opacity: 0.6;
            transition: var(--transition);
        }
        .footer-bottom .payments i:hover {
            opacity: 1;
        }

        /* ===== CART SIDEBAR ===== */
        .cart-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(4px);
            z-index: 2000;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
        }
        .cart-overlay.open {
            opacity: 1;
            visibility: visible;
        }

        .cart-sidebar {
            position: fixed;
            top: 0;
            right: -420px;
            width: 400px;
            max-width: 90vw;
            height: 100%;
            background: #fff;
            z-index: 2001;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            box-shadow: -8px 0 40px rgba(0, 0, 0, 0.1);
        }
        .cart-sidebar.open {
            right: 0;
        }

        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 24px;
            border-bottom: 1px solid #f1f5f9;
        }
        .cart-header h3 {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-dark);
        }
        .cart-header .close-cart {
            background: none;
            border: none;
            font-size: 1.4rem;
            cursor: pointer;
            color: var(--text-muted);
            transition: var(--transition);
        }
        .cart-header .close-cart:hover {
            color: var(--text-dark);
            transform: rotate(90deg);
        }

        .cart-items {
            flex: 1;
            overflow-y: auto;
            padding: 16px 24px;
        }
        .cart-empty {
            text-align: center;
            padding: 48px 0;
            color: var(--text-muted);
        }
        .cart-empty i {
            font-size: 3rem;
            margin-bottom: 12px;
            opacity: 0.3;
        }

        .cart-item {
            display: flex;
            gap: 16px;
            padding: 16px 0;
            border-bottom: 1px solid #f1f5f9;
            align-items: center;
        }
        .cart-item .item-icon {
            width: 56px;
            height: 56px;
            border-radius: var(--radius-sm);
            background: var(--bg-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            color: var(--text-dark);
            flex-shrink: 0;
        }
        .cart-item .item-details {
            flex: 1;
        }
        .cart-item .item-details h4 {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-dark);
        }
        .cart-item .item-details p {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        .cart-item .item-details .price {
            font-weight: 700;
            color: var(--text-dark);
        }
        .cart-item .item-qty {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .cart-item .item-qty button {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: 1px solid #e2e8f0;
            background: transparent;
            cursor: pointer;
            font-weight: 700;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-dark);
        }
        .cart-item .item-qty button:hover {
            border-color: var(--secondary);
            background: var(--secondary);
            color: #fff;
        }
        .cart-item .item-qty span {
            font-weight: 600;
            min-width: 24px;
            text-align: center;
        }
        .cart-item .remove-item {
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 0.9rem;
            transition: var(--transition);
        }
        .cart-item .remove-item:hover {
            color: #ef4444;
        }

        .cart-footer {
            padding: 20px 24px;
            border-top: 1px solid #f1f5f9;
            background: var(--bg-light);
        }
        .cart-footer .cart-total {
            display: flex;
            justify-content: space-between;
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 16px;
            color: var(--text-dark);
        }
        .cart-footer .cart-total .total-price {
            color: var(--text-dark);
        }
        .cart-footer .checkout-btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: var(--radius-sm);
            background: var(--secondary);
            color: #fff;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: var(--transition);
            font-family: var(--font);
        }
        .cart-footer .checkout-btn:hover {
            background: var(--secondary-dark);
            transform: scale(1.01);
        }

        /* ===== TOAST ===== */
        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: var(--text-dark);
            color: #fff;
            padding: 16px 28px;
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-hover);
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 3000;
            transform: translateY(120px);
            opacity: 0;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-left: 4px solid var(--secondary);
        }
        .toast.show {
            transform: translateY(0);
            opacity: 1;
        }
        .toast i {
            color: var(--secondary);
            font-size: 1.2rem;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
            .hero .container {
                grid-template-columns: 1fr;
                text-align: center;
            }
            .hero-content p {
                margin-left: auto;
                margin-right: auto;
            }
            .hero-buttons {
                justify-content: center;
            }
            .hero-stats {
                justify-content: center;
            }
            .hero-image-container {
                max-width: 400px;
                margin: 0 auto;
            }
            .floating-badge.badge-1 {
                right: 0;
            }
            .floating-badge.badge-2 {
                left: 0;
            }
            .deals .container {
                grid-template-columns: 1fr;
                text-align: center;
            }
            .deals-content p {
                margin-left: auto;
                margin-right: auto;
            }
            .deals-timer {
                justify-content: center;
            }
            .newsletter-wrapper {
                grid-template-columns: 1fr;
                padding: 40px 28px;
                text-align: center;
            }
            .newsletter-form {
                flex-direction: column;
            }
            .footer-grid {
                grid-template-columns: 1fr 1fr;
                gap: 32px;
            }
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            .hamburger {
                display: flex;
            }
            .nav-links.mobile-open {
                display: flex;
                flex-direction: column;
                position: absolute;
                top: 72px;
                left: 0;
                right: 0;
                background: #fff;
                padding: 24px;
                gap: 20px;
                border-bottom: 1px solid #e2e8f0;
                box-shadow: var(--shadow);
            }
            .hero-content h1 {
                font-size: 2.4rem;
            }
            .hero {
                padding: 120px 0 60px;
                min-height: auto;
            }
            .hero-image-container .icon-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 12px;
            }
            .hero-image-container .icon-grid .icon-item {
                padding: 14px;
            }
            .hero-image-container .icon-grid .icon-item i {
                font-size: 1.6rem;
            }
            .hero-stats {
                gap: 24px;
                flex-wrap: wrap;
            }
            .hero-stats .stat h3 {
                font-size: 1.5rem;
            }
            .section-title h2 {
                font-size: 1.8rem;
            }
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
                gap: 16px;
            }
            .products-toolbar {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
            }
            .products-toolbar .filter-group {
                justify-content: center;
            }
            .deals-timer .time-block {
                min-width: 50px;
                padding: 10px 14px;
            }
            .deals-timer .time-block .num {
                font-size: 1.4rem;
            }
            .footer-grid {
                grid-template-columns: 1fr;
                gap: 24px;
            }
            .footer-bottom {
                flex-direction: column;
                gap: 12px;
                text-align: center;
            }
            .cart-sidebar {
                width: 100%;
                max-width: 100%;
                right: -100%;
            }
            .floating-badge {
                display: none;
            }
            .newsletter-wrapper {
                padding: 32px 20px;
            }
            .categories-grid {
                grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));
                gap: 12px;
            }
        }

        @media (max-width: 480px) {
            .hero-content h1 {
                font-size: 1.8rem;
            }
            .hero-content p {
                font-size: 1rem;
            }
            .hero-image-container .icon-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .products-grid {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }
            .product-card .product-image {
                height: 140px;
                font-size: 2.6rem;
            }
            .product-card .product-info {
                padding: 12px 14px 14px;
            }
            .product-card .product-info h3 {
                font-size: 0.8rem;
            }
            .product-card .product-info .product-price .current {
                font-size: 1rem;
            }
            .product-card .product-info .add-to-cart-btn {
                font-size: 0.7rem;
                padding: 8px;
            }
            .container {
                padding: 0 16px;
            }
            .products-toolbar .filter-group a {
                font-size: 0.7rem;
                padding: 4px 12px;
            }
        }
    </style>
</head>
<body>

    <!-- ===== HEADER ===== -->
    <header class="header" id="header">
        <div class="container navbar">
            <a href="index.php" class="logo">
                <i class="fas fa-network-wired"></i>
                Net<span>Hub</span>
            </a>

            <ul class="nav-links" id="navLinks">
                <li><a href="#products">Products</a></li>
                <li><a href="#categories">Categories</a></li>
                <li><a href="#deals">Deals</a></li>
                <li><a href="#testimonials">Reviews</a></li>
                <li><a href="#newsletter">Contact</a></li>
            </ul>

            <div class="nav-actions">
                <button class="search-toggle" id="searchToggle" aria-label="Search">
                    <i class="fas fa-search"></i>
                </button>
                <button class="cart-toggle" id="cartToggle" aria-label="Cart">
                    <i class="fas fa-shopping-bag"></i>
                    <span class="cart-badge" id="cartBadge"><?php echo $cart_count; ?></span>
                </button>

                <!-- User Dropdown -->
                <div class="user-dropdown" id="userDropdown">
                    <button class="user-toggle" id="userToggle" aria-label="User">
                        <i class="fas fa-user"></i>
                    </button>
                    <div class="dropdown-menu" id="dropdownMenu">
                        <?php if ($is_logged_in): ?>
                            <div class="user-info">
                                <?php echo htmlspecialchars($user_name); ?>
                                <small><?php echo ucfirst($user_role); ?></small>
                            </div>
                            <?php if ($user_role === 'buyer'): ?>
                                <a href="buyer/dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
                                <a href="buyer/profile.php"><i class="fas fa-user-cog"></i> Profile</a>
                            <?php else: ?>
                                <a href="seller/dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
                                <a href="seller/profile.php"><i class="fas fa-user-cog"></i> Profile</a>
                            <?php endif; ?>
                            <div class="divider"></div>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        <?php else: ?>
                            <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                            <a href="register.php"><i class="fas fa-user-plus"></i> Register</a>
                        <?php endif; ?>
                    </div>
                </div>

                <button class="hamburger" id="hamburger" aria-label="Menu">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="search-bar" id="searchBar">
            <div class="container">
                <form method="GET" action="index.php" style="display:flex;flex:1;gap:12px;">
                    <input type="text" name="search" placeholder="Search for routers, switches, cables, adapters, and more..." value="<?php echo htmlspecialchars($search_query); ?>" />
                    <button type="submit"><i class="fas fa-search"></i> Search</button>
                </form>
            </div>
        </div>
    </header>

    <!-- ===== HERO ===== -->
    <section class="hero" id="home">
        <div class="container">
            <div class="hero-content">
                <h1>
                    Power Your<br />
                    Network with <span class="highlight">NetHub</span>
                </h1>
                <p>
                    The ultimate destination for all networking equipment. From core infrastructure to peripherals — we connect your world.
                </p>
                <div class="hero-buttons">
                    <a href="#products" class="btn btn-primary">
                        <i class="fas fa-store"></i> Shop All
                    </a>
                    <a href="#categories" class="btn btn-outline">
                        <i class="fas fa-th-large"></i> Browse Categories
                    </a>
                </div>
                <div class="hero-stats">
                    <div class="stat">
                        <h3>20K+</h3>
                        <p>Products Sold</p>
                    </div>
                    <div class="stat">
                        <h3><span>98</span>%</h3>
                        <p>Customer Satisfaction</p>
                    </div>
                    <div class="stat">
                        <h3>4.9★</h3>
                        <p>Average Rating</p>
                    </div>
                </div>
            </div>

            <div class="hero-visual">
                <div class="hero-image-container">
                    <div class="icon-grid">
                        <div class="icon-item"><i class="fas fa-wifi"></i><span>Routers</span></div>
                        <div class="icon-item"><i class="fas fa-server"></i><span>Switches</span></div>
                        <div class="icon-item"><i class="fas fa-shield-alt"></i><span>Firewalls</span></div>
                        <div class="icon-item"><i class="fas fa-signal"></i><span>Extenders</span></div>
                        <div class="icon-item"><i class="fas fa-plug"></i><span>Cables</span></div>
                        <div class="icon-item"><i class="fas fa-satellite-dish"></i><span>Modems</span></div>
                        <div class="icon-item"><i class="fas fa-microchip"></i><span>Adapters</span></div>
                        <div class="icon-item"><i class="fas fa-cloud"></i><span>Gateways</span></div>
                    </div>
                </div>
                <div class="floating-badge badge-1">
                    <i class="fas fa-tags"></i> Up to 40% OFF
                </div>
                <div class="floating-badge badge-2">
                    <i class="fas fa-truck"></i> Free Shipping
                </div>
            </div>
        </div>
    </section>

    <!-- ===== CATEGORIES ===== -->
    <section class="categories" id="categories">
        <div class="container">
            <div class="section-title">
                <h2>Shop by Category</h2>
                <p>Complete range of networking equipment for every need</p>
                <div class="accent-line"></div>
            </div>
            <div class="categories-grid">
                <?php
                $category_icons = [
                    'routers' => 'fa-wifi',
                    'switches' => 'fa-server',
                    'firewalls' => 'fa-shield-alt',
                    'extenders' => 'fa-signal',
                    'cables' => 'fa-plug',
                    'modems' => 'fa-satellite-dish',
                    'adapters' => 'fa-microchip',
                    'gateways' => 'fa-cloud',
                    'access-points' => 'fa-wifi',
                    'hubs' => 'fa-usb'
                ];
                $category_names = [
                    'routers' => 'Routers',
                    'switches' => 'Switches',
                    'firewalls' => 'Firewalls',
                    'extenders' => 'Extenders',
                    'cables' => 'Cables',
                    'modems' => 'Modems',
                    'adapters' => 'Adapters',
                    'gateways' => 'Gateways',
                    'access-points' => 'Access Points',
                    'hubs' => 'Hubs'
                ];
                $category_descs = [
                    'routers' => 'Wi-Fi 6, Mesh, Gaming',
                    'switches' => 'Managed, PoE, Unmanaged',
                    'firewalls' => 'Hardware, UTM, VPN',
                    'extenders' => 'Range, Repeaters, Mesh',
                    'cables' => 'Ethernet, Fiber, Patch',
                    'modems' => 'Cable, DSL, 5G',
                    'adapters' => 'PCIe, USB, NICs',
                    'gateways' => 'VPN, VoIP, IoT',
                    'access-points' => 'Indoor, Outdoor',
                    'hubs' => 'USB, Network, Docking'
                ];
                foreach ($category_names as $key => $name):
                    $icon = $category_icons[$key] ?? 'fa-circle';
                    $desc = $category_descs[$key] ?? '';
                ?>
                <a href="?category=<?php echo urlencode($key); ?>" class="category-card" data-category="<?php echo $key; ?>">
                    <div class="icon-wrap"><i class="fas <?php echo $icon; ?>"></i></div>
                    <h4><?php echo $name; ?></h4>
                    <p><?php echo $desc; ?></p>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ===== PRODUCTS ===== -->
    <section class="products" id="products">
        <div class="container">
            <div class="section-title">
                <h2>Featured Products</h2>
                <p>Every networking essential — from routers to adapters, all in one place</p>
                <div class="accent-line"></div>
            </div>

            <div class="products-toolbar">
                <div class="filter-group" id="filterGroup">
                    <a href="?<?php echo http_build_query(array_filter(['category' => '', 'search' => $search_query, 'sort' => $sort])); ?>" class="<?php echo empty($category_filter) ? 'active' : ''; ?>">All</a>
                    <?php foreach ($categories as $cat): ?>
                    <a href="?<?php echo http_build_query(array_filter(['category' => $cat, 'search' => $search_query, 'sort' => $sort])); ?>" class="<?php echo $category_filter === $cat ? 'active' : ''; ?>"><?php echo ucfirst($cat); ?></a>
                    <?php endforeach; ?>
                </div>
                <form method="GET" action="index.php" style="display:inline;">
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($category_filter); ?>" />
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>" />
                    <select name="sort" class="sort-select" onchange="this.form.submit()">
                        <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                        <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low → High</option>
                        <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High → Low</option>
                        <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Top Rated</option>
                    </select>
                </form>
            </div>

            <div class="products-grid" id="productsGrid">
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $product): ?>
                    <div class="product-card" data-id="<?php echo $product['id']; ?>">
                        <div class="product-image">
                            <i class="fas fa-microchip"></i>
                            <?php if ($product['created_at'] > date('Y-m-d H:i:s', strtotime('-7 days'))): ?>
                                <span class="product-badge new">New</span>
                            <?php elseif ($product['price'] < 50): ?>
                                <span class="product-badge sale">Sale</span>
                            <?php endif; ?>
                            <button class="product-wishlist" aria-label="Wishlist">
                                <i class="far fa-heart"></i>
                            </button>
                        </div>
                        <div class="product-info">
                            <div class="product-category"><?php echo htmlspecialchars($product['category'] ?? 'Uncategorized'); ?></div>
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="product-rating">
                                <span class="stars"><?php echo str_repeat('★', min(5, (int)$product['rating'] ?? 0)); ?></span>
                                <?php echo number_format($product['rating'] ?? 0, 1); ?> (<?php echo $product['reviews'] ?? 0; ?>)
                            </div>
                            <div class="product-price">
                                <span class="current">$<?php echo number_format($product['price'], 2); ?></span>
                                <?php if (!empty($product['original_price'])): ?>
                                <span class="original">$<?php echo number_format($product['original_price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($is_logged_in && $product['quantity'] > 0): ?>
                                <form method="POST" action="buyer/cart.php?action=add" style="display:inline;">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>" />
                                    <input type="hidden" name="quantity" value="1" />
                                    <button type="submit" class="add-to-cart-btn">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                </form>
                            <?php elseif ($is_logged_in && $product['quantity'] <= 0): ?>
                                <button class="add-to-cart-btn" disabled>Out of Stock</button>
                            <?php else: ?>
                                <a href="login.php?redirect=index.php" class="add-to-cart-btn" style="display:flex;align-items:center;justify-content:center;gap:8px;background:var(--secondary);color:#fff;text-decoration:none;">
                                    <i class="fas fa-lock"></i> Login to Add
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column:1/-1;text-align:center;padding:60px 0;color:var(--text-muted);">
                        <i class="fas fa-search" style="font-size:2.4rem;opacity:0.3;display:block;margin-bottom:12px;"></i>
                        <p style="font-size:1.1rem;">No products found. Try a different filter.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ===== DEALS ===== -->
    <section class="deals" id="deals">
        <div class="container">
            <div class="deals-content">
                <h2>🔥 <span>Flash Sale</span> — Don't Miss Out!</h2>
                <p>Premium networking equipment at unbeatable prices. Limited time offers across all categories.</p>
                <div class="deals-timer" id="timer">
                    <div class="time-block">
                        <span class="num" id="hours">00</span>
                        <span class="label">Hours</span>
                    </div>
                    <div class="time-block">
                        <span class="num" id="minutes">00</span>
                        <span class="label">Minutes</span>
                    </div>
                    <div class="time-block">
                        <span class="num" id="seconds">00</span>
                        <span class="label">Seconds</span>
                    </div>
                </div>
                <br />
                <a href="#products" class="btn btn-primary">
                    <i class="fas fa-bolt"></i> Shop Deals
                </a>
            </div>
            <div class="deals-image">
                <div class="deal-box">
                    <i class="fas fa-percent"></i>
                    <h3>Up to 40% OFF</h3>
                    <p>On selected networking gear</p>
                    <span style="color:var(--text-muted);font-size:0.8rem;">Use code: <strong style="color:var(--secondary);">NETHUB40</strong></span>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== TESTIMONIALS ===== -->
    <section class="testimonials" id="testimonials">
        <div class="container">
            <div class="section-title">
                <h2>What Our Customers Say</h2>
                <p>Trusted by IT pros and home users alike</p>
                <div class="accent-line"></div>
            </div>
            <div class="testimonials-grid">
                <div class="testimonial-card">
                    <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                    <blockquote>“NetHub covers every networking category I need for my data center. The quality and support are unmatched.”</blockquote>
                    <div class="author">
                        <div class="avatar">JD</div>
                        <div class="info">
                            <h4>John Doe</h4>
                            <p>IT Director, TechCorp</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                    <blockquote>“From routers to network adapters, I found everything I needed for my home office setup. Fast shipping!”</blockquote>
                    <div class="author">
                        <div class="avatar">SM</div>
                        <div class="info">
                            <h4>Sarah Mitchell</h4>
                            <p>Network Engineer</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i></div>
                    <blockquote>“The range of gateways and firewalls is impressive. Competitive pricing and expert customer service.”</blockquote>
                    <div class="author">
                        <div class="avatar">AR</div>
                        <div class="info">
                            <h4>Alex Rivera</h4>
                            <p>Small Business Owner</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== NEWSLETTER ===== -->
    <section class="newsletter" id="newsletter">
        <div class="container">
            <div class="newsletter-wrapper">
                <div class="newsletter-content">
                    <h2>Stay Connected</h2>
                    <p>Subscribe for exclusive deals, new product alerts, and networking tips.</p>
                </div>
                <form class="newsletter-form" id="newsletterForm">
                    <input type="email" placeholder="Enter your email address" required />
                    <button type="submit"><i class="fas fa-paper-plane"></i> Subscribe</button>
                </form>
            </div>
        </div>
    </section>

    <!-- ===== FOOTER ===== -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="index.php" class="logo">
                        <i class="fas fa-network-wired"></i>
                        Net<span>Hub</span>
                    </a>
                    <p>Your one-stop shop for all networking equipment — routers, switches, firewalls, adapters, and more.</p>
                    <div class="socials">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="footer-col">
                    <h4>Shop</h4>
                    <ul>
                        <li><a href="#products">Routers</a></li>
                        <li><a href="#products">Switches</a></li>
                        <li><a href="#products">Firewalls</a></li>
                        <li><a href="#products">Adapters</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Returns</a></li>
                        <li><a href="#">Shipping</a></li>
                        <li><a href="#">Contact Us</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Company</h4>
                    <ul>
                        <li><a href="#">About Us</a></li>
                        <li><a href="#">Careers</a></li>
                        <li><a href="#">Blog</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <span>&copy; 2026 NetHub. All rights reserved.</span>
                <div class="payments">
                    <i class="fab fa-cc-visa"></i>
                    <i class="fab fa-cc-mastercard"></i>
                    <i class="fab fa-cc-amex"></i>
                    <i class="fab fa-cc-paypal"></i>
                    <i class="fab fa-cc-apple-pay"></i>
                </div>
            </div>
        </div>
    </footer>

    <!-- ===== CART SIDEBAR ===== -->
    <div class="cart-overlay" id="cartOverlay"></div>
    <div class="cart-sidebar" id="cartSidebar">
        <div class="cart-header">
            <h3><i class="fas fa-shopping-bag" style="color:var(--secondary);"></i> Your Cart</h3>
            <button class="close-cart" id="closeCart"><i class="fas fa-times"></i></button>
        </div>
        <div class="cart-items" id="cartItems">
            <div class="cart-empty">
                <i class="fas fa-shopping-bag"></i>
                <p>Your cart is empty</p>
                <span style="font-size:0.85rem;color:var(--text-muted);">Start adding some awesome gear!</span>
            </div>
        </div>
        <div class="cart-footer">
            <div class="cart-total">
                <span>Total:</span>
                <span class="total-price" id="cartTotal">$0.00</span>
            </div>
            <button class="checkout-btn" id="checkoutBtn"><i class="fas fa-lock"></i> Proceed to Checkout</button>
        </div>
    </div>

    <!-- ===== TOAST ===== -->
    <div class="toast" id="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage">Added to cart!</span>
    </div>

    <!-- ===== JAVASCRIPT ===== -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {

            // ===== CART (for guests, only display; actual cart is in session for logged-in) =====
            // This is a placeholder for the cart sidebar – it will show cart items for logged-in users.
            // For guests, we show a message to login.
            // We'll rely on the server-side rendering for product list and cart.
            // However, we need to load cart items via AJAX for logged-in users.
            // For simplicity, we'll just show a static cart or rely on page reload.

            // ===== TIMER =====
            function startTimer() {
                let target = new Date();
                target.setHours(target.getHours() + 23);
                target.setMinutes(59);
                target.setSeconds(59);

                function update() {
                    const now = new Date();
                    let diff = Math.floor((target - now) / 1000);
                    if (diff <= 0) diff = 0;
                    document.getElementById('hours').textContent = String(Math.floor(diff / 3600)).padStart(2, '0');
                    document.getElementById('minutes').textContent = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
                    document.getElementById('seconds').textContent = String(diff % 60).padStart(2, '0');
                }
                update();
                setInterval(update, 1000);
            }
            startTimer();

            // ===== SEARCH =====
            const searchToggle = document.getElementById('searchToggle');
            const searchBar = document.getElementById('searchBar');
            searchToggle.addEventListener('click', () => {
                searchBar.classList.toggle('active');
                if (searchBar.classList.contains('active')) {
                    searchBar.querySelector('input').focus();
                }
            });

            // ===== CART TOGGLE =====
            const cartToggle = document.getElementById('cartToggle');
            const cartSidebar = document.getElementById('cartSidebar');
            const cartOverlay = document.getElementById('cartOverlay');
            const closeCart = document.getElementById('closeCart');

            function openCart() {
                cartSidebar.classList.add('open');
                cartOverlay.classList.add('open');
                document.body.style.overflow = 'hidden';
            }

            function closeCartFn() {
                cartSidebar.classList.remove('open');
                cartOverlay.classList.remove('open');
                document.body.style.overflow = '';
            }

            cartToggle.addEventListener('click', openCart);
            closeCart.addEventListener('click', closeCartFn);
            cartOverlay.addEventListener('click', closeCartFn);

            // ===== HAMBURGER =====
            const hamburger = document.getElementById('hamburger');
            const navLinks = document.getElementById('navLinks');
            hamburger.addEventListener('click', () => {
                navLinks.classList.toggle('mobile-open');
            });

            // ===== NEWSLETTER =====
            const newsletterForm = document.getElementById('newsletterForm');
            newsletterForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const input = newsletterForm.querySelector('input');
                if (input.value.trim()) {
                    alert('Thanks for subscribing, ' + input.value.trim() + '! 🎉');
                    input.value = '';
                }
            });

            // ===== USER DROPDOWN =====
            const userToggle = document.getElementById('userToggle');
            const dropdownMenu = document.getElementById('dropdownMenu');
            userToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                dropdownMenu.classList.toggle('show');
            });
            document.addEventListener('click', (e) => {
                if (!document.getElementById('userDropdown').contains(e.target)) {
                    dropdownMenu.classList.remove('show');
                }
            });

            // ===== WISHLIST (placeholder) =====
            document.querySelectorAll('.product-wishlist').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const icon = btn.querySelector('i');
                    icon.classList.toggle('far');
                    icon.classList.toggle('fas');
                    icon.style.color = icon.classList.contains('fas') ? '#ef4444' : '';
                    alert(icon.classList.contains('fas') ? 'Added to wishlist! (Login required)' : 'Removed from wishlist.');
                });
            });

            // ===== SCROLL HEADER =====
            window.addEventListener('scroll', () => {
                document.getElementById('header').classList.toggle('scrolled', window.scrollY > 40);
            });

            // ===== CHECKOUT (placeholder) =====
            document.getElementById('checkoutBtn').addEventListener('click', () => {
                <?php if ($is_logged_in): ?>
                    window.location.href = 'buyer/checkout.php';
                <?php else: ?>
                    alert('Please login to proceed to checkout.');
                    window.location.href = 'login.php?redirect=index.php';
                <?php endif; ?>
            });

            console.log('🚀 NetHub Landing Page (Green Theme)');
        });
    </script>

</body>
</html>