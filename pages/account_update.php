<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../config.php';

if (empty($_SESSION['user'])) {
    header('Location: /index.php');
    exit;
}

$uid = intval($_SESSION['user']['id']);
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$current = $_POST['current_password'] ?? '';
$new = $_POST['new_password'] ?? '';
$newc = $_POST['new_confirm'] ?? '';

$errors = [];
if ($name === '') $errors[] = 'Họ tên không được để trống.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ.';
$phone_digits = preg_replace('/\D+/', '', $phone);
if (strlen($phone_digits) < 7 || strlen($phone_digits) > 15) $errors[] = 'Số điện thoại không hợp lệ.';
if ($current === '') $errors[] = 'Vui lòng nhập mật khẩu hiện tại để xác nhận.';

if (!empty($errors)) {
    $_SESSION['account_err'] = implode(' ', $errors);
    header('Location: /index.php');
    exit;
}

// fetch current hash
$stmt = $conn->prepare('SELECT password, email FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $uid);
$stmt->execute();
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) {
    $_SESSION['account_err'] = 'Người dùng không tồn tại.';
    header('Location: /index.php');
    exit;
}
$row = $res->fetch_assoc();
$stmt->close();

if (!password_verify($current, $row['password'])) {
    $_SESSION['account_err'] = 'Mật khẩu hiện tại không đúng.';
    header('Location: /index.php');
    exit;
}

// check email uniqueness if changed
if ($email !== $row['email']) {
    // Block changing an account email to the hard-coded admin email
    $adminEmail = 'admin@gmail.com';
    if (mb_strtolower($email) === mb_strtolower($adminEmail)) {
        $_SESSION['account_err'] = 'Email này không được sử dụng.';
        header('Location: /index.php');
        exit;
    }
    $s2 = $conn->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
    $s2->bind_param('si', $email, $uid);
    $s2->execute();
    $r2 = $s2->get_result();
    if ($r2 && $r2->num_rows > 0) {
        $_SESSION['account_err'] = 'Email đã được sử dụng bởi tài khoản khác.';
        header('Location: /index.php');
        exit;
    }
    $s2->close();
}

// check phone uniqueness if changed
// (normalize digits and compare with stored phone below)
// phone digits already computed earlier in $phone_digits
// fetch current phone for comparison
$s3 = $conn->prepare('SELECT phone FROM users WHERE id = ? LIMIT 1');
$s3->bind_param('i', $uid);
$s3->execute();
$r3 = $s3->get_result();
$current_phone = '';
if ($r3 && $r3->num_rows > 0) {
    $row2 = $r3->fetch_assoc();
    $current_phone = preg_replace('/\D+/', '', $row2['phone'] ?? '');
}
$s3->close();

if ($phone_digits !== '' && $phone_digits !== $current_phone) {
    $s4 = $conn->prepare('SELECT id FROM users WHERE phone = ? AND id != ? LIMIT 1');
    $s4->bind_param('si', $phone_digits, $uid);
    $s4->execute();
    $r4 = $s4->get_result();
    if ($r4 && $r4->num_rows > 0) {
        $_SESSION['account_err'] = 'Số điện thoại đã được sử dụng bởi tài khoản khác.';
        header('Location: /index.php');
        exit;
    }
    $s4->close();
}

$update_password = false;
if ($new !== '') {
    if (strlen($new) < 6) {
        $_SESSION['account_err'] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        header('Location: /index.php');
        exit;
    }
    if ($new !== $newc) {
        $_SESSION['account_err'] = 'Xác nhận mật khẩu mới không khớp.';
        header('Location: /index.php');
        exit;
    }
    $new_hash = password_hash($new, PASSWORD_DEFAULT);
    $update_password = true;
}

if ($update_password) {
    $u = $conn->prepare('UPDATE users SET name = ?, email = ?, phone = ?, password = ? WHERE id = ?');
    $u->bind_param('ssssi', $name, $email, $phone_digits, $new_hash, $uid);
} else {
    $u = $conn->prepare('UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?');
    $u->bind_param('sssi', $name, $email, $phone_digits, $uid);
}

if ($u->execute()) {
    // update session
    $_SESSION['user']['name'] = $name;
    $_SESSION['user']['email'] = $email;
    $_SESSION['user']['phone'] = $phone_digits;
    $_SESSION['account_msg'] = 'Cập nhật thông tin thành công.';
} else {
    $_SESSION['account_err'] = 'Có lỗi khi cập nhật thông tin.';
}
$u->close();

header('Location: /index.php');
exit;
