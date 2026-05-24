<?php

require_once 'config.php';


$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cart_count += $qty;
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="ka">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ყვავილების პრემიუმ მაღაზია</title>
 
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="glass container">
    <div class="nav-wrapper">
        
        <a href="index.php" class="logo">
            <span>🌸</span> Flore
        </a>

        <!-- მენიუ -->
        <nav>
            <ul>
                <li class="<?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                    <a href="index.php">მთავარი</a>
                </li>
                <li class="<?php echo $current_page == 'catalog.php' ? 'active' : ''; ?>">
                    <a href="catalog.php">კატალოგი</a>
                </li>
                <li class="<?php echo $current_page == 'cart.php' ? 'active' : ''; ?>">
                    <a href="cart.php">კალათა 🛒 (<?php echo $cart_count; ?>)</a>
                </li>
                
                <?php if (isLoggedIn()): ?>
                    
                    <li class="<?php echo $current_page == 'my_orders.php' ? 'active' : ''; ?>">
                        <a href="my_orders.php">ჩემი შეკვეთები</a>
                    </li>
                    
                    <?php if (isAdmin()): ?>
                        
                        <li class="<?php echo $current_page == 'admin_dashboard.php' ? 'active' : ''; ?>">
                            <a href="admin_dashboard.php" class="badge badge-admin">ადმინ პანელი 🛠️</a>
                        </li>
                    <?php endif; ?>

                    <li>
                        <span style="font-size: 0.9rem; font-weight: 600; color: var(--gray);">
                            👋 <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                        </span>
                    </li>
                    <li>
                        <a href="logout.php" class="btn btn-outline btn-sm">გამოსვლა</a>
                    </li>
                <?php else: ?>
                    
                    <li class="<?php echo $current_page == 'login.php' ? 'active' : ''; ?>">
                        <a href="login.php" class="btn btn-outline btn-sm">შესვლა</a>
                    </li>
                    <li class="<?php echo $current_page == 'register.php' ? 'active' : ''; ?>">
                        <a href="register.php" class="btn btn-primary btn-sm" style="color: white;">რეგისტრაცია</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main class="container animated-fade">
    <?php
    if (isset($_SESSION['success_msg'])) {
        echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success_msg']) . '<span class="alert-close" onclick="this.parentElement.remove()">×</span></div>';
        unset($_SESSION['success_msg']);
    }
    if (isset($_SESSION['error_msg'])) {
        echo '<div class="alert alert-error">' . htmlspecialchars($_SESSION['error_msg']) . '<span class="alert-close" onclick="this.parentElement.remove()">×</span></div>';
        unset($_SESSION['error_msg']);
    }
    ?>
