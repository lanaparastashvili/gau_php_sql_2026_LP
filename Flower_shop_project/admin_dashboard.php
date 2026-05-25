<?php
// admin_dashboard.php - ადმინისტრატორის მთავარი გვერდი
require_once 'header.php';
require_once 'admin_sidebar.php';

// 1. სტატისტიკური მონაცემების წამოღება (mysqli_query)

// ა) სულ ყვავილი
$q_flowers = mysqli_query($conn, "SELECT COUNT(id) as total FROM flowers");
$r_flowers = mysqli_fetch_assoc($q_flowers);

// ბ) სულ კატეგორია
$q_categories = mysqli_query($conn, "SELECT COUNT(id) as total FROM categories");
$r_categories = mysqli_fetch_assoc($q_categories);

// გ) სულ მომხმარებელი
$q_users = mysqli_query($conn, "SELECT COUNT(id) as total FROM users");
$r_users = mysqli_fetch_assoc($q_users);

// დ) სულ შეკვეთა
$q_orders = mysqli_query($conn, "SELECT COUNT(id) as total FROM orders");
$r_orders = mysqli_fetch_assoc($q_orders);

// ე) სულ გაყიდვები (დასრულებული შეკვეთებიდან)
$q_revenue = mysqli_query($conn, "SELECT SUM(total_price) as total FROM orders WHERE status = 'Completed'");
$r_revenue = mysqli_fetch_assoc($q_revenue);
$total_revenue = $r_revenue['total'] ? $r_revenue['total'] : 0.00;

// ვ) სულ რევიუ
$q_reviews = mysqli_query($conn, "SELECT COUNT(id) as total FROM reviews");
$r_reviews = mysqli_fetch_assoc($q_reviews);

// ზ) ბოლო 5 შეკვეთის წამოღება რეპორტისთვის (Joins Table 4 და Table 3)
$recent_orders_query = "SELECT o.*, u.username 
                        FROM orders o 
                        JOIN users u ON o.user_id = u.id 
                        ORDER BY o.order_date DESC 
                        LIMIT 5";
$recent_orders_result = mysqli_query($conn, $recent_orders_query);
?>

<h2 style="margin-bottom: 1.5rem;">📊 მაღაზიის სტატისტიკა</h2>

<!-- სტატისტიკური ბარათები (Grid) -->
<div class="admin-dashboard-grid">
    <!-- გაყიდვები -->
    <div class="glass stat-card">
        <div class="stat-num"><?php echo number_format($total_revenue, 2); ?> ₾</div>
        <div class="stat-label">💸 ჯამური გაყიდვები</div>
    </div>
    
    <!-- შეკვეთები -->
    <div class="glass stat-card stat-secondary">
        <div class="stat-num"><?php echo $r_orders['total']; ?></div>
        <div class="stat-label">📦 სულ შეკვეთა</div>
    </div>
    
    <!-- ყვავილები -->
    <div class="glass stat-card">
        <div class="stat-num"><?php echo $r_flowers['total']; ?></div>
        <div class="stat-label">🌹 ყვავილების მარაგი</div>
    </div>
    
    <!-- მომხმარებლები -->
    <div class="glass stat-card stat-secondary">
        <div class="stat-num"><?php echo $r_users['total']; ?></div>
        <div class="stat-label">👥 მომხმარებელი</div>
    </div>
</div>

<!-- ბოლო შეკვეთები -->
<div style="margin-top: 2rem;">
    <h3 style="margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">🔔 ბოლო შეკვეთები</h3>
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>მომხმარებელი</th>
                <th>თარიღი</th>
                <th>თანხა</th>
                <th>სტატუსი</th>
                <th>მოქმედება</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            if ($recent_orders_result && mysqli_num_rows($recent_orders_result) > 0) {
                while ($order = mysqli_fetch_assoc($recent_orders_result)) {
                    $status_class = 'badge-pending';
                    $status_text = 'Pending';
                    if ($order['status'] === 'Completed') {
                        $status_class = 'badge-completed';
                        $status_text = 'Completed';
                    } elseif ($order['status'] === 'Cancelled') {
                        $status_class = 'badge-cancelled';
                        $status_text = 'Cancelled';
                    }
                    ?>
                    <tr>
                        <td><b>#<?php echo $order['id']; ?></b></td>
                        <td>👤 <?php echo htmlspecialchars($order['username']); ?></td>
                        <td><?php echo date('d.m.Y H:i', strtotime($order['order_date'])); ?></td>
                        <td style="font-weight: 700; color: var(--primary);"><?php echo number_format($order['total_price'], 2); ?> ₾</td>
                        <td><span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                        <td>
                            <a href="admin_orders.php" class="btn btn-outline btn-sm">მართვა ⚙️</a>
                        </td>
                    </tr>
                    <?php
                }
            } else {
                echo '<tr><td colspan="6" style="text-align: center;">შეკვეთები არ ფიქსირდება.</td></tr>';
            }
            ?>
        </tbody>
    </table>
</div>

</div> <!-- admin-content end -->
</div> <!-- admin-layout end -->

<?php
require_once 'footer.php';
?>
