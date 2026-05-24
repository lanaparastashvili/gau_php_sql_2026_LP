<?php

require_once 'header.php';

if (!isset($conn)) {
    $conn = null;
}

if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$username = $email = '';
$errors = [];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];


    if (empty($username)) {
        $errors[] = "მომხმარებლის სახელი აუცილებელია!";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "არასწორი ელ. ფოსტის ფორმატი!";
    }
    if (strlen($password) < 6) {
        $errors[] = "პაროლი უნდა შედგებოდეს მინიმუმ 6 სიმბოლოსგან!";
    }
    if ($password !== $confirm_password) {
        $errors[] = "პაროლები არ ემთხვევა ერთმანეთს!";
    }


    if (empty($errors)) {
        $check_query = "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1";
        $stmt = $conn ? mysqli_prepare($conn, $check_query) : null;

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ss", $username, $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) > 0) {
                $errors[] = "მომხმარებლის სახელი ან ელ. ფოსტა უკვე დაკავებულია!";
            }
            mysqli_stmt_close($stmt);
        } else {
            $errors[] = "დაცვა: მონაცემთა ბაზის კავშირდება ვერ მიმდინარეობს.";
        }
    }


    if (empty($errors)) {

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'customer';

        $insert_query = "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)";
        $stmt = $conn ? mysqli_prepare($conn, $insert_query) : null;

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssss", $username, $email, $hashed_password, $role);
            if (mysqli_stmt_execute($stmt)) {

                $user_id = mysqli_stmt_insert_id($stmt);
                $_SESSION['user_name'] = $username;
                $_SESSION['user_role'] = $role;
                $_SESSION['success_msg'] = "რეგისტრაცია წარმატებით დასრულდა! კეთილი იყოს თქვენი მობრძანება.";

                header("Location: index.php");
                exit;
            } else {
                $errors[] = "რეგისტრაციისას დაფიქსირდა შეცდომა. სცადეთ მოგვიანებით.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<div class="auth-wrapper glass">
    <h2 class="auth-title">რეგისტრაცია 🌸</h2>


    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" style="flex-direction: column; align-items: flex-start; gap: 0.5rem;">
            <?php foreach ($errors as $error): ?>
                <div>• <?php echo htmlspecialchars($error); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="register.php" method="POST">
        <div class="form-group">
            <label for="username">მომხმარებლის სახელი (Username):</label>
            <input type="text" name="username" id="username" class="form-control" value="<?php echo htmlspecialchars($username); ?>" required>
        </div>

        <div class="form-group">
            <label for="email">ელ. ფოსტა (Email):</label>
            <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>
        </div>

        <div class="form-group">
            <label for="password">პაროლი:</label>
            <input type="password" name="password" id="password" class="form-control" placeholder="მინიმუმ 6 სიმბოლო" required>
        </div>

        <div class="form-group">
            <label for="confirm_password">გაიმეორეთ პაროლი:</label>
            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">რეგისტრაცია ✨</button>
    </form>

    <div class="auth-links">
        უკვე გაქვთ ანგარიში? <a href="login.php">შესვლა</a>
    </div>
</div>

<?php
require_once 'footer.php';
?>