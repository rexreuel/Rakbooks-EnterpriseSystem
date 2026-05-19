<?php
/**
 * Reusable Navigation Bar Component
 * Include this file in all pages for consistent navigation
 */

// Ensure auth is loaded
if (!function_exists('isLoggedIn')) {
    require_once __DIR__ . '/auth.php';
}

// Get cart count if user is logged in
$cartCount = 0;
if (isLoggedIn()) {
    require_once __DIR__ . '/cart.php';
    $currentUser = getCurrentUser();
    $cartCount = getCartCount($currentUser['user_id']);
}

$isLoggedIn = isLoggedIn();
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<style>
    .navbar {
        background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
        color: white;
        padding: 0;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .navbar-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .navbar-brand {
        font-size: 1.8em;
        font-weight: bold;
        color: white;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .navbar-brand:hover {
        color: #3498db;
    }

    .navbar-menu {
        display: flex;
        list-style: none;
        gap: 25px;
        align-items: center;
        margin: 0;
        padding: 0;
    }

    .navbar-menu li {
        position: relative;
    }

    .navbar-menu a {
        color: white;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s;
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 8px 12px;
        border-radius: 5px;
    }

    .navbar-menu a:hover,
    .navbar-menu a.active {
        background: rgba(52, 152, 219, 0.2);
        color: #3498db;
    }

    .cart-badge {
        background: #e74c3c;
        color: white;
        border-radius: 50%;
        padding: 2px 6px;
        font-size: 0.75em;
        font-weight: bold;
        position: absolute;
        top: -5px;
        right: -5px;
        min-width: 18px;
        text-align: center;
    }

    .user-menu {
        position: relative;
    }

    .user-name {
        cursor: pointer;
        padding: 8px 15px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 20px;
    }

    @media (max-width: 768px) {
        .navbar-container {
            flex-direction: column;
            gap: 15px;
        }

        .navbar-menu {
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }

        .navbar-menu a {
            font-size: 0.9em;
        }
    }
</style>

<nav class="navbar">
    <div class="navbar-container">
        <a href="/RAKBooks/public/index.php" class="navbar-brand">
            📚 RAKBooks
        </a>

        <ul class="navbar-menu">
            <li>
                <a href="/RAKBooks/public/index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">
                    🏠 Home
                </a>
            </li>

            <?php if ($isLoggedIn && $currentUser['role'] === 'customer'): ?>
                <li style="position: relative;">
                    <a href="/RAKBooks/customer/cart.php" class="<?= $currentPage === 'cart.php' ? 'active' : '' ?>">
                        🛒 Cart
                        <?php if ($cartCount > 0): ?>
                            <span class="cart-badge"><?= $cartCount ?></span>
                        <?php endif; ?>
                    </a>
                </li>

                <li>
                    <a href="/RAKBooks/customer/dashboard.php"
                        class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                        📦 My Orders
                    </a>
                </li>

                <li>
                    <a href="/RAKBooks/customer/reservations.php"
                        class="<?= $currentPage === 'reservations.php' ? 'active' : '' ?>">
                        🔖 Reservations
                    </a>
                </li>

                <li class="user-menu">
                    <span class="user-name">
                        👤 <?= htmlspecialchars($currentUser['full_name']) ?>
                    </span>
                </li>

                <li>
                    <a href="/RAKBooks/public/logout.php">
                        🚪 Logout
                    </a>
                </li>

            <?php elseif ($isLoggedIn && $currentUser['role'] === 'admin'): ?>
                <li>
                    <a href="/RAKBooks/admin/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                        ⚙️ Dashboard
                    </a>
                </li>
                <li>
                    <a href="/RAKBooks/admin/manage_suppliers.php"
                        class="<?= $currentPage === 'manage_suppliers.php' ? 'active' : '' ?>">
                        🏢 Suppliers
                    </a>
                </li>
                <li>
                    <a href="/RAKBooks/admin/orders.php" class="<?= $currentPage === 'orders.php' ? 'active' : '' ?>">
                        📋 Orders
                    </a>
                </li>
                <li>
                    <a href="/RAKBooks/admin/inventory.php" class="<?= $currentPage === 'inventory.php' ? 'active' : '' ?>">
                        📦 Inventory
                    </a>
                </li>
                <li>
                    <a href="/RAKBooks/admin/manage_reservations.php"
                        class="<?= $currentPage === 'manage_reservations.php' ? 'active' : '' ?>">
                        🔖 Reservations
                    </a>
                </li>
                <li>
                    <a href="/RAKBooks/admin/users.php" class="<?= $currentPage === 'users.php' ? 'active' : '' ?>">
                        👥 Users
                    </a>
                </li>
                <li>
                    <a href="/RAKBooks/public/logout.php">
                        🚪 Logout
                    </a>
                </li>

            <?php elseif ($isLoggedIn && $currentUser['role'] === 'supplier'): ?>
                <li>
                    <a href="/RAKBooks/supplier/dashboard.php"
                        class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                        📊 Dashboard
                    </a>
                </li>
                <li>
                    <a href="/RAKBooks/supplier/inventory.php"
                        class="<?= $currentPage === 'inventory.php' ? 'active' : '' ?>">
                        📦 Inventory
                    </a>
                </li>
                <li>
                    <a href="/RAKBooks/public/logout.php">
                        🚪 Logout
                    </a>
                </li>

            <?php else: ?>
                <li>
                    <a href="/RAKBooks/public/auth.php" class="<?= $currentPage === 'auth.php' ? 'active' : '' ?>">
                        🔑 Login / Register
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </div>
</nav>