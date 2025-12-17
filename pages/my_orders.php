<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

// Require login
if (empty($_SESSION['user'])) {
    header('Location: /index.php');
    exit;
}

require_once __DIR__ . '/../config.php';

$userId = intval($_SESSION['user']['id']);
$userEmail = $_SESSION['user']['email'];
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'tracking'; // 'tracking' or 'history'
$orderId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$error = '';

// Handle cancel order (only for pending orders)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    $cancelOrderId = intval($_POST['order_id'] ?? 0);

    if ($cancelOrderId > 0) {
        // Get order details - check by ID first
        $stmt = $conn->prepare('SELECT id, status, user_id, shipping_address FROM orders WHERE id = ?');
        $stmt->bind_param('i', $cancelOrderId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $orderBelongsToUser = false;
        if ($order) {
            // Check if order belongs to this user by user_id or email
            if (!empty($order['user_id']) && $order['user_id'] == $userId) {
                $orderBelongsToUser = true;
            } elseif (strpos($order['shipping_address'], $userEmail) !== false) {
                $orderBelongsToUser = true;
            }
        }

        if ($order && $orderBelongsToUser && $order['status'] === 'pending') {
            // Before deleting, restore stock for each order item
            $itemsStmt = $conn->prepare('SELECT product_id, quantity, size FROM order_items WHERE order_id = ?');
            $itemsStmt->bind_param('i', $cancelOrderId);
            $itemsStmt->execute();
            $itemsResult = $itemsStmt->get_result();

            while ($item = $itemsResult->fetch_assoc()) {
                $pid = intval($item['product_id']);
                $qty = intval($item['quantity']);
                $size = (string)$item['size'];

                // Get current sizes and restore
                $pstmt = $conn->prepare('SELECT sizes FROM products WHERE id = ? LIMIT 1');
                $pstmt->bind_param('i', $pid);
                $pstmt->execute();
                $prow = $pstmt->get_result()->fetch_assoc();
                $pstmt->close();

                if ($prow) {
                    $sizesArr = [];
                    if (!empty($prow['sizes'])) {
                        $tmp = json_decode($prow['sizes'], true);
                        if (is_array($tmp)) $sizesArr = $tmp;
                    }

                    // Add back the quantity
                    if (!isset($sizesArr[$size])) {
                        $sizesArr[$size] = 0;
                    }
                    $sizesArr[$size] = intval($sizesArr[$size]) + $qty;

                    $newSizesJson = json_encode($sizesArr, JSON_UNESCAPED_UNICODE);
                    $upd = $conn->prepare('UPDATE products SET sizes = ? WHERE id = ?');
                    $upd->bind_param('si', $newSizesJson, $pid);
                    $upd->execute();
                    $upd->close();
                }
            }
            $itemsStmt->close();

            // Delete order items first
            $delStmt = $conn->prepare('DELETE FROM order_items WHERE order_id = ?');
            $delStmt->bind_param('i', $cancelOrderId);
            $delStmt->execute();
            $delStmt->close();

            // Delete order
            $delOrder = $conn->prepare('DELETE FROM orders WHERE id = ?');
            $delOrder->bind_param('i', $cancelOrderId);
            if ($delOrder->execute()) {
                $message = 'Đơn hàng đã được hủy thành công.';
                // Redirect to refresh the list
                header('Location: ?tab=tracking');
                exit;
            } else {
                $error = 'Không thể hủy đơn hàng. Vui lòng thử lại.';
            }
            $delOrder->close();
        } else {
            if (!$order) {
                $error = 'Đơn hàng không tồn tại.';
            } elseif (!$orderBelongsToUser) {
                $error = 'Bạn không có quyền hủy đơn hàng này.';
            } else {
                $error = 'Chỉ có thể hủy các đơn hàng chưa xác nhận. Trạng thái hiện tại: ' . $order['status'];
            }
        }
    }
}

// Fetch active orders (tracking)
$activeOrders = [];
if ($tab === 'tracking') {
    // Fetch orders: either by user_id (if registered) or by email in shipping_address
    // Exclude completed orders - they should only show in history
    $sql = 'SELECT * FROM orders WHERE (user_id = ? OR shipping_address LIKE ?) AND status != ? ORDER BY created_at DESC';
    $stmt = $conn->prepare($sql);
    $searchEmail = '%Email: ' . $userEmail . '%';
    $completedStatus = 'completed';
    $stmt->bind_param('iss', $userId, $searchEmail, $completedStatus);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $activeOrders[] = $row;
    }
    $stmt->close();
}

// Fetch order history
$historyOrders = [];
if ($tab === 'history') {
    $sql = 'SELECT * FROM order_history WHERE user_id = ? OR shipping_address LIKE ? ORDER BY completed_at DESC';
    $stmt = $conn->prepare($sql);
    $searchEmail = '%Email: ' . $userEmail . '%';
    $stmt->bind_param('is', $userId, $searchEmail);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $historyOrders[] = $row;
    }
    $stmt->close();
}

// Fetch order details if viewing specific order
$orderDetail = null;
$orderItems = [];
if ($orderId > 0) {
    if ($tab === 'tracking') {
        // Find order by ID and either user_id matches or email in shipping_address matches
        $stmt = $conn->prepare('SELECT * FROM orders WHERE id = ? AND (user_id = ? OR shipping_address LIKE ?) LIMIT 1');
        $searchEmail = '%Email: ' . $userEmail . '%';
        $stmt->bind_param('iss', $orderId, $userId, $searchEmail);
    } else {
        $stmt = $conn->prepare('SELECT * FROM order_history WHERE id = ? AND (user_id = ? OR shipping_address LIKE ?) LIMIT 1');
        $searchEmail = '%Email: ' . $userEmail . '%';
        $stmt->bind_param('iss', $orderId, $userId, $searchEmail);
    }
    $stmt->execute();
    $orderDetail = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Fetch items
    if ($orderDetail) {
        if ($tab === 'tracking') {
            $itemStmt = $conn->prepare('SELECT oi.*, p.image FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?');
        } else {
            $itemStmt = $conn->prepare('SELECT ohi.*, p.image FROM order_history_items ohi LEFT JOIN products p ON ohi.product_id = p.id WHERE ohi.history_id = ?');
        }
        $itemStmt->bind_param('i', $orderId);
        $itemStmt->execute();
        $result = $itemStmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $orderItems[] = $row;
        }
        $itemStmt->close();
    }
}

$statusLabels = [
    'pending' => 'Chưa xác nhận',
    'processing' => 'Đang xử lý',
    'shipping' => 'Đang giao',
    'completed' => 'Đã hoàn thành'
];

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<style>
    .orders-container {
        max-width: 1200px;
        margin: 40px auto;
        padding: 0 20px;
    }

    .orders-header {
        display: flex;
        gap: 20px;
        margin-bottom: 30px;
        border-bottom: 2px solid #e6e6e6;
    }

    .orders-tab {
        padding: 12px 24px;
        cursor: pointer;
        font-size: 16px;
        text-decoration: none;
        color: #666;
        border-bottom: 3px solid transparent;
        margin-bottom: -2px;
    }

    .orders-tab.active {
        color: #007bff;
        border-bottom-color: #007bff;
    }

    .msg {
        padding: 12px;
        margin-bottom: 16px;
        border-radius: 4px;
        background: #d4edda;
        color: #155724;
    }

    .msg.error {
        background: #f8d7da;
        color: #721c24;
    }

    .orders-list {
        display: grid;
        gap: 16px;
    }

    .order-card {
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 16px;
        background: #f9f9f9;
    }

    .order-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }

    .order-card-header h3 {
        margin: 0;
        font-size: 16px;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: bold;
    }

    .status-badge.pending {
        background: #fff3cd;
        color: #856404;
    }

    .status-badge.processing {
        background: #cfe2ff;
        color: #084298;
    }

    .status-badge.shipping {
        background: #d1ecf1;
        color: #0c5460;
    }

    .status-badge.completed {
        background: #d4edda;
        color: #155724;
    }

    .order-card-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 12px;
        margin-bottom: 12px;
        font-size: 14px;
    }

    .order-card-info div {
        display: flex;
        flex-direction: column;
    }

    .order-card-info strong {
        color: #666;
        font-size: 12px;
        margin-bottom: 2px;
    }

    .order-card-actions {
        display: flex;
        gap: 8px;
        margin-top: 12px;
    }

    .btn {
        padding: 8px 16px;
        background: #007bff;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        text-decoration: none;
        font-size: 14px;
    }

    .btn:hover {
        background: #0056b3;
    }

    .btn-cancel {
        background: #dc3545;
    }

    .btn-cancel:hover {
        background: #c82333;
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #999;
    }

    .order-detail {
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .order-detail-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 12px;
        border-bottom: 1px solid #e6e6e6;
    }

    .items-table {
        width: 100%;
        border-collapse: collapse;
        margin: 20px 0;
    }

    .items-table th,
    .items-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }

    .items-table th {
        background: #f8f9fa;
        font-weight: bold;
    }

    .product-img {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 4px;
    }

    .back-link {
        display: inline-block;
        margin-bottom: 16px;
        color: #007bff;
        text-decoration: none;
        font-size: 14px;
    }

    .back-link:hover {
        text-decoration: underline;
    }
</style>

<main class="orders-container">
    <h1>Đơn Hàng Của Tôi</h1>

    <?php if (!empty($message)): ?>
        <div class="msg"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="msg error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($orderId === 0): ?>
        <!-- Tab Navigation -->
        <div class="orders-header">
            <a href="?tab=tracking" class="orders-tab <?php echo ($tab === 'tracking') ? 'active' : ''; ?>">
                Đơn Hàng Đang Theo Dõi
            </a>
            <a href="?tab=history" class="orders-tab <?php echo ($tab === 'history') ? 'active' : ''; ?>">
                Lịch Sử Mua Hàng
            </a>
        </div>

        <!-- Orders List -->
        <?php if ($tab === 'tracking'): ?>
            <div class="orders-list">
                <?php if (empty($activeOrders)): ?>
                    <div class="empty-state">
                        <p>Bạn chưa có đơn hàng nào đang theo dõi.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($activeOrders as $order): ?>
                        <div class="order-card">
                            <div class="order-card-header">
                                <h3>Đơn hàng #<?php echo $order['id']; ?></h3>
                                <span class="status-badge <?php echo $order['status']; ?>">
                                    <?php echo $statusLabels[$order['status']] ?? $order['status']; ?>
                                </span>
                            </div>
                            <div class="order-card-info">
                                <div>
                                    <strong>Ngày đặt:</strong>
                                    <span><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                                </div>
                                <div>
                                    <strong>Tổng cộng:</strong>
                                    <span>₫<?php echo number_format($order['total'], 0, ',', '.'); ?></span>
                                </div>
                            </div>
                            <div class="order-card-actions">
                                <a href="?tab=tracking&id=<?php echo $order['id']; ?>" class="btn">Xem Chi Tiết</a>
                                <?php if ($order['status'] === 'pending'): ?>
                                    <form method="post" style="display: inline;">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <button type="submit" class="btn btn-cancel" onclick="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?');">Hủy Đơn</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php if (empty($historyOrders)): ?>
                    <div class="empty-state">
                        <p>Bạn chưa có lịch sử mua hàng nào.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($historyOrders as $order): ?>
                        <div class="order-card">
                            <div class="order-card-header">
                                <h3>Đơn hàng #<?php echo $order['id']; ?></h3>
                                <span class="status-badge completed">Đã Hoàn Thành</span>
                            </div>
                            <div class="order-card-info">
                                <div>
                                    <strong>Ngày hoàn thành:</strong>
                                    <span><?php echo date('d/m/Y H:i', strtotime($order['completed_at'])); ?></span>
                                </div>
                                <div>
                                    <strong>Tổng cộng:</strong>
                                    <span>₫<?php echo number_format($order['total'], 0, ',', '.'); ?></span>
                                </div>
                            </div>
                            <div class="order-card-actions">
                                <a href="?tab=history&id=<?php echo $order['id']; ?>" class="btn">Xem Chi Tiết</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- Order Detail View -->
        <a href="?tab=<?php echo htmlspecialchars($tab); ?>" class="back-link">← Quay lại danh sách</a>

        <?php if ($orderDetail): ?>
            <div class="order-detail">
                <div class="order-detail-header">
                    <div>
                        <h2>Đơn hàng #<?php echo $orderDetail['id']; ?></h2>
                        <p style="color: #666; margin: 0;">
                            <?php if ($tab === 'tracking'): ?>
                                Ngày đặt: <?php echo date('d/m/Y H:i', strtotime($orderDetail['created_at'])); ?>
                            <?php else: ?>
                                Ngày hoàn thành: <?php echo date('d/m/Y H:i', strtotime($orderDetail['completed_at'])); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div style="text-align: right;">
                        <p style="font-size: 14px; color: #666;">Tổng cộng:</p>
                        <p style="font-size: 24px; color: #e74c3c; font-weight: bold;">₫<?php echo number_format($orderDetail['total'], 0, ',', '.'); ?></p>
                    </div>
                </div>

                <?php if ($tab === 'tracking'): ?>
                    <div style="margin-bottom: 20px; padding: 12px; background: #f0f8ff; border-left: 4px solid #007bff; border-radius: 4px;">
                        <strong>Trạng thái:</strong>
                        <span class="status-badge <?php echo $orderDetail['status']; ?>" style="margin-left: 8px;">
                            <?php echo $statusLabels[$orderDetail['status']] ?? $orderDetail['status']; ?>
                        </span>
                    </div>
                <?php endif; ?>

                <h3>Thông tin giao hàng</h3>
                <p style="margin: 8px 0;">
                    <strong>Địa chỉ:</strong> <?php echo htmlspecialchars($orderDetail['shipping_address']); ?>
                </p>

                <h3 style="margin-top: 20px;">Sản phẩm</h3>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>Ảnh</th>
                            <th>Sản phẩm</th>
                            <th>Size</th>
                            <th>Đơn giá</th>
                            <th>Số lượng</th>
                            <th>Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orderItems as $item): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($item['image'])): ?>
                                        <img src="/assets/img/<?php echo htmlspecialchars($item['image']); ?>" class="product-img">
                                    <?php else: ?>
                                        <span style="color: #999;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['size'] ?? '-'); ?></td>
                                <td>₫<?php echo number_format($item['unit_price'], 0, ',', '.'); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>₫<?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="color: #999;">Đơn hàng không tìm thấy.</p>
        <?php endif; ?>
    <?php endif; ?>

</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>