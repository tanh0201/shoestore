<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

include '../config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$action = $_POST['action'] ?? '';
$key = $_POST['key'] ?? '';

if ($action === '' || $key === '') {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

// Khởi tạo giỏ hàng nếu chưa có
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// --- FIX QUAN TRỌNG ---
// Không resolve key lung tung -> chỉ dùng key thật từ session
if (!isset($_SESSION['cart'][$key])) {
    echo json_encode(['success' => false, 'message' => 'Item not found in cart']);
    exit;
}

$item = &$_SESSION['cart'][$key];
$response = [];


// =========================
//        UPDATE ITEM
// =========================
if ($action === 'update') {
    $quantity = intval($_POST['quantity'] ?? 1);
    if ($quantity < 1) $quantity = 1;

    // Giá
    $item_price = $item['product_price'] ?? ($item['price'] ?? 0);

    // Lấy thông tin tồn kho
    $pid = intval($item['product_id'] ?? explode('_', $key)[0]);
    $size = $item['size'] ?? null;

    $available = null;

    if ($conn) {
        $ps = $conn->prepare("SELECT sizes, stock FROM products WHERE id = ? LIMIT 1");
        if ($ps) {
            $ps->bind_param('i', $pid);
            $ps->execute();
            $res = $ps->get_result();

            if ($res && $res->num_rows > 0) {
                $row = $res->fetch_assoc();

                $sizesArr = json_decode($row['sizes'], true);
                if (is_array($sizesArr) && $size !== null && isset($sizesArr[(string)$size])) {
                    $available = intval($sizesArr[(string)$size]);
                } else {
                    $available = intval($row['stock']);
                }
            }
            $ps->close();
        }
    }

    // Nếu quá tồn kho → Auto giảm lại
    if ($available !== null && $quantity > $available) {
        $quantity = $available;
        $response['adjusted'] = true;
        $response['available'] = $available;
        $response['message'] = "Số lượng đã được điều chỉnh về tối đa: $available";
    }

    $item['quantity'] = $quantity;

    // Cập nhật DB nếu user đã đăng nhập
    if (!empty($_SESSION['user']['id'])) {
        $user_id = $_SESSION['user']['id'];
        $product_id = intval(explode('_', $key)[0]);

        $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?");
        if ($stmt) {
            $stmt->bind_param("iii", $quantity, $user_id, $product_id);
            $stmt->execute();
            $stmt->close();
        }
    }

    $response['item_price'] = $item_price;
}



// =========================
//        DELETE ITEM
// =========================
elseif ($action === 'delete') {

    unset($_SESSION['cart'][$key]);

    // Xóa khỏi DB nếu user đăng nhập
    if (!empty($_SESSION['user']['id'])) {
        $user_id = $_SESSION['user']['id'];
        $product_id = intval(explode('_', $key)[0]);

        $stmt = $conn->prepare("DELETE FROM cart_items WHERE user_id = ? AND product_id = ?");
        if ($stmt) {
            $stmt->bind_param("ii", $user_id, $product_id);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Trả về key để JS remove row đúng
    $response['removed_key'] = $key;
}



// =========================
//      TÍNH TỔNG TIỀN
// =========================
$total_price = 0;
foreach ($_SESSION['cart'] as $it) {
    $p = $it['product_price'] ?? ($it['price'] ?? 0);
    $q = $it['quantity'] ?? 1;
    $total_price += $p * $q;
}

$response['success'] = true;
$response['total_price'] = $total_price;
$response['cart_empty'] = empty($_SESSION['cart']);

echo json_encode($response);
