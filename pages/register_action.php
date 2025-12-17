<?php
session_start();
include '../config.php';

// Simple registration handler
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /index.php');
    exit;
}

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';

$errors = [];
if ($name === '') $errors[] = 'Vui lòng nhập họ tên.';
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ.';
// phone validation: digits, allow +, spaces, -, between 7 and 15 digits
$digits = preg_replace('/[^0-9]/', '', $phone);
if ($phone === '' || strlen($digits) < 7 || strlen($digits) > 15) $errors[] = 'Số điện thoại không hợp lệ.';
if (strlen($password) < 6) $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
if ($password !== $confirm) $errors[] = 'Xác nhận mật khẩu không trùng khớp.';

if (!empty($errors)) {
    $_SESSION['reg_errors'] = $errors;
    header('Location: /index.php');
    exit;
}

// Ensure users table exists
// Ensure users table exists (add phone column)
$create = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(191) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    phone VARCHAR(32) DEFAULT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
@mysqli_query($conn, $create);

// Normalize email to lowercase for consistency and comparison
$email_norm = mb_strtolower($email);

// Block registration using the hardcoded admin email
$adminEmail = 'admin@gmail.com';
if ($email_norm === mb_strtolower($adminEmail)) {
    $_SESSION['reg_errors'] = ['Email này không được sử dụng.'];
    header('Location: /index.php');
    exit;
}

// Check existing email using prepared statement (catches admin email too)
$stmt = $conn->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
if ($stmt) {
    $stmt->bind_param('s', $email_norm);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) {
        $_SESSION['reg_errors'] = ['Email đã tồn tại. Hãy đăng nhập hoặc dùng email khác.'];
        header('Location: /index.php');
        exit;
    }
    $stmt->close();
} else {
    // fallback to simple query if prepare fails
    $safeEmail = mysqli_real_escape_string($conn, $email_norm);
    $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$safeEmail' LIMIT 1");
    if ($check && mysqli_num_rows($check) > 0) {
        $_SESSION['reg_errors'] = ['Email đã tồn tại. Hãy đăng nhập hoặc dùng email khác.'];
        header('Location: /index.php');
        exit;
    }
}

// Check phone duplicate (normalize digits and use prepared statement)
$phoneSafe = $digits;
$stmt2 = $conn->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1');
if ($stmt2) {
    $stmt2->bind_param('s', $phoneSafe);
    $stmt2->execute();
    $r2 = $stmt2->get_result();
    if ($r2 && $r2->num_rows > 0) {
        $_SESSION['reg_errors'] = ['Số điện thoại đã được đăng ký. Vui lòng dùng số khác.'];
        header('Location: /index.php');
        exit;
    }
    $stmt2->close();
} else {
    $phoneEsc = mysqli_real_escape_string($conn, $phoneSafe);
    $checkPhone = mysqli_query($conn, "SELECT id FROM users WHERE phone = '$phoneEsc' LIMIT 1");
    if ($checkPhone && mysqli_num_rows($checkPhone) > 0) {
        $_SESSION['reg_errors'] = ['Số điện thoại đã được đăng ký. Vui lòng dùng số khác.'];
        header('Location: /index.php');
        exit;
    }
}

// store phone normalized digits only and insert using prepared statement
$hash = password_hash($password, PASSWORD_DEFAULT);
$nameSafe = $name;
$stmt3 = $conn->prepare('INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)');
if ($stmt3) {
    $stmt3->bind_param('ssss', $nameSafe, $email_norm, $phoneSafe, $hash);
    if (!$stmt3->execute()) {
        $_SESSION['reg_errors'] = ['Không thể lưu tài khoản. Vui lòng thử lại sau.'];
        header('Location: /index.php');
        exit;
    }
    $stmt3->close();
} else {
    // fallback to original insert
    $safeEmail = mysqli_real_escape_string($conn, $email_norm);
    $phoneEsc = mysqli_real_escape_string($conn, $phoneSafe);
    $nameEsc = mysqli_real_escape_string($conn, $nameSafe);
    $insert = mysqli_query($conn, "INSERT INTO users (name, email, phone, password) VALUES ('$nameEsc', '$safeEmail', '$phoneEsc', '$hash')");
    if (!$insert) {
        $_SESSION['reg_errors'] = ['Không thể lưu tài khoản. Vui lòng thử lại sau.'];
        header('Location: /index.php');
        exit;
    }
}

$uid = mysqli_insert_id($conn);
// Show success message but do NOT log in
$_SESSION['reg_success'] = 'Đăng ký thành công! Vui lòng đăng nhập.';
header('Location: /index.php');
exit;
