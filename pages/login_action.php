<?php
session_start();
include '../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /index.php');
    exit;
}

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

// admin hardcoded credentials
$adminEmail = 'admin@gmail.com';
$adminPassword = '123456';

if ($email === '' || $password === '') {
    $_SESSION['login_error'] = 'Vui lòng nhập email và mật khẩu.';
    header('Location: /index.php');
    exit;
}

// If admin credentials, create admin session and redirect to dashboard
if ($email === $adminEmail && $password === $adminPassword) {
    $_SESSION['user'] = ['id' => 0, 'name' => 'Administrator', 'email' => $adminEmail, 'role' => 'admin'];
    header('Location: /pages/admin/dashboard.php');
    exit;
}

$safeEmail = mysqli_real_escape_string($conn, $email);
$res = mysqli_query($conn, "SELECT id, name, email, password FROM users WHERE email = '$safeEmail' LIMIT 1");
if (!$res || mysqli_num_rows($res) === 0) {
    $_SESSION['login_error'] = 'Email hoặc mật khẩu không đúng.';
    header('Location: /index.php');
    exit;
}

$row = mysqli_fetch_assoc($res);
if (!password_verify($password, $row['password'])) {
    $_SESSION['login_error'] = 'Email hoặc mật khẩu không đúng.';
    header('Location: /index.php');
    exit;
}

// success
$_SESSION['user'] = ['id' => $row['id'], 'name' => $row['name'], 'email' => $row['email'], 'role' => 'user'];
$_SESSION['login_success'] = 'Đăng nhập thành công.';

// Load cart from database for this user
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$user_id = $row['id'];
$cart_query = "SELECT product_id, quantity FROM cart_items WHERE user_id = ?";
$cart_stmt = $conn->prepare($cart_query);
$cart_stmt->bind_param('i', $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();

while ($cart_row = $cart_result->fetch_assoc()) {
    // For now, store product_id -> quantity. Full details will be loaded from products table when displaying
    $cart_key = $cart_row['product_id'];
    $_SESSION['cart'][$cart_key] = [
        'product_id' => $cart_row['product_id'],
        'quantity' => $cart_row['quantity']
    ];
}
$cart_stmt->close();

// Redirect to saved return URL or homepage
$redirect_url = isset($_SESSION['return_after_login']) ? $_SESSION['return_after_login'] : '/index.php';
unset($_SESSION['return_after_login']);
header('Location: ' . $redirect_url);
exit;
