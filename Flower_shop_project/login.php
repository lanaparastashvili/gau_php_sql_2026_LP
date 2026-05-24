<?php
require_once 'header.php';


if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$login_input = '';
$errors = [];

// Ensure $conn is available (header.php may not always provide it)
if (!isset($conn) || !$conn) {
    // Adjust these credentials if your environment uses different values
    $conn = mysqli_connect('localhost', 'root', '', 'flower_shop');
    if (!$conn) {
        die('Database connection error: ' . mysqli_connect_error());
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login_input']); 
    $password = $_POST['password'];

    if (empty($login_input) || empty($password)) {
        $errors[] = "გთხოვთ შეავსოთ ყველა ველი!";
    } else {
        $login_query = "SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $login_query);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ss", $login_input, $login_input);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['success_msg'] = "თქვენ წარმატებით შეხვედით სისტემაში! სასიამოვნო შოპინგს გისურვებთ.";

                if ($user['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            } else {
                $errors[] = "მომხმარებლის სახელი ან პაროლი არასწორია!";
            }
        } else {
            $errors[] = "სისტემური შეცდომა. სცადეთ მოგვიანებით.";
        }
    }
}
?>

<div class="auth-wrapper glass">
    <h2 class="auth-title">ავტორიზაცია 🔐</h2>
    
  
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" style="flex-direction: column; align-items: flex-start; gap: 0.5rem;">
            <?php foreach ($errors as $error): ?>
                <div>• <?php echo htmlspecialchars($error); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <div class="form-group">
            <label for="login_input">მომხმარებლის სახელი ან ელ. ფოსტა:</label>
            <input type="text" name="login_input" id="login_input" class="form-control" value="<?php echo htmlspecialchars($login_input); ?>" required placeholder="Username ან Email">
        </div>
        
        <div class="form-group">
            <label for="password">პაროლი:</label>
            <input type="password" name="password" id="password" class="form-control" required placeholder="••••••••">
        </div>
        
        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">შესვლა 🔑</button>
    </form>
    
    <div class="auth-links">
        ახალი ხართ საიტზე? <a href="register.php">რეგისტრაცია</a>
        <br><br>
        <span style="font-size: 0.8rem; color: var(--gray);">ტესტირებისთვის გამოიყენეთ:<br>
        ადმინი: <b>admin</b> / პაროლი: <b>admin123</b><br>
        მომხმარებელი: <b>nino</b> / პაროლი: <b>admin123</b></span>
    </div>
</div>

<?php
require_once 'footer.php';
?>
