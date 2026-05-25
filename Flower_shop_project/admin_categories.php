<?php
// admin_categories.php - კატეგორიების მართვა (CRUD)
require_once 'header.php';
require_once 'admin_sidebar.php';

if (!isset($conn)) {
    if (file_exists(__DIR__ . '/db.php')) {
        require_once __DIR__ . '/db.php';
    } elseif (file_exists(__DIR__ . '/db_connect.php')) {
        require_once __DIR__ . '/db_connect.php';
    } elseif (file_exists(__DIR__ . '/connect.php')) {
        require_once __DIR__ . '/connect.php';
    } elseif (file_exists(__DIR__ . '/database.php')) {
        require_once __DIR__ . '/database.php';
    }
}

$errors = [];
$edit_mode = false;
$edit_id = 0;
$edit_name = '';
$edit_desc = '';

// 1. კატეგორიის წაშლა (Delete)
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    if ($delete_id > 0) {
        $delete_query = "DELETE FROM categories WHERE id = ?";
        $stmt = mysqli_prepare($conn, $delete_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $delete_id);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success_msg'] = "კატეგორია წარმატებით წაიშალა!";
            } else {
                $_SESSION['error_msg'] = "კატეგორიის წაშლა ვერ მოხერხდა (შესაძლოა მასში ყვავილებია).";
            }
            mysqli_stmt_close($stmt);
        }
        header("Location: admin_categories.php");
        exit;
    }
}

// 2. კატეგორიის დამატება ან განახლება (Create / Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $cat_id = isset($_POST['cat_id']) ? (int)$_POST['cat_id'] : 0;

    if (empty($name)) {
        $errors[] = "კატეგორიის სახელი აუცილებელია!";
    }

    if (empty($errors)) {
        if ($cat_id > 0) {
            // განახლება (Update)
            $update_query = "UPDATE categories SET name = ?, description = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_query);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssi", $name, $description, $cat_id);
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success_msg'] = "კატეგორია წარმატებით განახლდა!";
                } else {
                    $_SESSION['error_msg'] = "კატეგორიის განახლება ვერ მოხერხდა.";
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            // ახლის დამატება (Create)
            $insert_query = "INSERT INTO categories (name, description) VALUES (?, ?)";
            $stmt = mysqli_prepare($conn, $insert_query);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ss", $name, $description);
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success_msg'] = "კატეგორია წარმატებით დაემატა!";
                } else {
                    $_SESSION['error_msg'] = "კატეგორიის დამატება ვერ მოხერხდა.";
                }
                mysqli_stmt_close($stmt);
            }
        }
        header("Location: admin_categories.php");
        exit;
    }
}

// 3. რედაქტირებისთვის მონაცემების წამოღება (Edit Setup)
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    if ($edit_id > 0) {
        $edit_mode = true;
        $edit_query = "SELECT * FROM categories WHERE id = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $edit_query);
        mysqli_stmt_bind_param($stmt, "i", $edit_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $cat = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($cat) {
            $edit_name = $cat['name'];
            $edit_desc = $cat['description'];
        }
    }
}

// 4. ყველა კატეგორიის წამოღება ყვავილების რაოდენობასთან ერთად (LEFT JOIN)
$list_query = "SELECT c.*, COUNT(f.id) as flower_count 
               FROM categories c 
               LEFT JOIN flowers f ON c.id = f.category_id 
               GROUP BY c.id 
               ORDER BY c.id DESC";
$list_result = mysqli_query($conn, $list_query);
?>

<h2 style="margin-bottom: 2rem;">კატეგორიების მართვა</h2>

<div style="display: grid; grid-template-columns: 1.2fr 1.8fr; gap: 2rem; align-items: start;">
    
    <!-- კატეგორიის დამატება / რედაქტირება (Form) -->
    <div class="glass" style="padding: 1.5rem; border-radius: var(--radius-md);">
        <h3><?php echo $edit_mode ? ' კატეგორიის რედაქტირება' : ' ახალი კატეგორია'; ?></h3>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" style="margin-top: 1rem;">
                <?php echo implode('<br>', $errors); ?>
            </div>
        <?php endif; ?>

        <form action="admin_categories.php" method="POST" style="margin-top: 1.5rem;">
            <?php if ($edit_mode): ?>
                <input type="hidden" name="cat_id" value="<?php echo $edit_id; ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="name">კატეგორიის სახელი:</label>
                <input type="text" name="name" id="name" class="form-control" value="<?php echo htmlspecialchars($edit_name); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="description">აღწერა:</label>
                <textarea name="description" id="description" class="form-control" rows="4"><?php echo htmlspecialchars($edit_desc); ?></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <?php echo $edit_mode ? ' განახლება' : 'დამატება'; ?>
            </button>
            
            <?php if ($edit_mode): ?>
                <a href="admin_categories.php" class="btn btn-outline btn-sm" style="width: 100%; margin-top: 0.5rem; display: block; text-align: center;">გაუქმება 🔄</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- კატეგორიების სია (Table) -->
    <div>
        <table class="admin-table glass">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>სახელი</th>
                    <th>აღწერა</th>
                    <th>ყვავილები</th>
                    <th>მოქმედება</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if ($list_result && mysqli_num_rows($list_result) > 0) {
                    while ($cat = mysqli_fetch_assoc($list_result)) {
                        ?>
                        <tr>
                            <td>#<?php echo $cat['id']; ?></td>
                            <td><b><?php echo htmlspecialchars($cat['name']); ?></b></td>
                            <td style="font-size: 0.85rem; color: var(--gray);"><?php echo htmlspecialchars($cat['description']); ?></td>
                            <td><span class="badge badge-customer"><?php echo $cat['flower_count']; ?> ყვავილი</span></td>
                            <td>
                                <a href="admin_categories.php?edit=<?php echo $cat['id']; ?>" class="btn btn-secondary btn-sm" style="padding: 0.25rem 0.5rem;">edit</a>
                                <a href="admin_categories.php?delete=<?php echo $cat['id']; ?>" 
                                   onclick="return confirm('დარწმუნებული ხართ, რომ გსურთ კატეგორიის წაშლა? წაიშლება მასში შემავალი ყველა ყვავილიც!')" 
                                   class="btn btn-danger btn-sm" style="padding: 0.25rem 0.5rem;">delete</a>
                            </td>
                        </tr>
                        <?php
                    }
                } else {
                    echo '<tr><td colspan="5" style="text-align: center;">კატეგორიები არ არსებობს.</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>

</div>

</div> <!-- admin-content end -->
</div> <!-- admin-layout end -->

<?php
require_once 'footer.php';
?>
