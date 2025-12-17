<?php
if (!ob_get_level()) ob_start();
session_start();
include '../config.php';

// Kiểm tra user đã login hay chưa
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    $_SESSION['login_error'] = 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng';
    // Lưu URL trước đó để quay lại sau khi login
    $return_url = $_POST['return_to'] ?? $_SERVER['HTTP_REFERER'] ?? '../index.php';
    $_SESSION['return_after_login'] = $return_url;
    header('Location: ' . $return_url);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$product_name = isset($_POST['product_name']) ? htmlspecialchars($_POST['product_name']) : '';
$product_price = 0;
if (isset($_POST['product_price']) && $_POST['product_price'] !== '') {
    $product_price = intval($_POST['product_price']);
} elseif (isset($_POST['price']) && $_POST['price'] !== '') {
    $product_price = intval($_POST['price']);
}

$product_img = '';
if (!empty($_POST['product_img'])) {
    $product_img = htmlspecialchars($_POST['product_img']);
} elseif (!empty($_POST['img'])) {
    $product_img = htmlspecialchars($_POST['img']);
} elseif (!empty($_POST['image'])) {
    $product_img = htmlspecialchars($_POST['image']);
}
$size = isset($_POST['size']) ? htmlspecialchars($_POST['size']) : '';
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

if (!$product_id || !$size || $quantity < 1) {
    $_SESSION['error_msg'] = 'Dữ liệu không hợp lệ';
    header('Location: products.php');
    exit;
}

// If some product details were not provided by the client, try to fill from a local sample list
if (empty($product_name) || $product_price == 0 || empty($product_img)) {
    $sampleProducts = [
        1 => ['name' => 'Converse 05 Cao Đen REP', 'price' => 220000, 'img' => 'Cvcao.jpg'],
        2 => ['name' => 'Converse 05 Thấp Đen REP', 'price' => 220000, 'img' => 'Cvthap.jpg'],
        3 => ['name' => 'Giày Asics Court', 'price' => 250000, 'img' => 'Asics.jpg'],
        4 => ['name' => 'Giày MLB LA Kem', 'price' => 320000, 'img' => 'LAtim.jpg'],
        5 => ['name' => 'Giày MLB NY Yankees', 'price' => 320000, 'img' => 'NYden.jpg'],
        6 => ['name' => 'New Balance 300', 'price' => 290000, 'img' => 'NBxanh.jpg'],
        7 => ['name' => 'Giày Thể Thao Nam', 'price' => 280000, 'img' => 'NAden.jpg'],
        8 => ['name' => 'Giày Thể Thao Nữ', 'price' => 310000, 'img' => 'NAxanh.jpg'],
    ];

    if (isset($sampleProducts[$product_id])) {
        $sp = $sampleProducts[$product_id];
        if (empty($product_name)) $product_name = $sp['name'];
        if ($product_price == 0) $product_price = intval($sp['price']);
        if (empty($product_img)) $product_img = $sp['img'];
    }
}

// Initialize cart in session if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Create unique key for cart item (product + size combination)
$cart_key = $product_id . '_' . $size;

// Check available stock for this product size from DB (if possible)
$available = null;
if (isset($conn) && $conn) {
    $ps = $conn->prepare('SELECT sizes, stock FROM products WHERE id = ? LIMIT 1');
    if ($ps) {
        $ps->bind_param('i', $product_id);
        $ps->execute();
        $res = $ps->get_result();
        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $sizesJson = $row['sizes'];
            $stock = isset($row['stock']) ? intval($row['stock']) : 0;
            if (!empty($sizesJson)) {
                $sizesArr = json_decode($sizesJson, true);
                if (is_array($sizesArr) && isset($sizesArr[(string)$size])) {
                    $available = intval($sizesArr[(string)$size]);
                }
            }
            if ($available === null) $available = $stock;
        }
        $ps->close();
    }
}

// If we could determine availability, enforce it
if ($available !== null) {
    $current_in_cart = isset($_SESSION['cart'][$cart_key]) ? intval($_SESSION['cart'][$cart_key]['quantity']) : 0;
    if ($current_in_cart + $quantity > $available) {
        $_SESSION['error_msg'] = 'Số lượng vượt quá tồn kho cho size này';
        // Redirect back to the product page (use referer or return_to)
        $return_url = $_POST['return_to'] ?? $_SERVER['HTTP_REFERER'] ?? 'products.php';
        header('Location: ' . $return_url);
        exit;
    }
}

// Always maintain session cart (for guests and consistency)
if (isset($_SESSION['cart'][$cart_key])) {
    $_SESSION['cart'][$cart_key]['quantity'] += $quantity;
} else {
    $_SESSION['cart'][$cart_key] = [
        'product_id' => $product_id,
        'product_name' => $product_name,
        'product_price' => $product_price,
        'product_img' => $product_img,
        'size' => $size,
        'quantity' => $quantity
    ];
}

// If user logged in, sync simple cart record in DB
if (isset($_SESSION['user']) && !empty($_SESSION['user']) && $_SESSION['user']['id'] > 0) {
    $user_id = $_SESSION['user']['id'];
    // Try to update existing cart_items record
    $check = $conn->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ? LIMIT 1');
    if ($check) {
        $check->bind_param('ii', $user_id, $product_id);
        $check->execute();
        $r = $check->get_result();
        if ($r && $r->num_rows > 0) {
            $row = $r->fetch_assoc();
            $newQty = intval($row['quantity']) + $quantity;
            $up = $conn->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?');
            if ($up) {
                $up->bind_param('ii', $newQty, $row['id']);
                $up->execute();
                $up->close();
            }
        } else {
            $ins = $conn->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)');
            if ($ins) {
                $ins->bind_param('iii', $user_id, $product_id, $quantity);
                $ins->execute();
                $ins->close();
            }
        }
        $check->close();
    }
}

$_SESSION['success_msg'] = 'Sản phẩm đã được thêm vào giỏ hàng thành công!';
header('Location: cart.php');
exit;
