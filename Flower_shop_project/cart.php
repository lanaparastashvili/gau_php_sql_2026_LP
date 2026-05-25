<?php
// cart.php - კალათის გვერდი
require_once 'header.php';

// Ensure the database connection is available.
if (!isset($conn)) {
    foreach (['db.php', 'config.php', 'connection.php', 'connect.php'] as $db_file) {
        $path = __DIR__ . '/' . $db_file;
        if (file_exists($path)) {
            require_once $path;
            break;
        }
    }

    // Some bootstrap files use alternative connection variable names.
    if (!isset($conn)) {
        if (isset($connection)) {
            $conn = $connection;
        } elseif (isset($db_connection)) {
            $conn = $db_connection;
        } elseif (isset($mysqli)) {
            $conn = $mysqli;
        } elseif (isset($db)) {
            $conn = $db;
        }
    }
}

if (!isset($conn)) {
    die('Database connection is not available.');
}

// კალათის სესიის მასივის ინიციალიზაცია (თუ არ არსებობს)
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. კალათაში ახალი ყვავილის დამატება
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $flower_id = isset($_POST['flower_id']) ? (int)$_POST['flower_id'] : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

    if ($flower_id > 0 && $quantity > 0) {
        // მარაგის გადამოწმება ბაზაში
        $stock_query = "SELECT stock, name FROM flowers WHERE id = $flower_id";
        $res = mysqli_query($conn, $stock_query);
        $flower = mysqli_fetch_assoc($res);

        if ($flower) {
            $current_in_cart = isset($_SESSION['cart'][$flower_id]) ? $_SESSION['cart'][$flower_id] : 0;
            $new_quantity = $current_in_cart + $quantity;

            if ($new_quantity <= $flower['stock']) {
                $_SESSION['cart'][$flower_id] = $new_quantity;
                $_SESSION['success_msg'] = "«" . htmlspecialchars($flower['name']) . "» წარმატებით დაემატა კალათაში!";
            } else {
                $_SESSION['error_msg'] = "ვერ დაემატა. კალათაში უკვე გაქვთ მაქსიმალური ხელმისაწვდომი რაოდენობა (" . $flower['stock'] . " ცალი)!";
            }
        }
    }
    header("Location: cart.php");
    exit;
}

// 2. კალათაში რაოდენობის განახლება (Update)
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantities = isset($_POST['qty']) ? $_POST['qty'] : [];

    foreach ($quantities as $flower_id => $qty) {
        $flower_id = (int)$flower_id;
        $qty = (int)$qty;

        if ($flower_id > 0) {
            if ($qty <= 0) {
                unset($_SESSION['cart'][$flower_id]);
            } else {
                // მარაგი
                $stock_query = "SELECT stock FROM flowers WHERE id = $flower_id";
                $res = mysqli_query($conn, $stock_query);
                $flower = mysqli_fetch_assoc($res);

                if ($flower) {
                    if ($qty <= $flower['stock']) {
                        $_SESSION['cart'][$flower_id] = $qty;
                    } else {
                        $_SESSION['cart'][$flower_id] = $flower['stock'];
                        $_SESSION['error_msg'] = "ზოგიერთი ყვავილის რაოდენობა შემცირდა მარაგის მაქსიმუმამდე!";
                    }
                }
            }
        }
    }
    $_SESSION['success_msg'] = "კალათა წარმატებით განახლდა.";
    header("Location: cart.php");
    exit;
}

// 3. პროდუქტის წაშლა კალათიდან (Remove)
if ($action === 'remove') {
    $flower_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($flower_id > 0 && isset($_SESSION['cart'][$flower_id])) {
        unset($_SESSION['cart'][$flower_id]);
        $_SESSION['success_msg'] = "ყვავილი წაიშალა კალათიდან.";
    }
    header("Location: cart.php");
    exit;
}

// 4. კალათის სრული გასუფთავება (Clear)
if ($action === 'clear') {
    $_SESSION['cart'] = [];
    $_SESSION['success_msg'] = "კალათა სრულად გასუფთავდა.";
    header("Location: cart.php");
    exit;
}
?>

<h2 class="section-title">თქვენი კალათა</h2>

<?php if (empty($_SESSION['cart'])): ?>
    <!-- თუ კალათა ცარიელია -->
    <div class="empty-state glass">
        <div class="empty-icon"></div>
        <h2>თქვენი კალათა ცარიელია</h2>
        <p>დაათვალიერეთ ჩვენი კატალოგი და შეარჩიეთ ულამაზესი ყვავილები.</p>
        <a href="catalog.php" class="btn btn-primary">ყვავილების არჩევა</a>
    </div>
<?php else: ?>
    <!-- თუ კალათა არ არის ცარიელი -->
    <form action="cart.php?action=update" method="POST" class="glass" style="padding: 2rem; border-radius: var(--radius-lg);">
        <table class="cart-table">
            <thead>
                <tr>
                    <th>ყვავილი</th>
                    <th>ფასი</th>
                    <th>რაოდენობა</th>
                    <th>ჯამი</th>
                    <th>მოქმედება</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $grand_total = 0;
                // პროდუქტების ID-ების მასივის მიღება
                $ids = array_map('intval', array_keys($_SESSION['cart']));
                $ids_imploded = implode(',', $ids);

                // ბაზიდან ყვავილების ინფორმაციის წამოღება (ინფორმაცია Table 2-დან)
                $cart_query = "SELECT f.*, c.name as category_name 
                               FROM flowers f 
                               JOIN categories c ON f.category_id = c.id 
                               WHERE f.id IN ($ids_imploded)";
                $cart_result = mysqli_query($conn, $cart_query);

                if ($cart_result) {
                    while ($flower = mysqli_fetch_assoc($cart_result)) {
                        $qty = $_SESSION['cart'][$flower['id']];
                        $subtotal = $flower['price'] * $qty;
                        $grand_total += $subtotal;
                ?>
                        <tr>
                            <td>
                                <div class="cart-product">
                                    <img src="assets/images/<?php echo !empty($flower['image_url']) ? htmlspecialchars($flower['image_url']) : 'default_flower.jpg'; ?>"
                                        class="cart-product-img"
                                        alt="<?php echo htmlspecialchars($flower['name']); ?>"
                                        onerror="this.src='https://images.unsplash.com/photo-1561181286-d3fee7d55364?auto=format&fit=crop&w=100&q=80'">
                                    <div>
                                        <h4 style="font-weight: 700;"><?php echo htmlspecialchars($flower['name']); ?></h4>
                                        <span style="font-size: 0.8rem; color: var(--gray);"><?php echo htmlspecialchars($flower['category_name']); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td style="font-weight: 600;"><?php echo number_format($flower['price'], 2); ?> ₾</td>
                            <td>
                                <!-- რაოდენობის შეყვანა -->
                                <input type="number" name="qty[<?php echo $flower['id']; ?>]"
                                    class="qty-input" style="padding: 0.4rem;"
                                    value="<?php echo $qty; ?>" min="1" max="<?php echo $flower['stock']; ?>">
                                <span style="font-size: 0.75rem; display: block; color: var(--gray); margin-top: 0.25rem;">მაქს: <?php echo $flower['stock']; ?></span>
                            </td>
                            <td style="font-weight: 700; color: var(--primary);"><?php echo number_format($subtotal, 2); ?> ₾</td>
                            <td>
                                <a href="cart.php?action=remove&id=<?php echo $flower['id']; ?>" class="btn btn-danger btn-sm" style="padding: 0.3rem 0.6rem;">❌ წაშლა</a>
                            </td>
                        </tr>
                <?php
                    }
                }
                ?>
            </tbody>
        </table>

        <!-- კალათის მართვის ღილაკები -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
            <div>
                <a href="catalog.php" class="btn btn-outline">🛒 შოპინგის გაგრძელება</a>
                <a href="cart.php?action=clear" class="btn btn-danger btn-outline" style="color: #e63946; border-color: #e63946;">🗑️ კალათის დაცლა</a>
            </div>
            <button type="submit" class="btn btn-secondary">🔄 კალათის განახლება</button>
        </div>

        <!-- ჯამური თანხა და ჩექაუთი -->
        <div class="cart-totals glass">
            <h3 style="margin-bottom: 1.5rem; text-align: center;">შეკვეთის ჯამი</h3>
            <div class="cart-total-row">
                <span>პროდუქტების ღირებულება:</span>
                <span><?php echo number_format($grand_total, 2); ?> ₾</span>
            </div>
            <div class="cart-total-row">
                <span>მიწოდება:</span>
                <span style="color: var(--secondary); font-weight: 600;">უფასო 🚚</span>
            </div>
            <div class="cart-total-row grand-total">
                <span>სულ ჯამი:</span>
                <span><?php echo number_format($grand_total, 2); ?> ₾</span>
            </div>

            <a href="checkout.php" class="btn btn-primary" style="width: 100%; margin-top: 1.5rem; font-size: 1.1rem; padding: 1rem;">შეკვეთის გაფორმება 🚀</a>
        </div>
    </form>
<?php endif; ?>

<?php
require_once 'footer.php';
?>