<?php
// admin_users.php - მომხმარებლების მართვა
require_once 'header.php';
require_once 'admin_sidebar.php';

// მიმდინარე მომხმარებლის ID სესიიდან (საკუთარი თავის დაბლოკვის თავიდან ასაცილებლად)
$current_user_id = $_SESSION['user_id'];

// 1. როლის შეცვლა (Change Role)
if (isset($_GET['toggle_role'])) {
    $user_id = (int)$_GET['toggle_role'];
    
    if ($user_id > 0 && $user_id !== $current_user_id) {
        // ჯერ გავიგოთ მიმდინარე როლი
        $role_query = "SELECT role FROM users WHERE id = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $role_query);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($user) {
            $new_role = $user['role'] === 'admin' ? 'customer' : 'admin';
            
            // როლის განახლება
            $update_query = "UPDATE users SET role = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_query);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "si", $new_role, $user_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $_SESSION['success_msg'] = "მომხმარებლის როლი წარმატებით შეიცვალა!";
            }
        }
    } else {
        $_SESSION['error_msg'] = "თქვენ ვერ შეუცვლით როლს საკუთარ თავს!";
    }
    header("Location: admin_users.php");
    exit;
}

// 2. მომხმარებლის წაშლა (Delete User)
if (isset($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    
    if ($user_id > 0 && $user_id !== $current_user_id) {
        $delete_query = "DELETE FROM users WHERE id = ?";
        $stmt = mysqli_prepare($conn, $delete_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success_msg'] = "მომხმარებელი წარმატებით წაიშალა!";
            } else {
                $_SESSION['error_msg'] = "მომხმარებლის წაშლა ვერ მოხერხდა.";
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $_SESSION['error_msg'] = "თქვენ ვერ წაშლით საკუთარ თავს!";
    }
    header("Location: admin_users.php");
    exit;
}

// 3. ყველა მომხმარებლის წამოღება (Table 3: users)
$list_query = "SELECT * FROM users ORDER BY role ASC, id DESC";
$list_result = mysqli_query($conn, $list_query);
?>

<h2 style="margin-bottom: 2rem;">👥 მომხმარებლების მართვა</h2>

<table class="admin-table glass">
    <thead>
        <tr>
            <th>ID</th>
            <th>მომხმარებელი</th>
            <th>ელ. ფოსტა</th>
            <th>როლი</th>
            <th>თარიღი</th>
            <th>მოქმედება</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        if ($list_result && mysqli_num_rows($list_result) > 0) {
            while ($user = mysqli_fetch_assoc($list_result)) {
                $role_class = $user['role'] === 'admin' ? 'badge-admin' : 'badge-customer';
                $role_text = $user['role'] === 'admin' ? 'Administrator' : 'Customer';
                ?>
                <tr>
                    <td>#<?php echo $user['id']; ?></td>
                    <td><b>👤 <?php echo htmlspecialchars($user['username']); ?></b></td>
                    <td>📧 <?php echo htmlspecialchars($user['email']); ?></td>
                    <td><span class="badge <?php echo $role_class; ?>"><?php echo $role_text; ?></span></td>
                    <td><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></td>
                    <td>
                        <?php if ($user['id'] !== $current_user_id): ?>
                            <!-- როლის შეცვლის ღილაკი -->
                            <a href="admin_users.php?toggle_role=<?php echo $user['id']; ?>" 
                               class="btn btn-secondary btn-sm" style="padding: 0.25rem 0.5rem;"
                               title="როლის შეცვლა (Admin / Customer)">
                                🔄 როლი
                            </a>
                            <!-- წაშლის ღილაკი -->
                            <a href="admin_users.php?delete=<?php echo $user['id']; ?>" 
                               onclick="return confirm('დარწმუნებული ხართ, რომ გსურთ მომხმარებლის წაშლა? წაიშლება მისი ყველა შეკვეთა და შეფასებაც!')" 
                               class="btn btn-danger btn-sm" style="padding: 0.25rem 0.5rem;">
                                🗑️ წაშლა
                            </a>
                        <?php else: ?>
                            <span style="font-size: 0.8rem; color: var(--gray); font-style: italic;">თქვენ (მიმდინარე)</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php
            }
        } else {
            echo '<tr><td colspan="6" style="text-align: center;">მომხმარებლები არ მოიძებნა.</td></tr>';
        }
        ?>
    </tbody>
</table>

</div> <!-- admin-content end -->
</div> <!-- admin-layout end -->

<?php
require_once 'footer.php';
?>
