<?php
// admin_reviews.php - შეფასებების მართვა
require_once 'header.php';
require_once 'admin_sidebar.php';

// 1. შეფასების წაშლა (Delete Review)
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    if ($delete_id > 0) {
        $delete_query = "DELETE FROM reviews WHERE id = ?";
        $stmt = mysqli_prepare($conn, $delete_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $delete_id);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success_msg'] = "შეფასება წარმატებით წაიშალა!";
            } else {
                $_SESSION['error_msg'] = "შეფასების წაშლა ვერ მოხერხდა.";
            }
            mysqli_stmt_close($stmt);
        }
    }
    header("Location: admin_reviews.php");
    exit;
}

// 2. ყველა შეფასების წამოღება (Joins Table 6: reviews, Table 2: flowers და Table 3: users)
$reviews_query = "SELECT r.*, u.username, f.name as flower_name 
                  FROM reviews r 
                  JOIN users u ON r.user_id = u.id 
                  JOIN flowers f ON r.flower_id = f.id 
                  ORDER BY r.created_at DESC";
$reviews_result = mysqli_query($conn, $reviews_query);
?>

<h2 style="margin-bottom: 2rem;">💬 შეფასებების მართვა</h2>

<table class="admin-table glass">
    <thead>
        <tr>
            <th>ID</th>
            <th>მომხმარებელი</th>
            <th>ყვავილი</th>
            <th>რეიტინგი</th>
            <th>კომენტარი</th>
            <th>თარიღი</th>
            <th>მოქმედება</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        if ($reviews_result && mysqli_num_rows($reviews_result) > 0) {
            while ($review = mysqli_fetch_assoc($reviews_result)) {
                ?>
                <tr>
                    <td>#<?php echo $review['id']; ?></td>
                    <td>👤 <b><?php echo htmlspecialchars($review['username']); ?></b></td>
                    <td>🌸 <?php echo htmlspecialchars($review['flower_name']); ?></td>
                    <td>
                        <span class="stars" style="font-size: 0.95rem;">
                            <?php 
                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $review['rating'] ? '★' : '☆';
                            }
                            ?>
                        </span>
                    </td>
                    <td style="font-size: 0.85rem; max-width: 250px; white-space: normal; line-height: 1.4;">
                        <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                    </td>
                    <td style="font-size: 0.8rem; color: var(--gray);"><?php echo date('d.m.Y', strtotime($review['created_at'])); ?></td>
                    <td>
                        <a href="admin_reviews.php?delete=<?php echo $review['id']; ?>" 
                           onclick="return confirm('დარწმუნებული ხართ, რომ გსურთ შეფასების წაშლა?')" 
                           class="btn btn-danger btn-sm" style="padding: 0.25rem 0.5rem;">
                            🗑️ წაშლა
                        </a>
                    </td>
                </tr>
                <?php
            }
        } else {
            echo '<tr><td colspan="7" style="text-align: center;">შეფასებები არ მოიძებნა.</td></tr>';
        }
        ?>
    </tbody>
</table>

</div> <!-- admin-content end -->
</div> <!-- admin-layout end -->

<?php
require_once 'footer.php';
?>
