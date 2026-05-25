<?php
// admin_flowers.php - ყვავილების მართვა (CRUD)
require_once 'header.php';
require_once 'admin_sidebar.php';

$errors = [];
$edit_mode = false;
$edit_id = 0;
$edit_name = '';
$edit_desc = '';
$edit_price = 0.00;
$edit_stock = 0;
$edit_category_id = 0;
$edit_image = '';

// 1. ყველა კატეგორიის წამოღება (Dropdown ფორმისთვის)
$cat_query = "SELECT * FROM categories";
$cat_result = mysqli_query($conn, $cat_query);
$categories = [];
if ($cat_result) {
    while ($cat = mysqli_fetch_assoc($cat_result)) {
        $categories[] = $cat;
    }
}

// 2. ყვავილის წაშლა (Delete)
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    if ($delete_id > 0) {
        $delete_query = "DELETE FROM flowers WHERE id = ?";
        $stmt = mysqli_prepare($conn, $delete_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $delete_id);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success_msg'] = "ყვავილი წარმატებით წაიშალა!";
            } else {
                $_SESSION['error_msg'] = "ყვავილის წაშლა ვერ მოხერხდა.";
            }
            mysqli_stmt_close($stmt);
        }
        header("Location: admin_flowers.php");
        exit;
    }
}

// 3. ყვავილის დამატება ან განახლება (Create / Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $category_id = (int)$_POST['category_id'];
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $image_url = trim($_POST['image_url']);
    $flower_id = isset($_POST['flower_id']) ? (int)$_POST['flower_id'] : 0;

    if (empty($name)) $errors[] = "ყვავილის სახელი აუცილებელია!";
    if ($category_id <= 0) $errors[] = "გთხოვთ აირჩიოთ კატეგორია!";
    if ($price <= 0) $errors[] = "ფასი უნდა იყოს 0-ზე მეტი!";
    if ($stock < 0) $errors[] = "მარაგი არ შეიძლება იყოს უარყოფითი!";

    if (empty($errors)) {
        if ($flower_id > 0) {
            // განახლება (Update)
            $update_query = "UPDATE flowers SET category_id = ?, name = ?, description = ?, price = ?, image_url = ?, stock = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_query);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "issdsii", $category_id, $name, $description, $price, $image_url, $stock, $flower_id);
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success_msg'] = "ყვავილი წარმატებით განახლდა!";
                } else {
                    $_SESSION['error_msg'] = "ყვავილის განახლება ვერ მოხერხდა.";
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            // დამატება (Create)
            $insert_query = "INSERT INTO flowers (category_id, name, description, price, image_url, stock) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $insert_query);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "issdsi", $category_id, $name, $description, $price, $image_url, $stock);
                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success_msg'] = "ყვავილი წარმატებით დაემატა!";
                } else {
                    $_SESSION['error_msg'] = "ყვავილის დამატება ვერ მოხერხდა.";
                }
                mysqli_stmt_close($stmt);
            }
        }
        header("Location: admin_flowers.php");
        exit;
    }
}

// 4. რედაქტირების მონაცემების წამოღება (Edit Setup)
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    if ($edit_id > 0) {
        $edit_mode = true;
        $edit_query = "SELECT * FROM flowers WHERE id = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $edit_query);
        mysqli_stmt_bind_param($stmt, "i", $edit_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $flower = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($flower) {
            $edit_name = $flower['name'];
            $edit_desc = $flower['description'];
            $edit_price = $flower['price'];
            $edit_stock = $flower['stock'];
            $edit_category_id = $flower['category_id'];
            $edit_image = $flower['image_url'];
        }
    }
}

// 5. ყველა ყვავილის წამოღება კატეგორიასთან ერთად (INNER JOIN)
$list_query = "SELECT f.*, c.name as category_name 
               FROM flowers f 
               JOIN categories c ON f.category_id = c.id 
               ORDER BY f.id DESC";
$list_result = mysqli_query($conn, $list_query);
?>

<h2 style="margin-bottom: 2rem;">🌸 ყვავილების მართვა</h2>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem; align-items: start;">
    
    <!-- დამატება / რედაქტირება (Form) -->
    <div class="glass" style="padding: 1.5rem; border-radius: var(--radius-md);">
        <h3><?php echo $edit_mode ? '✏️ ყვავილის რედაქტირება' : '➕ ახალი ყვავილი'; ?></h3>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" style="margin-top: 1rem;">
                <?php echo implode('<br>', $errors); ?>
            </div>
        <?php endif; ?>

        <form action="admin_flowers.php" method="POST" style="margin-top: 1.5rem;">
            <?php if ($edit_mode): ?>
                <input type="hidden" name="flower_id" value="<?php echo $edit_id; ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="name">დასახელება:</label>
                <input type="text" name="name" id="name" class="form-control" value="<?php echo htmlspecialchars($edit_name); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="category_id">კატეგორია:</label>
                <select name="category_id" id="category_id" class="form-control" required>
                    <option value="">აირჩიეთ კატეგორია</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $edit_category_id == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="price">ფასი (₾):</label>
                <input type="number" step="0.01" name="price" id="price" class="form-control" value="<?php echo $edit_price; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="stock">მარაგი (რაოდენობა):</label>
                <input type="number" name="stock" id="stock" class="form-control" value="<?php echo $edit_stock; ?>" required>
            </div>

            <div class="form-group">
                <label for="image_url">სურათის სახელი (მაგ: rose_red.jpg):</label>
                <input type="text" name="image_url" id="image_url" class="form-control" value="<?php echo htmlspecialchars($edit_image); ?>" placeholder="flower.jpg (ან დატოვეთ ცარიელი)">
            </div>
            
            <div class="form-group">
                <label for="description">აღწერა:</label>
                <textarea name="description" id="description" class="form-control" rows="4"><?php echo htmlspecialchars($edit_desc); ?></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <?php echo $edit_mode ? '💾 განახლება' : '➕ დამატება'; ?>
            </button>
            
            <?php if ($edit_mode): ?>
                <a href="admin_flowers.php" class="btn btn-outline btn-sm" style="width: 100%; margin-top: 0.5rem; display: block; text-align: center;">გაუქმება 🔄</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- ყვავილების სია (Table) -->
    <div>
        <table class="admin-table glass">
            <thead>
                <tr>
                    <th>ყვავილი</th>
                    <th>კატეგორია</th>
                    <th>ფასი</th>
                    <th>მარაგი</th>
                    <th>მოქმედება</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if ($list_result && mysqli_num_rows($list_result) > 0) {
                    while ($flower = mysqli_fetch_assoc($list_result)) {
                        ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                    <img src="assets/images/<?php echo !empty($flower['image_url']) ? htmlspecialchars($flower['image_url']) : 'default_flower.jpg'; ?>" 
                                         style="width: 40px; height: 40px; border-radius: var(--radius-sm); object-fit: cover;"
                                         onerror="this.src='https://images.unsplash.com/photo-1561181286-d3fee7d55364?auto=format&fit=crop&w=100&q=80'">
                                    <div>
                                        <b style="font-size: 0.9rem;"><?php echo htmlspecialchars($flower['name']); ?></b>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($flower['category_name']); ?></td>
                            <td style="font-weight: 700; color: var(--primary);"><?php echo number_format($flower['price'], 2); ?> ₾</td>
                            <td>
                                <?php if ($flower['stock'] > 0): ?>
                                    <span class="badge badge-completed"><?php echo $flower['stock']; ?> ცალი</span>
                                <?php else: ?>
                                    <span class="badge badge-pending">ამოიწურა</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="admin_flowers.php?edit=<?php echo $flower['id']; ?>" class="btn btn-secondary btn-sm" style="padding: 0.25rem 0.5rem;">✏️</a>
                                <a href="admin_flowers.php?delete=<?php echo $flower['id']; ?>" 
                                   onclick="return confirm('დარწმუნებული ხართ, რომ გსურთ ყვავილის წაშლა?')" 
                                   class="btn btn-danger btn-sm" style="padding: 0.25rem 0.5rem;">🗑️</a>
                            </td>
                        </tr>
                        <?php
                    }
                } else {
                    echo '<tr><td colspan="5" style="text-align: center;">ყვავილები არ არსებობს.</td></tr>';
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
