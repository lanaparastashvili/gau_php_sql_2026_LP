<?php
// admin_orders.php - შეკვეთების მართვა
require_once 'header.php';
require_once 'admin_sidebar.php';

// 1. შეკვეთის სტატუსის განახლება (Update Status)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = trim($_POST['status']);

    $allowed_statuses = ['Pending', 'Completed', 'Cancelled'];
    if ($order_id > 0 && in_array($new_status, $allowed_statuses)) {
        $update_query = "UPDATE orders SET status = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "si", $new_status, $order_id);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success_msg'] = "შეკვეთის #$order_id სტატუსი წარმატებით განახლდა!";
            } else {
                $_SESSION['error_msg'] = "სტატუსის განახლება ვერ მოხერხდა.";
            }
            mysqli_stmt_close($stmt);
        }
    }
    header("Location: admin_orders.php");
    exit;
}

// 2. ყველა შეკვეთის წამოღება მომხმარებლის სახელით (Joins Table 4: orders და Table 3: users)
$orders_query = "SELECT o.*, u.username 
                 FROM orders o 
                 JOIN users u ON o.user_id = u.id 
                 ORDER BY o.order_date DESC";
$orders_result = mysqli_query($conn, $orders_query);
?>

<h2 style="margin-bottom: 2rem;">🛒 შეკვეთების მართვა</h2>

<div style="display: flex; flex-direction: column; gap: 2rem;">
    <?php 
    if ($orders_result && mysqli_num_rows($orders_result) > 0): 
        while ($order = mysqli_fetch_assoc($orders_result)): 
            $order_id = $order['id'];
            
            // შეკვეთის ნივთების წამოღება (Joins Table 5 და Table 2)
            $items_query = "SELECT oi.*, f.name as flower_name, f.image_url 
                            FROM order_items oi 
                            JOIN flowers f ON oi.flower_id = f.id 
                            WHERE oi.order_id = ?";
            $item_stmt = mysqli_prepare($conn, $items_query);
            mysqli_stmt_bind_param($item_stmt, "i", $order_id);
            mysqli_stmt_execute($item_stmt);
            $items_result = mysqli_stmt_get_result($item_stmt);
            mysqli_stmt_close($item_stmt);

            // შეკვეთის სტატუსის შესაბამისი CSS კლასები
            $status_class = 'badge-pending';
            if ($order['status'] === 'Completed') {
                $status_class = 'badge-completed';
            } elseif ($order['status'] === 'Cancelled') {
                $status_class = 'badge-cancelled';
            }
            ?>
            <!-- შეკვეთის ბლოკი -->
            <div class="glass" style="padding: 1.5rem; border-radius: var(--radius-md);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <h3 style="font-weight: 800; color: var(--dark);">შეკვეთა #<?php echo $order_id; ?></h3>
                        <span style="font-size: 0.85rem; color: var(--gray);">მყიდველი: <b>👤 <?php echo htmlspecialchars($order['username']); ?></b> | თარიღი: <?php echo date('d.m.Y H:i', strtotime($order['order_date'])); ?></span>
                    </div>
                    
                    <!-- სტატუსის განახლების ფორმა -->
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <span class="badge <?php echo $status_class; ?>"><?php echo $order['status']; ?></span>
                        
                        <form action="admin_orders.php" method="POST" style="display: flex; gap: 0.5rem; align-items: center;">
                            <input type="hidden" name="update_status" value="1">
                            <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                            
                            <select name="status" class="form-control" style="padding: 0.35rem 0.75rem; font-size: 0.85rem;" onchange="this.form.submit()">
                                <option value="Pending" <?php echo $order['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="Completed" <?php echo $order['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="Cancelled" <?php echo $order['status'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </form>
                    </div>
                </div>

                <!-- ნივთების სია -->
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <?php 
                    if ($items_result && mysqli_num_rows($items_result) > 0) {
                        while ($item = mysqli_fetch_assoc($items_result)) {
                            ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem;">
                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                    <img src="assets/images/<?php echo !empty($item['image_url']) ? htmlspecialchars($item['image_url']) : 'default_flower.jpg'; ?>" 
                                         style="width: 40px; height: 40px; border-radius: var(--radius-sm); object-fit: cover;"
                                         alt="<?php echo htmlspecialchars($item['flower_name']); ?>"
                                         onerror="this.src='https://images.unsplash.com/photo-1561181286-d3fee7d55364?auto=format&fit=crop&w=100&q=80'">
                                    <div>
                                        <strong><?php echo htmlspecialchars($item['flower_name']); ?></strong><br>
                                        <span style="font-size: 0.75rem; color: var(--gray);"><?php echo $item['quantity']; ?> ცალი × <?php echo number_format($item['price'], 2); ?> ₾</span>
                                    </div>
                                </div>
                                <span style="font-weight: 700; color: var(--dark);"><?php echo number_format($item['quantity'] * $item['price'], 2); ?> ₾</span>
                            </div>
                            <?php
                        }
                    }
                    ?>
                </div>
                
                <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid rgba(220, 80, 120, 0.08); text-align: right;">
                    <span style="font-weight: 600; color: var(--gray); font-size: 0.9rem;">სულ შეკვეთის ჯამი:</span>
                    <span style="font-size: 1.2rem; font-weight: 800; color: var(--primary); margin-left: 0.5rem;"><?php echo number_format($order['total_price'], 2); ?> ₾</span>
                </div>
            </div>
            <?php 
        endwhile; 
    else: 
        ?>
        <div class="empty-state glass">
            <div class="empty-icon">🛒💤</div>
            <h2>შეკვეთები არ არსებობს</h2>
            <p>მაღაზიაში ჯერ არცერთი შეკვეთა არ გაფორმებულა.</p>
        </div>
    <?php endif; ?>
</div>

</div> <!-- admin-content end -->
</div> <!-- admin-layout end -->

<?php
require_once 'footer.php';
?>
