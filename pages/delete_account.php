<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../config.php';

if (empty($_SESSION['user'])) {
    header('Location: /index.php');
    exit;
}

$uid = intval($_SESSION['user']['id']);
$password = $_POST['password_confirm'] ?? '';

if ($password === '') {
    $_SESSION['account_err'] = 'Vui lòng nhập mật khẩu để xác nhận.';
    header('Location: /index.php');
    exit;
}

$stmt = $conn->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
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

if (!password_verify($password, $row['password'])) {
    $_SESSION['account_err'] = 'Mật khẩu không đúng.';
    header('Location: /index.php');
    exit;
}

// delete user (cascade rules in schema should handle related rows)
$d = $conn->prepare('DELETE FROM users WHERE id = ?');
$d->bind_param('i', $uid);
$ok = $d->execute();
$d->close();

// destroy session and inform user
session_unset();
session_destroy();

if ($ok) {
    echo '<script>alert("Tài khoản đã bị xóa."); window.location.href="/index.php";</script>';
} else {
    // if deletion failed, start session again to show error
    session_start();
    $_SESSION['account_err'] = 'Có lỗi khi xóa tài khoản.';
    header('Location: /index.php');
}
exit;
