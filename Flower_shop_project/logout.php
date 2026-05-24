<?php
// logout.php - სისტემიდან გამოსვლა
require_once 'config.php';

// სესიის მონაცემების გასუფთავება
$_SESSION = array();

// სესიის ქუქის წაშლა (თუ არსებობს)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// სესიის საბოლოოდ განადგურება
session_destroy();

// ხელახალი სესიის დაწყება უბრალო შეტყობინებისთვის
session_start();
$_SESSION['success_msg'] = "თქვენ წარმატებით გამოხვედით სისტემიდან.";

// გადამისამართება მთავარ გვერდზე
header("Location: index.php");
exit;
?>
