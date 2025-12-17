<?php
// Do not call session_start() again if included from dashboard
if (!isset($_SESSION)) session_start();

if (empty($_SESSION['user']) || (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] !== 'admin') && $_SESSION['user']['email'] !== 'admin@gmail.com') {
    header('Location: /index.php');
    exit;
}

include '../../config.php';

// Ensure columns for cancellation info exist on order_history (compatible with MySQL < 8)
function ensureColumnExists($conn, $table, $column, $definition)
{
    $exists = false;
    $safeCol = $conn->real_escape_string($column);
    $safeTable = $conn->real_escape_string($table);
    $checkSql = "SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeCol}'";
    $check = $conn->query($checkSql);
    if ($check && $check->num_rows > 0) {
        $exists = true;
    }
    if (!$exists) {
        // Suppress error if column still collides (best effort)
        @$conn->query("ALTER TABLE {$safeTable} ADD COLUMN $definition");
    }
}

ensureColumnExists($conn, 'order_history', 'cancel_reason', 'cancel_reason TEXT NULL');
ensureColumnExists($conn, 'order_history', 'cancelled_at', 'cancelled_at DATETIME NULL');
ensureColumnExists($conn, 'order_history', 'cancelled_by', 'cancelled_by INT NULL');
ensureColumnExists($conn, 'order_history', 'original_status', 'original_status VARCHAR(50) NULL');

// Ensure order_history_items table exists
$createHistoryItemsSQL = "CREATE TABLE IF NOT EXISTS order_history_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    history_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    size VARCHAR(20) DEFAULT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    INDEX(history_id),
    CONSTRAINT fk_history_item_history FOREIGN KEY (history_id) REFERENCES order_history(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($createHistoryItemsSQL);

// Only include header/navbar if not already included (e.g., when called from dashboard)
if (!isset($GLOBALS['admin_layout_included'])) {
    include '../../includes/header.php';
    include '../../includes/navbar.php';
    $GLOBALS['admin_layout_included'] = true;
}

$tab = isset($_GET['status']) ? $_GET['status'] : (isset($_GET['tab']) ? $_GET['tab'] : 'incomplete');
$allowedTabs = ['incomplete', 'completed', 'cancelled'];
if (!in_array($tab, $allowedTabs)) {
    $tab = 'incomplete';
}
$orderId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$hideDetail = false; // when true, do not render the order detail block after a successful update

// Handle cancel order (supports both active and completed orders)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    $cancelOrderId = intval($_POST['order_id'] ?? 0);
    $cancelTab = $_POST['current_tab'] ?? 'incomplete';
    $cancelReason = trim($_POST['cancel_reason'] ?? '');
    $adminId = $_SESSION['user']['id'] ?? null;

    if ($cancelOrderId <= 0) {
        $message = 'Thiếu mã đơn cần hủy.';
    } elseif ($cancelReason === '') {
        $message = 'Vui lòng nhập lý do hủy đơn.';
    } else {
        if ($cancelTab === 'completed') {
            // Cancel a completed order from order_history
            $stmt = $conn->prepare('SELECT * FROM order_history WHERE id = ?');
            $stmt->bind_param('i', $cancelOrderId);
            $stmt->execute();
            $history = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($history && $history['status'] !== 'cancelled') {
                $conn->begin_transaction();
                try {
                    // Restore stock based on history items
                    $itemsStmt = $conn->prepare('SELECT product_id, quantity, size FROM order_history_items WHERE history_id = ?');
                    $itemsStmt->bind_param('i', $cancelOrderId);
                    $itemsStmt->execute();
                    $itemsRes = $itemsStmt->get_result();
                    while ($item = $itemsRes->fetch_assoc()) {
                        $pid = intval($item['product_id']);
                        $qty = intval($item['quantity']);
                        $size = (string)($item['size'] ?? '');

                        $pstmt = $conn->prepare('SELECT sizes, stock FROM products WHERE id = ? LIMIT 1');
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
                            if ($size !== '') {
                                if (!isset($sizesArr[$size])) $sizesArr[$size] = 0;
                                $sizesArr[$size] = intval($sizesArr[$size]) + $qty;
                            }

                            $newStock = !empty($sizesArr) ? array_sum(array_map('intval', $sizesArr)) : (intval($prow['stock'] ?? 0) + $qty);
                            $newSizesJson = !empty($sizesArr) ? json_encode($sizesArr, JSON_UNESCAPED_UNICODE) : null;

                            $upd = $conn->prepare('UPDATE products SET sizes = ?, stock = ? WHERE id = ?');
                            $upd->bind_param('sii', $newSizesJson, $newStock, $pid);
                            $upd->execute();
                            $upd->close();
                        }
                    }
                    $itemsStmt->close();

                    // Mark history as cancelled and keep original status
                    $origStatus = !empty($history['original_status']) ? $history['original_status'] : $history['status'];
                    $upd = $conn->prepare('UPDATE order_history SET original_status = ?, status = "cancelled", cancel_reason = ?, cancelled_at = NOW(), cancelled_by = ? WHERE id = ?');
                    $upd->bind_param('ssii', $origStatus, $cancelReason, $adminId, $cancelOrderId);
                    $upd->execute();
                    $upd->close();

                    $conn->commit();
                    $message = 'Đã hủy đơn hoàn thành và khôi phục tồn kho.';
                    $tab = 'cancelled';
                    $orderId = 0;
                    $hideDetail = true;
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = 'Lỗi khi hủy đơn hoàn thành: ' . $e->getMessage();
                }
            } else {
                $message = $history ? 'Đơn đã ở trạng thái hủy.' : 'Không tìm thấy đơn hoàn thành để hủy.';
            }
        } else {
            // Cancel an active order from orders/order_items
            $stmt = $conn->prepare('SELECT * FROM orders WHERE id = ?');
            $stmt->bind_param('i', $cancelOrderId);
            $stmt->execute();
            $order = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($order) {
                $conn->begin_transaction();
                try {
                    // Insert into order_history as cancelled
                    $ins = $conn->prepare('INSERT INTO order_history (order_id, user_id, total, status, shipping_address, completed_at, cancel_reason, cancelled_at, cancelled_by, original_status) VALUES (?, ?, ?, "cancelled", ?, NULL, ?, NOW(), ?, ?)');
                    $origStatus = $order['status'];
                    $ins->bind_param('iidssis', $order['id'], $order['user_id'], $order['total'], $order['shipping_address'], $cancelReason, $adminId, $origStatus);
                    $ins->execute();
                    $historyId = $ins->insert_id;
                    $ins->close();

                    // Copy items and restore stock
                    $itemsStmt = $conn->prepare('SELECT * FROM order_items WHERE order_id = ?');
                    $itemsStmt->bind_param('i', $cancelOrderId);
                    $itemsStmt->execute();
                    $itemsRes = $itemsStmt->get_result();
                    while ($it = $itemsRes->fetch_assoc()) {
                        $insIt = $conn->prepare('INSERT INTO order_history_items (history_id, product_id, product_name, unit_price, quantity, size, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?)');
                        $insIt->bind_param('iisdiss', $historyId, $it['product_id'], $it['product_name'], $it['unit_price'], $it['quantity'], $it['size'], $it['subtotal']);
                        $insIt->execute();
                        $insIt->close();

                        // Restore stock
                        $pid = intval($it['product_id']);
                        $qty = intval($it['quantity']);
                        $size = (string)($it['size'] ?? '');

                        $pstmt = $conn->prepare('SELECT sizes, stock FROM products WHERE id = ? LIMIT 1');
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
                            if ($size !== '') {
                                if (!isset($sizesArr[$size])) $sizesArr[$size] = 0;
                                $sizesArr[$size] = intval($sizesArr[$size]) + $qty;
                            }
                            $newStock = !empty($sizesArr) ? array_sum(array_map('intval', $sizesArr)) : (intval($prow['stock'] ?? 0) + $qty);
                            $newSizesJson = !empty($sizesArr) ? json_encode($sizesArr, JSON_UNESCAPED_UNICODE) : null;

                            $upd = $conn->prepare('UPDATE products SET sizes = ?, stock = ? WHERE id = ?');
                            $upd->bind_param('sii', $newSizesJson, $newStock, $pid);
                            $upd->execute();
                            $upd->close();
                        }
                    }
                    $itemsStmt->close();

                    // Delete order items then order
                    $delItems = $conn->prepare('DELETE FROM order_items WHERE order_id = ?');
                    $delItems->bind_param('i', $cancelOrderId);
                    $delItems->execute();
                    $delItems->close();

                    $delOrder = $conn->prepare('DELETE FROM orders WHERE id = ?');
                    $delOrder->bind_param('i', $cancelOrderId);
                    $delOrder->execute();
                    $delOrder->close();

                    $conn->commit();
                    $message = 'Đã hủy đơn và lưu vào lịch sử hủy.';
                    $tab = 'cancelled';
                    $orderId = 0;
                    $hideDetail = true;
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = 'Lỗi khi hủy đơn: ' . $e->getMessage();
                }
            } else {
                $message = 'Đơn hàng không tồn tại.';
            }
        }
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $orderId > 0 && !isset($_POST['action'])) {
    $newStatus = isset($_POST['status']) ? $_POST['status'] : '';
    // Allow full lifecycle statuses: pending, processing, shipping, completed
    $validStatuses = ['pending', 'processing', 'shipping', 'completed'];

    if (in_array($newStatus, $validStatuses)) {
        // Get order details
        $stmt = $conn->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($order) {
            // Update order status in orders table (for all non-completed states)
            $upd = $conn->prepare('UPDATE orders SET status = ?, status_updated_at = NOW() WHERE id = ?');
            if ($upd) {
                $upd->bind_param('si', $newStatus, $orderId);
                $upd->execute();
                $upd->close();
            }

            // If marking as completed, move to history
            if ($newStatus === 'completed') {
                // Begin transaction to ensure consistency
                $conn->begin_transaction();
                try {
                    // Prepare variables for binding
                    $userId = $order['user_id'] ?? null;
                    $orderTotal = $order['total'];
                    $orderStatus = $newStatus;
                    $orderAddr = $order['shipping_address'];

                    // Insert into order_history (without customer fields since they don't exist in DB)
                    $ins = $conn->prepare('INSERT INTO order_history (order_id, user_id, total, status, shipping_address, completed_at) VALUES (?, ?, ?, ?, ?, NOW())');
                    if (!$ins) throw new Exception('Prepare failed: ' . $conn->error);
                    $ins->bind_param('iidss', $orderId, $userId, $orderTotal, $orderStatus, $orderAddr);
                    if (!$ins->execute()) throw new Exception('Execute failed: ' . $ins->error);
                    $historyId = $ins->insert_id;
                    $ins->close();

                    // Fetch order items
                    $itemsStmt = $conn->prepare('SELECT * FROM order_items WHERE order_id = ?');
                    $itemsStmt->bind_param('i', $orderId);
                    $itemsStmt->execute();
                    $itemsRes = $itemsStmt->get_result();

                    while ($it = $itemsRes->fetch_assoc()) {
                        // Insert into order_history_items
                        $insIt = $conn->prepare('INSERT INTO order_history_items (history_id, product_id, product_name, unit_price, quantity, size, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?)');
                        $insIt->bind_param('iisdiss', $historyId, $it['product_id'], $it['product_name'], $it['unit_price'], $it['quantity'], $it['size'], $it['subtotal']);
                        $insIt->execute();
                        $insIt->close();

                        // Decrement product stock and sizes
                        $pid = intval($it['product_id']);
                        $qtyBought = intval($it['quantity']);
                        $size = $it['size'];

                        // Load current sizes and stock
                        $pstmt = $conn->prepare('SELECT sizes, stock FROM products WHERE id = ? LIMIT 1');
                        $pstmt->bind_param('i', $pid);
                        $pstmt->execute();
                        $prow = $pstmt->get_result()->fetch_assoc();
                        $pstmt->close();

                        $currentStock = isset($prow['stock']) ? intval($prow['stock']) : 0;
                        $sizesJson = $prow['sizes'];
                        $sizesArr = [];
                        if (!empty($sizesJson)) {
                            $tmp = json_decode($sizesJson, true);
                            if (is_array($tmp)) $sizesArr = $tmp;
                        }

                        // If sizes information exists, assume the sizes were already updated at order placement
                        // (reservation). In that case we should not decrement the size again here to avoid
                        // double-subtracting. Use the sum of sizes as the authoritative stock value.
                        if (!empty($sizesArr)) {
                            $newStock = array_sum(array_map('intval', $sizesArr));
                            $newSizesJson = empty($sizesArr) ? null : json_encode($sizesArr, JSON_UNESCAPED_UNICODE);
                        } else {
                            // No sizes JSON -> fallback to decrementing the numeric stock column
                            $newStock = max(0, $currentStock - $qtyBought);
                            $newSizesJson = null;
                        }

                        $up = $conn->prepare('UPDATE products SET sizes = ?, stock = ? WHERE id = ?');
                        $up->bind_param('sii', $newSizesJson, $newStock, $pid);
                        $up->execute();
                        $up->close();
                    }
                    $itemsStmt->close();

                    // Delete order_items explicitly, then delete the orders row while temporarily
                    // disabling foreign key checks so the newly-inserted order_history record is not cascade-deleted.
                    // This ensures completed orders remain in `order_history`.
                    $delItems = $conn->prepare('DELETE FROM order_items WHERE order_id = ?');
                    $delItems->bind_param('i', $orderId);
                    $delItems->execute();
                    $delItems->close();

                    // Temporarily disable foreign key checks to avoid ON DELETE CASCADE removing order_history
                    $conn->query('SET FOREIGN_KEY_CHECKS=0');
                    $del = $conn->prepare('DELETE FROM orders WHERE id = ?');
                    $del->bind_param('i', $orderId);
                    $del->execute();
                    $del->close();
                    $conn->query('SET FOREIGN_KEY_CHECKS=1');

                    $conn->commit();
                    $message = 'Đơn hàng đã được hoàn thành, lưu lịch sử và cập nhật tồn kho';
                    $tab = 'incomplete';
                    $hideDetail = true;
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = 'Lỗi khi hoàn tất đơn hàng: ' . $e->getMessage();
                }
            } else {
                $message = 'Trạng thái đơn hàng đã được cập nhật';
                $hideDetail = true;
            }
        }
    }
}

// Get search query
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch active orders or history
$orders = [];
if ($tab === 'completed') {
    $sql = 'SELECT h.*, u.name as user_name, u.email as user_email, u.phone as user_phone FROM order_history h LEFT JOIN users u ON h.user_id = u.id WHERE h.status = "completed"';
} elseif ($tab === 'cancelled') {
    $sql = 'SELECT h.*, u.name as user_name, u.email as user_email, u.phone as user_phone FROM order_history h LEFT JOIN users u ON h.user_id = u.id WHERE h.status = "cancelled"';
} else {
    // 'incomplete' tab shows pending, processing, and shipping orders
    $sql = 'SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.status IN ("pending", "processing", "shipping")';
}

// Add search filter if provided
if (!empty($searchQuery)) {
    $searchLike = '%' . $searchQuery . '%';
    if ($tab === 'completed' || $tab === 'cancelled') {
        $sql .= ' AND (u.email LIKE ? OR h.shipping_address LIKE ? OR h.cancel_reason LIKE ?)';
    } else {
        $sql .= ' AND (u.email LIKE ? OR o.shipping_address LIKE ?)';
    }
}

// Add order clause
if ($tab === 'completed') {
    $sql .= ' ORDER BY h.completed_at DESC';
} elseif ($tab === 'cancelled') {
    $sql .= ' ORDER BY h.cancelled_at DESC';
} else {
    $sql .= ' ORDER BY o.created_at DESC';
}

$stmt = $conn->prepare($sql);
if (!empty($searchQuery)) {
    if ($tab === 'completed' || $tab === 'cancelled') {
        $stmt->bind_param('sss', $searchLike, $searchLike, $searchLike);
    } else {
        $stmt->bind_param('ss', $searchLike, $searchLike);
    }
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}
$stmt->close();

// Fetch order items if viewing detail
$orderItems = [];
if ($orderId > 0) {
    if ($tab === 'completed' || $tab === 'cancelled') {
        // For completed orders, use history_id (current id from order_history)
        $sql = 'SELECT ohi.*, p.image FROM order_history_items ohi 
        LEFT JOIN products p ON ohi.product_id = p.id 
        WHERE ohi.history_id = ?';
    } else {
        // For incomplete orders, get items from order_items
        $sql = 'SELECT oi.*, p.image FROM order_items oi 
                LEFT JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?';
    }

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('i', $orderId);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $orderItems[] = $row;
            }
        }
        $stmt->close();
    }
}

$statusLabels = [
    'pending' => 'Chưa xác nhận',
    'processing' => 'Đang xử lý',
    'shipping' => 'Đang giao',
    'completed' => 'Đã hoàn thành',
    'cancelled' => 'Đã hủy'
];

?>


<?php
// If called directly (not from dashboard), show the full layout
$isDirectAccess = !isset($GLOBALS['admin_layout_included']);
if ($isDirectAccess):
?>
    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <h3>Admin</h3>
            <ul class="admin-nav">
                <li><a href="/pages/admin/dashboard.php?tab=products">Danh mục sản phẩm</a></li>
                <li><a href="/pages/admin/dashboard.php?tab=orders" style="background: #f1f1f1;">Danh mục đơn hàng</a></li>
                <li><a href="/pages/admin/dashboard.php?tab=customers">Danh mục khách hàng</a></li>
                <li><a href="/pages/admin/dashboard.php?tab=banners">Danh mục thay đổi banner</a></li>
                <li><a href="/pages/admin/dashboard.php?tab=promotions">Danh mục khuyến mãi</a></li>
                <li><a href="/pages/admin/dashboard.php?tab=stats">Danh mục thống kê</a></li>
            </ul>
        </aside>
        <main class="admin-content">
        <?php
    else:
        ?>
            <main class="admin-content" style="padding:0;">
            <?php
        endif;
            ?>
            <h2>Danh mục đơn hàng</h2>
            <div class="tabs">
                <a href="<?php echo isset($GLOBALS['admin_layout_included']) ? 'dashboard.php?tab=orders&status=incomplete' : '/pages/admin/orders.php?tab=incomplete'; ?>" class="<?php echo ($tab === 'incomplete') ? 'active' : ''; ?>">Chưa hoàn thành</a>
                <a href="<?php echo isset($GLOBALS['admin_layout_included']) ? 'dashboard.php?tab=orders&status=completed' : '/pages/admin/orders.php?tab=completed'; ?>" class="<?php echo ($tab === 'completed') ? 'active' : ''; ?>">Đã hoàn thành</a>
                <a href="<?php echo isset($GLOBALS['admin_layout_included']) ? 'dashboard.php?tab=orders&status=cancelled' : '/pages/admin/orders.php?tab=cancelled'; ?>" class="<?php echo ($tab === 'cancelled') ? 'active' : ''; ?>">Đã hủy</a>
            </div>

            <?php if (!empty($message)): ?>
                <div class="msg"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($orderId > 0 && empty($hideDetail)): ?>
                <!-- Order Detail View -->
                <div class="order-detail">
                    <div class="order-header">
                        <?php
                        // Find current order from the loaded $orders array (works for both orders and history)
                        $currentOrder = null;
                        foreach ($orders as $o) {
                            if (isset($o['id']) && intval($o['id']) === $orderId) {
                                $currentOrder = $o;
                                break;
                            }
                        }
                        ?>
                        <div>
                            <?php
                            $displayOrderId = (($tab === 'completed' || $tab === 'cancelled') && !empty($currentOrder['order_id'])) ? $currentOrder['order_id'] : $orderId;
                            ?>
                            <h3>Đơn hàng #<?php echo htmlspecialchars($displayOrderId); ?></h3>
                            <?php
                            $cname = !empty($currentOrder['user_name']) ? $currentOrder['user_name'] : 'Guest';
                            $cemail = !empty($currentOrder['user_email']) ? $currentOrder['user_email'] : '';
                            $cphone = !empty($currentOrder['user_phone']) ? $currentOrder['user_phone'] : '';

                            // Try to extract contact info from shipping_address if user fields are empty
                            if ((empty($cemail) || empty($cphone)) && !empty($currentOrder['shipping_address'])) {
                                $addr = $currentOrder['shipping_address'];
                                if (strpos($addr, '||') !== false) {
                                    list($addr, $contact) = explode('||', $addr, 2);
                                    if (preg_match('/Tên:\s*([^|]+)\s*\|\s*Email:\s*([^|]+)\s*\|\s*SĐT:\s*(.+)/', trim($contact), $m)) {
                                        if ($cname === 'Guest') $cname = trim($m[1]);
                                        if (empty($cemail)) $cemail = trim($m[2]);
                                        if (empty($cphone)) $cphone = trim($m[3]);
                                    }
                                }
                            }
                            ?>
                            <p><strong>Khách hàng:</strong> <?php echo htmlspecialchars($cname); ?></p>
                            <p style="font-size:12px;color:#666;"><strong>Email:</strong> <?php echo htmlspecialchars($cemail); ?> &nbsp; <strong>SĐT:</strong> <?php echo htmlspecialchars($cphone); ?></p>
                        </div>
                        <div>
                            <p><strong>Tổng cộng:</strong> ₫<?php echo number_format($currentOrder['total'] ?? 0, 0, ',', '.'); ?></p>
                            <p><strong>Trạng thái:</strong> <?php echo $statusLabels[$currentOrder['status']] ?? $currentOrder['status']; ?></p>
                            <?php if (!empty($currentOrder['status']) && $currentOrder['status'] === 'cancelled'): ?>
                                <p style="font-size:12px;color:#666;">
                                    <strong>Lý do hủy:</strong> <?php echo htmlspecialchars($currentOrder['cancel_reason'] ?? '-'); ?><br>
                                    <?php if (!empty($currentOrder['original_status'])): ?>Trạng thái gốc: <?php echo htmlspecialchars($currentOrder['original_status']); ?><br><?php endif; ?>
                                <?php if (!empty($currentOrder['cancelled_at'])): ?>Thời gian: <?php echo date('d/m/Y H:i', strtotime($currentOrder['cancelled_at'])); ?><?php endif; ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Ảnh</th>
                                <th>Sản phẩm</th>
                                <th>Size</th>
                                <th>Đơn giá (₫)</th>
                                <th>Số lượng</th>
                                <th>Thành tiền (₫)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Debug: Check if we have items
                            if (empty($orderItems)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: #999; padding: 20px;">
                                        ❌ Không tìm thấy sản phẩm trong đơn hàng này (Order #<?php echo $orderId; ?>, Tab: <?php echo htmlspecialchars($tab); ?>, Items: <?php echo count($orderItems); ?>)
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($orderItems as $item): ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($item['image'])): ?>
                                                <img src="/assets/img/<?php echo htmlspecialchars($item['image']); ?>" class="product-img" alt="<?php echo htmlspecialchars($item['product_name'] ?? ''); ?>">
                                            <?php else: ?>
                                                <span style="color: #999;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($item['product_name'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($item['size'] ?? '-'); ?></td>
                                        <td><?php echo number_format($item['unit_price'] ?? 0, 0, ',', '.'); ?></td>
                                        <td><?php echo intval($item['quantity'] ?? 0); ?></td>
                                        <td><?php echo number_format($item['subtotal'] ?? 0, 0, ',', '.'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <?php if ($tab !== 'completed' && $tab !== 'cancelled' && !empty($currentOrder)): ?>
                        <div class="order-status-actions">
                            <form method="post" class="form-group">
                                <label><strong>Cập nhật trạng thái:</strong></label>
                                <div class="status-control">
                                    <select name="status" required>
                                        <?php foreach ($statusLabels as $key => $label): ?>
                                            <option value="<?php echo $key; ?>" <?php echo (isset($currentOrder['status']) && $currentOrder['status'] === $key) ? 'selected' : ''; ?>>
                                                <?php echo $label; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn-small">Cập nhật</button>
                                </div>
                            </form>
                            <form method="post" class="cancel-form">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="order_id" value="<?php echo $currentOrder['id']; ?>">
                                <input type="hidden" name="current_tab" value="<?php echo htmlspecialchars($tab); ?>">
                                <label for="cancel_reason_active"><strong>Lý do hủy:</strong></label>
                                <textarea id="cancel_reason_active" name="cancel_reason" rows="2" required placeholder="Nhập lý do hủy đơn" style="width:100%;"></textarea>
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?');">Hủy Đơn</button>
                            </form>
                        </div>
                    <?php elseif ($tab === 'completed' && !empty($currentOrder) && $currentOrder['status'] === 'completed'): ?>
                        <div class="order-status-actions">
                            <form method="post" class="cancel-form">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="order_id" value="<?php echo $currentOrder['id']; ?>">
                                <input type="hidden" name="current_tab" value="completed">
                                <label for="cancel_reason_completed"><strong>Hủy đơn hoàn thành - nhập lý do:</strong></label>
                                <textarea id="cancel_reason_completed" name="cancel_reason" rows="2" required placeholder="Nhập lý do hủy đơn" style="width:100%;"></textarea>
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Hủy đơn đã hoàn thành sẽ khôi phục tồn kho. Tiếp tục?');">Hủy Đơn Hoàn Thành</button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php
                    $backLink = isset($GLOBALS['admin_layout_included'])
                        ? '/pages/admin/dashboard.php?tab=orders&status=' . htmlspecialchars($tab)
                        : '/pages/admin/orders.php?tab=' . htmlspecialchars($tab);
                    ?>
                    <a href="<?php echo $backLink; ?>" class="btn btn-secondary">Quay lại</a>
                </div>
            <?php else: ?>
                <!-- Search View -->
                <div>
                    <form method="get" class="order-search">
                        <input type="hidden" name="tab" value="<?php echo isset($GLOBALS['admin_layout_included']) ? 'orders' : htmlspecialchars($tab); ?>">
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($tab); ?>">
                        <input type="text" name="search" placeholder="Tìm kiếm theo email hoặc địa chỉ..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                        <button type="submit" class="btn btn-primary">Tìm kiếm</button>
                        <?php if (!empty($searchQuery)): ?>
                            <a href="<?php echo isset($GLOBALS['admin_layout_included']) ? 'dashboard.php?tab=orders&status=' . htmlspecialchars($tab) : '/pages/admin/orders.php?tab=' . htmlspecialchars($tab); ?>" class="btn btn-secondary" style="display: flex; align-items: center;">Xóa</a>
                        <?php endif; ?>
                    </form>
                </div>

                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Khách hàng</th>
                            <th>Email</th>
                            <th>SĐT</th>
                            <th>Địa chỉ</th>
                            <th>Tổng cộng (₫)</th>
                            <th><?php echo ($tab === 'cancelled') ? 'Lý do hủy' : 'Trạng thái'; ?></th>
                            <th>
                                <?php
                                if ($tab === 'completed') echo 'Ngày hoàn thành';
                                elseif ($tab === 'cancelled') echo 'Ngày hủy';
                                else echo 'Ngày tạo';
                                ?>
                            </th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><?php echo (($tab === 'completed' || $tab === 'cancelled') && !empty($order['order_id'])) ? $order['order_id'] : $order['id']; ?></td>
                                <?php
                                $displayName = !empty($order['user_name']) ? $order['user_name'] : 'Guest';
                                $displayEmail = !empty($order['user_email']) ? $order['user_email'] : '';
                                $displayPhone = !empty($order['user_phone']) ? $order['user_phone'] : '';

                                // Try to extract contact info from shipping_address if user fields are empty
                                if ((empty($displayEmail) || empty($displayPhone)) && !empty($order['shipping_address'])) {
                                    $tempAddr = $order['shipping_address'];
                                    if (strpos($tempAddr, '||') !== false) {
                                        list($addr, $contact) = explode('||', $tempAddr, 2);
                                        if (preg_match('/Tên:\s*([^|]+)\s*\|\s*Email:\s*([^|]+)\s*\|\s*SĐT:\s*(.+)/', trim($contact), $m)) {
                                            if (empty($displayName) || $displayName === 'Guest') $displayName = trim($m[1]);
                                            if (empty($displayEmail)) $displayEmail = trim($m[2]);
                                            if (empty($displayPhone)) $displayPhone = trim($m[3]);
                                        }
                                    }
                                }
                                ?>
                                <td><?php echo htmlspecialchars($displayName); ?></td>
                                <td><?php echo htmlspecialchars($displayEmail); ?></td>
                                <td><?php echo htmlspecialchars($displayPhone); ?></td>
                                <td>
                                    <?php
                                    $displayAddr = !empty($order['shipping_address']) ? $order['shipping_address'] : '';
                                    if (!empty($displayAddr) && strpos($displayAddr, '||') !== false) {
                                        list($displayAddr, $contact) = explode('||', $displayAddr, 2);
                                    }
                                    if (!empty($displayAddr)) {
                                        echo htmlspecialchars(substr(trim($displayAddr), 0, 50));
                                        if (strlen(trim($displayAddr)) > 50) echo '...';
                                    }
                                    ?>
                                </td>
                                <td><?php echo number_format($order['total'], 0, ',', '.'); ?></td>
                                <td>
                                    <?php if ($tab === 'cancelled'): ?>
                                        <?php
                                        $reason = $order['cancel_reason'] ?? '';
                                        $shortReason = strlen($reason) > 80 ? substr($reason, 0, 80) . '...' : $reason;
                                        echo htmlspecialchars($shortReason ?: '-');
                                        ?>
                                    <?php else: ?>
                                        <span class="status-badge <?php echo $order['status']; ?>">
                                            <?php echo $statusLabels[$order['status']] ?? $order['status']; ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $dateField = $tab === 'completed'
                                        ? ($order['completed_at'] ?? null)
                                        : ($tab === 'cancelled' ? ($order['cancelled_at'] ?? null) : ($order['created_at'] ?? null));
                                    echo !empty($dateField) ? date('d/m/Y H:i', strtotime($dateField)) : '-';
                                    ?>
                                </td>
                                <td>
                                    <a href="<?php echo isset($GLOBALS['admin_layout_included']) ? 'dashboard.php?tab=orders&status=' . htmlspecialchars($tab) . '&id=' . $order['id'] : '/pages/admin/orders.php?tab=' . htmlspecialchars($tab) . '&id=' . $order['id']; ?>" class="btn btn-secondary">Chi tiết</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; color: #999; padding: 20px;"><?php echo !empty($searchQuery) ? 'Không tìm thấy đơn hàng nào' : 'Không có đơn hàng nào'; ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            </main>
            <?php
            if ($isDirectAccess):
            ?>
    </div>

    <?php include '../../includes/footer.php'; ?>
<?php
            endif;
?>