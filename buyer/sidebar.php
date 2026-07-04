<?php
// ============================================================
// buyer/sidebar.php - Reusable Sidebar for Buyer Pages
// ============================================================

// Ensure $user_id is defined (should be from including page)
$user_id = $user_id ?? 0;
$user_name = $user_name ?? 'Buyer';
$current_page = $current_page ?? basename($_SERVER['PHP_SELF']);

// Count cart items for badge
$cart_count = 0;
if ($user_id > 0) {
    global $pdo; // Assume $pdo is available from database.php
    if (isset($pdo)) {
        $stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart_items WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $cart_count = (int)$stmt->fetchColumn();
    }
}
?>
<!-- ===== OVERLAY ===== -->
<div class="overlay" id="overlay"></div>

<!-- ===== SIDEBAR ===== -->
<aside class="sidebar" id="sidebar">
    <a href="dashboard.php" class="logo">
        <i class="fas fa-network-wired"></i>
        Net<span>Hub</span>
    </a>

    <div class="user-info">
        <div class="avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
        <div class="name"><?php echo htmlspecialchars($user_name); ?></div>
        <div class="role">Buyer</div>
    </div>

    <nav>
        <a href="dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-th-large"></i> Dashboard
        </a>
        <a href="marketplace.php" class="<?php echo $current_page == 'marketplace.php' ? 'active' : ''; ?>">
            <i class="fas fa-store"></i> Marketplace
        </a>
        <a href="orders.php" class="<?php echo $current_page == 'orders.php' ? 'active' : ''; ?>">
            <i class="fas fa-shopping-bag"></i> My Orders
        </a>
        <a href="cart.php" class="<?php echo $current_page == 'cart.php' ? 'active' : ''; ?>">
            <i class="fas fa-shopping-cart"></i> Cart
            <?php if ($cart_count > 0): ?>
            <span style="background:var(--secondary);color:var(--text-dark);border-radius:50%;padding:2px 8px;font-size:0.7rem;font-weight:700;margin-left:auto;"><?php echo $cart_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="escrow.php" class="<?php echo $current_page == 'escrow.php' ? 'active' : ''; ?>">
            <i class="fas fa-shield-alt"></i> Escrow
        </a>
        <a href="wishlist.php" class="<?php echo $current_page == 'wishlist.php' ? 'active' : ''; ?>">
            <i class="fas fa-heart"></i> Wishlist
        </a>
        <a href="profile.php" class="<?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
            <i class="fas fa-user-cog"></i> Profile
        </a>
    </nav>

    <div class="logout-link">
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</aside>