<?php
// admin_sidebar.php - ადმინისტრატორის მენიუ და უფლებების შემოწმება
require_once 'config.php';

// 1. უსაფრთხოების შემოწმება - მხოლოდ ადმინისტრატორს აქვს წვდომა
if (!isAdmin()) {
    $_SESSION['error_msg'] = "ამ გვერდზე შესასვლელად საჭიროა ადმინისტრატორის უფლებები!";
    header("Location: login.php");
    exit;
}

$current_admin_page = basename($_SERVER['PHP_SELF']);
?>

<div class="admin-layout">
    <!-- გვერდითი მენიუ (Sidebar Panel) -->
    <aside class="glass admin-sidebar">
        <h3 style="margin-bottom: 1.5rem; text-align: center; color: var(--primary); font-weight: 800;">🛠️ მართვის პანელი</h3>
        <ul class="admin-menu">
            <li class="<?php echo $current_admin_page == 'admin_dashboard.php' ? 'active' : ''; ?>">
                <a href="admin_dashboard.php">📊 დეშბორდი</a>
            </li>
            <li class="<?php echo $current_admin_page == 'admin_flowers.php' ? 'active' : ''; ?>">
                <a href="admin_flowers.php">🌸 ყვავილები</a>
            </li>
            <li class="<?php echo $current_admin_page == 'admin_categories.php' ? 'active' : ''; ?>">
                <a href="admin_categories.php">📂 კატეგორიები</a>
            </li>
            <li class="<?php echo $current_admin_page == 'admin_orders.php' ? 'active' : ''; ?>">
                <a href="admin_orders.php">🛒 შეკვეთები</a>
            </li>
            <li class="<?php echo $current_admin_page == 'admin_users.php' ? 'active' : ''; ?>">
                <a href="admin_users.php">👤 მომხმარებლები</a>
            </li>
            <li class="<?php echo $current_admin_page == 'admin_reviews.php' ? 'active' : ''; ?>">
                <a href="admin_reviews.php">💬 შეფასებები</a>
            </li>
            <li style="margin-top: 2rem; border-top: 1px solid var(--border-color); padding-top: 1rem;">
                <a href="index.php" style="color: var(--secondary);">🏠 საიტზე დაბრუნება</a>
            </li>
        </ul>
    </aside>

    <!-- ძირითადი კონტენტი -->
    <div class="glass admin-content">
