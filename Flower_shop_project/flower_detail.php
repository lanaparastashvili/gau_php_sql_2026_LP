<?php
// flower_detail.php - ყვავილის დეტალური გვერდი და რევიუები
require_once 'header.php';
if (!isset($conn)) {
    require_once 'db.php';
}

// 1. ყვავილის ID-ის მიღება და ვალიდაცია
$flower_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($flower_id <= 0) {
    echo '<h2>არასწორი ყვავილის ID!</h2><a href="catalog.php" class="btn btn-primary">უკან კატალოგში</a>';
    require_once 'footer.php';
    exit;
}

// 2. რევიუს/კომენტარის დამატების ლოგიკა (თუ ფორმა გაიგზავნა POST-ით)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isLoggedIn()) {
        $_SESSION['error_msg'] = "კომენტარის დასაწერად საჭიროა ავტორიზაცია!";
        header("Location: login.php");
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 5;
    $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

    if ($rating < 1 || $rating > 5) {
        $rating = 5;
    }

    if (empty($comment)) {
        $_SESSION['error_msg'] = "გთხოვთ, შეავსოთ კომენტარის ველი!";
    } else {
        // რევიუს ჩაწერა MySQL-ში (prepared statement)
        $review_insert_query = "INSERT INTO reviews (flower_id, user_id, rating, comment) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $review_insert_query);
        mysqli_stmt_bind_param($stmt, "iiis", $flower_id, $user_id, $rating, $comment);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success_msg'] = "თქვენი შეფასება წარმატებით დაემატა!";
        } else {
            $_SESSION['error_msg'] = "შეფასების დამატება ვერ მოხერხდა.";
        }
        mysqli_stmt_close($stmt);
    }
    // გადამისამართება იგივე გვერდზე გვერდის გადატვირთვის თავიდან ასაცილებლად
    header("Location: flower_detail.php?id=" . $flower_id);
    exit;
}

// 3. ყვავილის დეტალების წამოღება (Joins Table 2: flowers და Table 1: categories)
$flower_query = "SELECT f.*, c.name as category_name 
                 FROM flowers f 
                 JOIN categories c ON f.category_id = c.id 
                 WHERE f.id = $flower_id";
$flower_result = mysqli_query($conn, $flower_query);
$flower = mysqli_fetch_assoc($flower_result);

if (!$flower) {
    echo '<div class="empty-state glass"><h2>ყვავილი ვერ მოიძებნა!</h2><br><a href="catalog.php" class="btn btn-primary">უკან კატალოგში</a></div>';
    require_once 'footer.php';
    exit;
}

// 4. ყვავილის რევიუების/კომენტარების წამოღება (Joins Table 6: reviews და Table 3: users)
$reviews_query = "SELECT r.*, u.username 
                  FROM reviews r 
                  JOIN users u ON r.user_id = u.id 
                  WHERE r.flower_id = $flower_id 
                  ORDER BY r.created_at DESC";
$reviews_result = mysqli_query($conn, $reviews_query);

// რეიტინგის საშუალოს გამოთვლა
$avg_rating_query = "SELECT AVG(rating) as avg_rating, COUNT(id) as total_reviews FROM reviews WHERE flower_id = $flower_id";
$avg_result = mysqli_query($conn, $avg_rating_query);
$avg_data = mysqli_fetch_assoc($avg_result);
$avg_rating = round($avg_data['avg_rating'], 1);
$total_reviews = $avg_data['total_reviews'];
?>

<!-- ყვავილის დეტალების სექცია -->
<div class="detail-wrapper glass">
    <!-- სურათი -->
    <div class="detail-image">
        <img src="assets/images/<?php echo !empty($flower['image_url']) ? htmlspecialchars($flower['image_url']) : 'default_flower.jpg'; ?>"
            alt="<?php echo htmlspecialchars($flower['name']); ?>"
            onerror="this.src='https://images.unsplash.com/photo-1561181286-d3fee7d55364?auto=format&fit=crop&w=600&q=80'">
    </div>

    <!-- ინფორმაცია -->
    <div class="detail-info">
        <span class="detail-category"><?php echo htmlspecialchars($flower['category_name']); ?></span>
        <h1 class="detail-title"><?php echo htmlspecialchars($flower['name']); ?></h1>

        <!-- რეიტინგი -->
        <div class="detail-rating">
            <span class="stars">
                <?php
                $full_stars = floor($avg_rating);
                for ($i = 1; $i <= 5; $i++) {
                    if ($i <= $full_stars) {
                        echo '★';
                    } else {
                        echo '☆';
                    }
                }
                ?>
            </span>
            <span style="font-size: 0.9rem; color: var(--gray); font-weight: 500;">
                (<?php echo $total_reviews > 0 ? "$avg_rating / 5 - $total_reviews შეფასება" : "შეფასებების გარეშე"; ?>)
            </span>
        </div>

        <div class="detail-price"><?php echo number_format($flower['price'], 2); ?> ₾</div>
        <p class="detail-desc"><?php echo htmlspecialchars($flower['description']); ?></p>

        <div class="detail-meta">
            <div class="detail-meta-item">
                <span>ხელმისაწვდომია:</span>
                <strong><?php echo $flower['stock'] > 0 ? $flower['stock'] . ' ცალი' : '<span style="color: #e63946;">მარაგი ამოიწურა</span>'; ?></strong>
            </div>
            <div class="detail-meta-item">
                <span>მიწოდება:</span>
                <strong>თბილისის მასშტაბით</strong>
            </div>
        </div>

        <!-- კალათაში დამატება -->
        <?php if ($flower['stock'] > 0): ?>
            <form action="cart.php?action=add" method="POST" class="detail-actions">
                <input type="hidden" name="flower_id" value="<?php echo $flower['id']; ?>">
                <input type="number" name="quantity" class="qty-input" value="1" min="1" max="<?php echo $flower['stock']; ?>">
                <button type="submit" class="btn btn-primary" style="flex: 1;">კალათაში დამატება 🛒</button>
            </form>
        <?php else: ?>
            <button class="btn btn-secondary" style="width: 100%; cursor: not-allowed;" disabled>დროებით მიუწვდომელია 🚫</button>
        <?php endif; ?>
    </div>
</div>

<!-- შეფასებებისა და კომენტარების სექცია (Table 6: reviews) -->
<div class="reviews-section">
    <h2 class="section-title">მომხმარებელთა შეფასებები (<?php echo $total_reviews; ?>)</h2>

    <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 2rem;">
        <!-- შეფასების დაწერის ფორმა -->
        <div>
            <div class="review-form glass">
                <h3 style="margin-bottom: 1rem;">დატოვეთ შეფასება</h3>

                <?php if (isLoggedIn()): ?>
                    <form action="flower_detail.php?id=<?php echo $flower['id']; ?>" method="POST">
                        <input type="hidden" name="submit_review" value="1">

                        <!-- ვარსკვლავების არჩევა -->
                        <div class="form-group">
                            <label>რეიტინგი:</label>
                            <div class="rating-select" id="ratingSelect">
                                <span class="rating-star active" data-value="1" onclick="setRating(1)">★</span>
                                <span class="rating-star active" data-value="2" onclick="setRating(2)">★</span>
                                <span class="rating-star active" data-value="3" onclick="setRating(3)">★</span>
                                <span class="rating-star active" data-value="4" onclick="setRating(4)">★</span>
                                <span class="rating-star active" data-value="5" onclick="setRating(5)">★</span>
                            </div>
                            <input type="hidden" name="rating" id="ratingInput" value="5">
                        </div>

                        <!-- კომენტარი -->
                        <div class="form-group">
                            <label for="comment">კომენტარი:</label>
                            <textarea name="comment" id="comment" rows="4" class="form-control" placeholder="დაწერეთ თქვენი აზრი ყვავილზე..." required></textarea>
                        </div>

                        <button type="submit" class="btn btn-secondary btn-sm" style="width: 100%;">შეფასების გაგზავნა ✍️</button>
                    </form>
                <?php else: ?>
                    <p style="color: var(--gray); font-size: 0.95rem; text-align: center; padding: 1rem 0;">
                        შეფასების დასატოვებლად გთხოვთ გაიაროთ
                        <a href="login.php" style="color: var(--primary); font-weight: 700; text-decoration: underline;">ავტორიზაცია</a> ან
                        <a href="register.php" style="color: var(--primary); font-weight: 700; text-decoration: underline;">რეგისტრაცია</a>.
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- რევიუების სია -->
        <div>
            <div class="reviews-list">
                <?php
                if ($reviews_result && mysqli_num_rows($reviews_result) > 0) {
                    while ($review = mysqli_fetch_assoc($reviews_result)) {
                ?>
                        <div class="review-item glass">
                            <div class="review-header">
                                <div>
                                    <span class="review-user">👤 <?php echo htmlspecialchars($review['username']); ?></span>
                                    <span class="stars" style="margin-left: 0.75rem;">
                                        <?php
                                        for ($i = 1; $i <= 5; $i++) {
                                            echo $i <= $review['rating'] ? '★' : '☆';
                                        }
                                        ?>
                                    </span>
                                </div>
                                <span class="review-date"><?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?></span>
                            </div>
                            <p class="review-comment"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                        </div>
                    <?php
                    }
                } else {
                    ?>
                    <div class="glass" style="text-align: center; padding: 3rem 1.5rem; color: var(--gray);">
                        <p style="font-size: 1.1rem; font-weight: 500;">ამ ყვავილზე შეფასება ჯერ არ არის დაწერილი.</p>
                        <p style="font-size: 0.85rem; margin-top: 0.5rem;">იყავი პირველი ვინც შეაფასებს!</p>
                    </div>
                <?php
                }
                ?>
            </div>
        </div>
    </div>
</div>

<script>
    // რეიტინგის ვარსკვლავების ინტერაქტიულობა (JS)
    function setRating(val) {
        document.getElementById('ratingInput').value = val;
        const stars = document.querySelectorAll('#ratingSelect .rating-star');
        stars.forEach(star => {
            const starVal = parseInt(star.getAttribute('data-value'));
            if (starVal <= val) {
                star.classList.add('active');
            } else {
                star.classList.remove('active');
            }
        });
    }
</script>

<?php
require_once 'footer.php';
?>