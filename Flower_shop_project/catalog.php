<?php
// catalog.php - ყვავილების კატალოგი
require_once 'header.php';

// 1. ფილტრების პარამეტრების წაკითხვა URL-დან
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : '';

// 2. ყველა კატეგორიის წამოღება (ფილტრის მენიუსთვის)
$cat_query = "SELECT * FROM categories";
$cat_result = mysqli_query($conn, $cat_query);

// 3. დინამიური SQL მოთხოვნის აწყობა მარტივი MySQLi-ში
$query = "SELECT f.*, c.name as category_name 
          FROM flowers f 
          JOIN categories c ON f.category_id = c.id 
          WHERE 1=1";

if (!empty($search)) {
    $search = mysqli_real_escape_string($conn, $search);
    $query .= " AND (f.name LIKE '%{$search}%' OR f.description LIKE '%{$search}%')";
}

if ($category_filter > 0) {
    $query .= " AND f.category_id = " . (int)$category_filter;
}

if ($sort === 'price_asc') {
    $query .= " ORDER BY f.price ASC";
} elseif ($sort === 'price_desc') {
    $query .= " ORDER BY f.price DESC";
} else {
    $query .= " ORDER BY f.id DESC"; // უახლესები
}

$result = mysqli_query($conn, $query);
if (!$result) {
    die("მოთხოვნის შესრულება ვერ მოხერხდა: " . mysqli_error($conn));
}
?>

<h2 class="section-title">ყვავილების კატალოგი</h2>

<!-- ფილტრების პანელი (Glassmorphism სტილში) -->
<div class="catalog-controls glass">
    <!-- ძებნის ფორმა -->
    <form action="catalog.php" method="GET" class="search-box">
        <input type="text" name="search" placeholder="მოძებნე ყვავილი..." value="<?php echo htmlspecialchars($search); ?>">
        <!-- ვინარჩუნებთ კატეგორიის ფილტრს ძებნის დროს -->
        <?php if ($category_filter > 0): ?>
            <input type="hidden" name="category" value="<?php echo $category_filter; ?>">
        <?php endif; ?>
        <?php if (!empty($sort)): ?>
            <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
        <?php endif; ?>
    </form>

    <!-- ფილტრაციისა და სორტირების ფორმა -->
    <form action="catalog.php" method="GET" class="filter-group" id="filterForm">
        <!-- ვინარჩუნებთ ძებნის ტექსტს -->
        <?php if (!empty($search)): ?>
            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
        <?php endif; ?>

        <!-- კატეგორიების ფილტრი -->
        <select name="category" onchange="document.getElementById('filterForm').submit()">
            <option value="0">ყველა კატეგორია</option>
            <?php
            if ($cat_result) {
                while ($cat = mysqli_fetch_assoc($cat_result)) {
                    $selected = ($category_filter == $cat['id']) ? 'selected' : '';
                    echo '<option value="' . $cat['id'] . '" ' . $selected . '>' . htmlspecialchars($cat['name']) . '</option>';
                }
            }
            ?>
        </select>

        <!-- ფასით სორტირება -->
        <select name="sort" onchange="document.getElementById('filterForm').submit()">
            <option value="">სორტირება (ნაგულისხმევი)</option>
            <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>ფასი: ზრდადობით 📈</option>
            <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>ფასი: კლებადობით 📉</option>
        </select>

        <?php if (!empty($search) || $category_filter > 0 || !empty($sort)): ?>
            <a href="catalog.php" class="btn btn-outline btn-sm">გასუფთავება 🔄</a>
        <?php endif; ?>
    </form>
</div>

<!-- ყვავილების გრიდი -->
<div class="products-grid">
    <?php
    if ($result && mysqli_num_rows($result) > 0) {
        while ($flower = mysqli_fetch_assoc($result)) {
    ?>
            <div class="product-card glass">
                <div class="product-image">
                    <span class="product-tag"><?php echo htmlspecialchars($flower['category_name']); ?></span>
                    <img src="assets/images/<?php echo !empty($flower['image_url']) ? htmlspecialchars($flower['image_url']) : 'default_flower.jpg'; ?>"
                        alt="<?php echo htmlspecialchars($flower['name']); ?>"
                        onerror="this.src='https://images.unsplash.com/photo-1561181286-d3fee7d55364?auto=format&fit=crop&w=400&q=80'">
                </div>
                <div class="product-details">
                    <h3 class="product-name"><?php echo htmlspecialchars($flower['name']); ?></h3>
                    <p class="product-desc"><?php echo htmlspecialchars($flower['description']); ?></p>
                    <div class="product-footer">
                        <span class="product-price"><?php echo number_format($flower['price'], 2); ?> ₾</span>
                        <a href="flower_detail.php?id=<?php echo $flower['id']; ?>" class="btn btn-primary btn-sm">დეტალურად 👁️</a>
                    </div>
                </div>
            </div>
        <?php
        }
    } else {
        ?>
        <div class="empty-state glass" style="grid-column: 1 / -1;">
            <div class="empty-icon">🌸🔍</div>
            <h2>ყვავილები ვერ მოიძებნა</h2>
            <p>სცადეთ სხვა სიტყვით ძებნა ან შეცვალეთ ფილტრის პარამეტრები.</p>
            <a href="catalog.php" class="btn btn-secondary">კატალოგის გასუფთავება</a>
        </div>
    <?php
    }
    ?>
</div>

<?php
require_once 'footer.php';
?>