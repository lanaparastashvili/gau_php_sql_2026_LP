<?php
// index.php - მთავარი გვერდი
require_once 'header.php';

// Ensure database connection is available
if (!isset($conn)) {
    $conn = mysqli_connect('localhost', 'root', '', 'flower_shop');
    if (!$conn) {
        die('Database connection failed: ' . mysqli_connect_error());
    }
}

// 1. კატეგორიების წამოღება ბაზიდან (გამოვიყენებთ mysqli_query-ს)
$cat_query = "SELECT * FROM categories LIMIT 5";
$cat_result = mysqli_query($conn, $cat_query);

// 2. პოპულარული/უახლესი ყვავილების წამოღება ბაზიდან
$flower_query = "SELECT f.*, c.name as category_name 
                 FROM flowers f 
                 JOIN categories c ON f.category_id = c.id 
                 LIMIT 3";
$flower_result = mysqli_query($conn, $flower_query);
?>

<!-- Hero სექცია -->
<img  class="hero-image" src = "image/3.jpg" >
<section class="hero glass">
    
    <div class="hero-content">
        
        <h1>შექმენი ემოცია <span>ულამაზესი ყვავილებით</span></h1>
        <p>აღმოაჩინე პრემიუმ ხარისხის, ნაზი და სურნელოვანი ყვავილების კომპოზიციები ნებისმიერი განსაკუთრებული დღისთვის. ჩვენ გთავაზობთ სწრაფ მიწოდებასა და საუკეთესო ხარისხს თბილისში.</p>
        <div style="display: flex; justify-content: center; gap: 1rem;">
            <a href="catalog.php" class="btn btn-primary">კატალოგის დათვალიერება 🌸</a>
            <?php if (!isLoggedIn()): ?>
                <a href="register.php" class="btn btn-secondary">შემოგვიერთდი 🌟</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- კატეგორიების სექცია (გამოაქვს ინფორმაცია Table 1: categories) -->
<section class="section-padding">
    <h2 class="section-title center-title">ყვავილების კატეგორიები</h2>
    <div class="categories-grid">
        <?php 
        if ($cat_result && mysqli_num_rows($cat_result) > 0) {
            $icons = ['🌹', '🌷', '🌿', '🌸', '🌺'];
            $i = 0;
            while ($category = mysqli_fetch_assoc($cat_result)) {
                $icon = $icons[$i % count($icons)];
                $i++;
                ?>
                <a href="catalog.php?category=<?php echo $category['id']; ?>" class="category-card glass">
                    <div class="category-icon"><?php echo $icon; ?></div>
                    <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                    <p><?php echo htmlspecialchars($category['description']); ?></p>
                </a>
                <?php
            }
        } else {
            echo '<p style="text-align: center; width: 100%;">კატეგორიები ვერ მოიძებნა.</p>';
        }
        ?>
    </div>
</section>

<!-- რჩეული ყვავილების სექცია (გამოაქვს ინფორმაცია Table 2: flowers) -->
<section class="section-padding">
    <h2 class="section-title center-title">ჩვენი რჩეული თაიგულები</h2>
    <div class="products-grid">
        <?php 
        if ($flower_result && mysqli_num_rows($flower_result) > 0) {
            while ($flower = mysqli_fetch_assoc($flower_result)) {
                ?>
                <div class="product-card glass">
                    <div class="product-image">
               
                    </div>
                    <div class="product-details">
                        <h3 class="product-name"><?php echo htmlspecialchars($flower['name']); ?></h3>
                        <p class="product-desc"><?php echo htmlspecialchars($flower['description']); ?></p>
                        <div class="product-footer">
                            <span class="product-price"><?php echo number_format($flower['price'], 2); ?> ₾</span>
                            <a href="flower_detail.php?id=<?php echo $flower['id']; ?>" class="btn btn-outline btn-sm">დეტალურად 👁️</a>
                        </div>
                    </div>
                </div>
                <?php
            }
        } else {
            echo '<p style="text-align: center; width: 100%;">ყვავილები ვერ მოიძებნა.</p>';
        }
        ?>
    </div>
    <div style="text-align: center;">
        <a href="catalog.php" class="btn btn-secondary">ყველა ყვავილის ნახვა ➡️</a>
    </div>
</section>

<section class="section-padding glass" style="margin-top: 2rem; padding: 3rem 2rem; border-radius: var(--radius-lg);">
    <h2 class="section-title center-title">ჩვენი უპირატესობები</h2>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; text-align: center; margin-top: 2rem;">
        <div>
            <span style="font-size: 3rem;">🚚</span>
            <h3 style="margin: 1rem 0 0.5rem 0;">სწრაფი მიწოდება</h3>
            <p style="color: var(--gray); font-size: 0.9rem;">მიწოდება თბილისის მასშტაბით შეკვეთიდან სულ რაღაც 2 საათში.</p>
        </div>
        <div>
            <span style="font-size: 3rem;">✨</span>
            <h3 style="margin: 1rem 0 0.5rem 0;">უახლესი ყვავილები</h3>
            <p style="color: var(--gray); font-size: 0.9rem;">ყოველდღიურად ახალი ყვავილების მიღება ჰოლანდიიდან.</p>
        </div>
        <div>
            <span style="font-size: 3rem;">🛡️</span>
            <h3 style="margin: 1rem 0 0.5rem 0;">უსაფრთხო გადახდა</h3>
            <p style="color: var(--gray); font-size: 0.9rem;">უსაფრთხო ონლაინ გადახდა შეკვეთის გაფორმებისას.</p>
        </div>
    </div>
</section>

<?php
require_once 'footer.php';
?>
