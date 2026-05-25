<?php
// checkout.php - შეკვეთის გაფორმება
require_once 'header.php';

// Ensure database connection is available
if (!isset($conn)) {
    $dbFile = __DIR__ . '/db.php';
    if (file_exists($dbFile)) {
        require_once $dbFile;
    } else {
        $conn = mysqli_connect('localhost', 'root', '', 'flower_shop_project');
        if (!$conn) {
            die('Database connection failed: ' . mysqli_connect_error());
        }
    }
}

// 1. მომხმარებლის ავტორიზაციის შემოწმება
if (!isLoggedIn()) {
    $_SESSION['error_msg'] = "შეკვეთის გასაფორმებლად გთხოვთ გაიაროთ ავტორიზაცია!";
    header("Location: login.php");
    exit;
}

// 2. კალათის ცარიელობის შემოწმება
if (empty($_SESSION['cart'])) {
    $_SESSION['error_msg'] = "თქვენი კალათა ცარიელია!";
    header("Location: catalog.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$errors = [];
$order_placed = false;
$order_id = 0;

// კალათაში არსებული ყვავილების ინფორმაციის და ჯამური თანხის გამოთვლა
$ids = array_map('intval', array_keys($_SESSION['cart']));
$ids_imploded = implode(',', $ids);
$cart_query = "SELECT * FROM flowers WHERE id IN ($ids_imploded)";
$cart_result = mysqli_query($conn, $cart_query);

$flowers_in_cart = [];
$grand_total = 0;

if ($cart_result) {
    while ($flower = mysqli_fetch_assoc($cart_result)) {
        $qty = $_SESSION['cart'][$flower['id']];
        $flower['order_qty'] = $qty;
        $flower['subtotal'] = $flower['price'] * $qty;
        $grand_total += $flower['subtotal'];
        $flowers_in_cart[] = $flower;
    }
}

// 3. შეკვეთის გაფორმების POST ლოგიკა
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order'])) {

    // ა) გადავამოწმოთ, ხომ არ აღემატება კალათაში არსებული რაოდენობა ბაზაში არსებულ მარაგს
    foreach ($flowers_in_cart as $flower) {
        if ($flower['order_qty'] > $flower['stock']) {
            $errors[] = "სამწუხაროდ, ყვავილზე «" . $flower['name'] . "» მარაგი არ არის საკმარისი! (ხელმისაწვდომია: " . $flower['stock'] . ")";
        }
    }

    if (empty($errors)) {
        // ბ) შეკვეთის თავფურცლის ჩაწერა (Table 4: orders)
        $status = 'Pending';
        $order_insert_query = "INSERT INTO orders (user_id, total_price, status) VALUES ($user_id, $grand_total, '$status')";
        if (mysqli_query($conn, $order_insert_query)) {
            $order_id = mysqli_insert_id($conn);

            // გ) თითოეული ნივთის ჩაწერა (Table 5: order_items) და მარაგების შემცირება (Table 2: flowers)
            foreach ($flowers_in_cart as $flower) {
                $flower_id = (int)$flower['id'];
                $quantity = (int)$flower['order_qty'];
                $price = (float)$flower['price'];

                $item_insert_query = "INSERT INTO order_items (order_id, flower_id, quantity, price) VALUES ($order_id, $flower_id, $quantity, $price)";
                mysqli_query($conn, $item_insert_query);

                $stock_update_query = "UPDATE flowers SET stock = stock - $quantity WHERE id = $flower_id";
                mysqli_query($conn, $stock_update_query);
            }

            // დ) კალათის გასუფთავება
            $_SESSION['cart'] = [];
            $order_placed = true;
            $_SESSION['success_msg'] = "თქვენი შეკვეთა წარმატებით გაიგზავნა!";
        } else {
            $errors[] = "შეკვეთის გაფორმება ვერ მოხერხდა. სცადეთ მოგვიანებით.";
        }
    }
}
?>

<?php if ($order_placed): ?>
    <!-- შეკვეთა წარმატებით გაფორმდა -->
    <div class="empty-state glass animated-fade">
        <div class="empty-icon">🎉🌸</div>
        <h2 style="color: var(--secondary);">გილოცავთ! შეკვეთა მიღებულია.</h2>
        <p style="margin-top: 1rem; font-size: 1.1rem;">თქვენი შეკვეთის ნომერია: <b>#<?php echo $order_id; ?></b></p>
        <p style="color: var(--gray); font-size: 0.95rem; max-width: 500px; margin: 0.5rem auto 1.5rem auto;">
            ჩვენი კურიერი უმოკლეს დროში დაგიკავშირდებათ მითითებულ საკონტაქტო ნომერზე შეკვეთის დეტალების დასაზუსტებლად.
        </p>
        <div>
            
            <a href="catalog.php" class="btn btn-secondary">კატალოგში დაბრუნება 🛍️</a>
        </div>
    </div>
<?php else: ?>
    <!-- შეკვეთის დადასტურების გვერდი -->
    <h2 class="section-title">შეკვეთის დადასტურება</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" style="flex-direction: column; align-items: flex-start; gap: 0.5rem;">
            <?php foreach ($errors as $error): ?>
                <div>• <?php echo htmlspecialchars($error); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 2rem;">
        <!-- შეკვეთის დეტალები -->
        <div class="glass" style="padding: 2rem;">
            <h3 style="margin-bottom: 1.5rem;">შეკვეთაში შესული ყვავილები</h3>
            <table class="cart-table" style="font-size: 0.95rem;">
                <thead>
                    <tr>
                        <th>ყვავილი</th>
                        <th>ფასი</th>
                        <th>რაოდენობა</th>
                        <th>ჯამი</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($flowers_in_cart as $flower): ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($flower['name']); ?></b></td>
                            <td><?php echo number_format($flower['price'], 2); ?> ₾</td>
                            <td><?php echo $flower['order_qty']; ?> ცალი</td>
                            <td style="font-weight: 700; color: var(--primary);"><?php echo number_format($flower['subtotal'], 2); ?> ₾</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid var(--border-color); font-size: 0.95rem; color: var(--gray);">
                <p>💡 <b>მიწოდების პირობები:</b> ყვავილების მიწოდება ხორციელდება თბილისის მასშტაბით შეკვეთიდან მაქსიმუმ 2 საათში. კურიერი გადახდის მეთოდს და მისამართს დააზუსტებს ზარით.</p>
            </div>
        </div>

        <!-- მომხმარებლის ინფორმაცია და გადახდა -->
        <div>
            <div class="glass" style="padding: 2rem; position: sticky; top: 100px;">
                <h3 style="margin-bottom: 1.5rem;">მყიდველის ინფორმაცია</h3>
                <div style="margin-bottom: 1.5rem;">
                    <div style="margin-bottom: 0.75rem; font-size: 0.95rem;">
                        <span style="color: var(--gray);">მომხმარებელი:</span><br>
                        <strong>👤 <?php echo htmlspecialchars($_SESSION['user_name']); ?></strong>
                    </div>
                    <div style="margin-bottom: 0.75rem; font-size: 0.95rem;">
                        <span style="color: var(--gray);">საკონტაქტო ელ. ფოსტა:</span><br>
                        <strong>📧 (წამოღებულია თქვენი პროფილიდან)</strong>
                    </div>
                </div>

                <div style="border-top: 1px solid var(--border-color); padding: 1.5rem 0;">
                    <div class="cart-total-row">
                        <span>ჯამური ღირებულება:</span>
                        <span style="font-weight: 700;"><?php echo number_format($grand_total, 2); ?> ₾</span>
                    </div>
                    <div class="cart-total-row" style="margin-top: 0.5rem;">
                        <span>მიწოდება:</span>
                        <span style="color: var(--secondary); font-weight: 600;">უფასო 🚚</span>
                    </div>
                    <div class="cart-total-row grand-total" style="margin-top: 1rem;">
                        <span>გადასახდელი თანხა:</span>
                        <span><?php echo number_format($grand_total, 2); ?> ₾</span>
                    </div>
                </div>

                <!-- დადასტურების ფორმა -->
                <form action="checkout.php" method="POST">
                    <input type="hidden" name="confirm_order" value="1">
                    <button type="submit" class="btn btn-primary" style="width: 100%; font-size: 1.1rem; padding: 1rem; margin-top: 1rem;">
                        ✅ შეკვეთის დადასტურება
                    </button>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
require_once 'footer.php';
?>