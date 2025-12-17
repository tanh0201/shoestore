<?php
session_start();
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Cart is empty']);
    exit;
}

$fullname = isset($_POST['fullname']) ? htmlspecialchars(trim($_POST['fullname'])) : '';
$email = isset($_POST['email']) ? htmlspecialchars(trim($_POST['email'])) : '';
$phone = isset($_POST['phone']) ? htmlspecialchars(trim($_POST['phone'])) : '';
$address = isset($_POST['address']) ? htmlspecialchars(trim($_POST['address'])) : '';
$city = isset($_POST['city']) ? htmlspecialchars(trim($_POST['city'])) : '';
$district = isset($_POST['district']) ? htmlspecialchars(trim($_POST['district'])) : '';
$city_text = isset($_POST['city_text']) ? htmlspecialchars(trim($_POST['city_text'])) : '';
$district_text = isset($_POST['district_text']) ? htmlspecialchars(trim($_POST['district_text'])) : '';
$notes = isset($_POST['notes']) ? htmlspecialchars(trim($_POST['notes'])) : '';
$payment = isset($_POST['payment']) ? htmlspecialchars(trim($_POST['payment'])) : '';

if (!$fullname || !$email || !$phone || !$address || !$city || !$district || !$payment) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Calculate total
$total_price = 0;
foreach ($_SESSION['cart'] as $item) {
    $total_price += floatval($item['product_price']) * intval($item['quantity']);
}

// Ensure user exists
$user_id = isset($_SESSION['user']['id']) ? intval($_SESSION['user']['id']) : null;
if ($user_id !== null) {
    $checkUser = $conn->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
    if ($checkUser) {
        $checkUser->bind_param('i', $user_id);
        $checkUser->execute();
        if ($checkUser->get_result()->num_rows === 0) {
            $user_id = null;
        }
        $checkUser->close();
    } else {
        $user_id = null;
    }
}

$shipCity = $city_text ?: $city;
$shipDistrict = $district_text ?: $district;
// Include guest contact info in the shipping address for persistence
$contactInfo = "Tên: " . $fullname . " | Email: " . $email . " | SĐT: " . $phone;
$shipping_address = $address . ', ' . $shipDistrict . ', ' . $shipCity . ' || ' . $contactInfo;

$conn->begin_transaction();
try {
    // 1. Insert order (simple, without customer fields which may not exist in DB)
    $status = 'pending';
    $ins = $conn->prepare('INSERT INTO orders (user_id, total, status, shipping_address) VALUES (?, ?, ?, ?)');
    if (!$ins) throw new Exception('Prepare order failed: ' . $conn->error);
    $ins->bind_param('idss', $user_id, $total_price, $status, $shipping_address);
    if (!$ins->execute()) throw new Exception('Insert order failed: ' . $ins->error);
    $order_id = $ins->insert_id;
    $ins->close();

    // 2. For each cart item: validate stock and insert order_item
    $itemStmt = $conn->prepare('INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, subtotal, size) VALUES (?, ?, ?, ?, ?, ?, ?)');
    if (!$itemStmt) throw new Exception('Prepare order_items failed: ' . $conn->error);

    foreach ($_SESSION['cart'] as $item) {
        $pid = intval($item['product_id']);
        $qty = intval($item['quantity']);
        $size = isset($item['size']) ? (string)$item['size'] : '';
        $pname = isset($item['product_name']) ? (string)$item['product_name'] : '';
        $uprice = floatval($item['product_price']);
        $subtotal = $uprice * $qty;

        // Check size availability WITH ROW LOCK to prevent race condition
        // SELECT FOR UPDATE locks the row until transaction commits
        $ps = $conn->prepare('SELECT sizes FROM products WHERE id = ? LIMIT 1 FOR UPDATE');
        if (!$ps) throw new Exception('Prepare product check failed: ' . $conn->error);
        $ps->bind_param('i', $pid);
        $ps->execute();
        $prow = $ps->get_result()->fetch_assoc();
        $ps->close();

        if (!$prow) throw new Exception('Product not found: ' . $pid);

        $available = 0;
        if (!empty($prow['sizes'])) {
            $sizesArr = @json_decode($prow['sizes'], true);
            if (is_array($sizesArr) && isset($sizesArr[$size])) {
                $available = intval($sizesArr[$size]);
            }
        }

        if ($qty > $available) {
            throw new Exception('Không đủ hàng: ' . $pname . ' size ' . $size . ' (yêu cầu: ' . $qty . ', có: ' . $available . ')');
        }

        // Insert order_item
        if (!$itemStmt->bind_param('iisdids', $order_id, $pid, $pname, $uprice, $qty, $subtotal, $size)) {
            throw new Exception('Bind order_item failed: ' . $itemStmt->error);
        }
        if (!$itemStmt->execute()) {
            throw new Exception('Insert order_item failed: ' . $itemStmt->error);
        }

        // Decrement product sizes (reserve stock at order time)
        $sizesArr = [];
        if (!empty($prow['sizes'])) {
            $tmp = @json_decode($prow['sizes'], true);
            if (is_array($tmp)) $sizesArr = $tmp;
        }
        if (isset($sizesArr[$size])) {
            $sizesArr[$size] = intval($sizesArr[$size]) - $qty;
            if ($sizesArr[$size] <= 0) unset($sizesArr[$size]);
        }
        $newSizesJson = empty($sizesArr) ? null : json_encode($sizesArr, JSON_UNESCAPED_UNICODE);

        $upd = $conn->prepare('UPDATE products SET sizes = ? WHERE id = ?');
        if (!$upd) throw new Exception('Prepare update sizes failed: ' . $conn->error);
        $upd->bind_param('si', $newSizesJson, $pid);
        if (!$upd->execute()) throw new Exception('Update sizes failed: ' . $upd->error);
        $upd->close();
    }
    $itemStmt->close();

    // 3. Commit transaction
    $conn->commit();

    // 4. Clear cart and respond
    unset($_SESSION['cart']);
    echo json_encode([
        'success' => true,
        'order_id' => $order_id,
        'message' => 'Đơn hàng đã được tạo thành công'
    ]);
    exit;
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
    exit;
}
