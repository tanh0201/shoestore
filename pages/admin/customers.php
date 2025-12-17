<?php
if (!isset($_SESSION)) session_start();
if (empty($_SESSION['user']) || (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] !== 'admin') && $_SESSION['user']['email'] !== 'admin@gmail.com') {
    header('Location: /index.php');
    exit;
}

include '../../config.php';

// Detect whether this page is accessed directly (not already included by a layout)
$isDirectAccess = !isset($GLOBALS['admin_layout_included']);
if ($isDirectAccess) {
    include '../../includes/header.php';
    include '../../includes/navbar.php';
    $GLOBALS['admin_layout_included'] = true;
}

$message = '';
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$userId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle delete
if ($action === 'delete' && $userId > 0) {
    $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    if ($stmt->execute()) {
        $message = 'Tài khoản khách hàng đã được xóa';
    }
    $stmt->close();
    $action = 'list';
}

// Fetch customers with search
$customers = [];
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

if (!empty($searchQuery)) {
    // Search by name, email or phone
    $searchLike = '%' . $searchQuery . '%';
    $sql = 'SELECT id, name, email, phone, created_at FROM users WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY created_at DESC';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sss', $searchLike, $searchLike, $searchLike);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $customers[] = $row;
        }
    }
    $stmt->close();
} else {
    $sql = 'SELECT id, name, email, phone, created_at FROM users ORDER BY created_at DESC';
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $customers[] = $row;
        }
    }
}

?>


<?php
if ($isDirectAccess):
?>
    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <h3>Admin</h3>
            <ul class="admin-nav">
                <li><a href="/pages/admin/dashboard.php?tab=products">Danh mục sản phẩm</a></li>
                <li><a href="/pages/admin/dashboard.php?tab=promotions">Danh mục khuyến mãi</a></li>
                <li><a href="/pages/admin/dashboard.php?tab=orders">Danh mục đơn hàng</a></li>
                <li><a href="/pages/admin/dashboard.php?tab=customers" style="background: #f1f1f1;">Danh mục khách hàng</a></li>
                <li><a href="/pages/admin/dashboard.php?tab=banners">Danh mục thay đổi banner</a></li>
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
            <h2>Danh mục khách hàng</h2>

            <?php if (!empty($message)): ?>
                <div class="msg"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <div>
                <form method="get" action="/pages/admin/customers.php" class="order-search">
                    <input type="text" name="search" placeholder="Tìm kiếm theo tên, email hoặc số điện thoại..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <button type="submit" class="btn btn-primary">Tìm kiếm</button>
                    <?php if (!empty($searchQuery)): ?>
                        <a href="/pages/admin/customers.php" class="btn btn-secondary" style="display: flex; align-items: center;">Xóa</a>
                    <?php endif; ?>
                </form>
            </div>

            <table class="customers-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên</th>
                        <th>Email</th>
                        <th>Số điện thoại</th>
                        <th>Ngày tạo</th>
                        <th>Thao tác</th>
                    </tr>
                    <?php if (!empty($searchQuery)): ?>
                        <tr style="background: #e3f2fd;">
                            <td colspan="6" style="text-align: center; color: #1976d2; font-size: 13px; padding: 8px;">
                                Tìm thấy <?php echo count($customers); ?> kết quả cho: <strong><?php echo htmlspecialchars($searchQuery); ?></strong>
                            </td>
                        </tr>
                    <?php endif; ?>
                </thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td><?php echo $customer['id']; ?></td>
                            <td><?php echo htmlspecialchars($customer['name']); ?></td>
                            <td><?php echo htmlspecialchars($customer['email']); ?></td>
                            <td><?php echo htmlspecialchars($customer['phone'] ?? ''); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($customer['created_at'])); ?></td>
                            <td>
                                <a href="/pages/admin/customers.php?action=history&id=<?php echo $customer['id']; ?>" class="btn btn-secondary" style="margin-right:6px;">Lịch sử mua</a>
                                <a href="/pages/admin/customers.php?action=delete&id=<?php echo $customer['id']; ?>" class="btn btn-danger" onclick="return confirm('Bạn chắc chắn muốn xóa tài khoản này?');">Xóa</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #999; padding: 20px;">
                                <?php echo !empty($searchQuery) ? 'Không tìm thấy khách hàng nào' : 'Không có khách hàng nào'; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php
            // Hiển thị lịch sử mua hàng của khách hàng
            if ($action === 'history' && $userId > 0) {
                echo '<h3 style="margin-top:32px;">Lịch sử mua hàng của khách hàng</h3>';
                $sql = 'SELECT h.*, GROUP_CONCAT(ohi.product_name SEPARATOR ", ") AS products, SUM(ohi.subtotal) AS total_amount FROM order_history h LEFT JOIN order_history_items ohi ON h.id = ohi.history_id WHERE h.user_id = ? GROUP BY h.id ORDER BY h.completed_at DESC';
                $stmt = $conn->prepare($sql);
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $result = $stmt->get_result();
                echo '<table class="customers-table" style="margin-top:12px;">';
                echo '<thead><tr><th>ID đơn hàng</th><th>Sản phẩm</th><th>Tổng tiền</th><th>Ngày hoàn thành</th></tr></thead><tbody>';
                while ($row = $result->fetch_assoc()) {
                    echo '<tr>';
                    echo '<td>' . $row['order_id'] . '</td>';
                    echo '<td>' . htmlspecialchars($row['products']) . '</td>';
                    echo '<td>₫' . number_format($row['total_amount'], 0, ',', '.') . '</td>';
                    echo '<td>' . date('d/m/Y H:i', strtotime($row['completed_at'])) . '</td>';
                    echo '</tr>';
                }
                echo '</tbody></table>';
                $stmt->close();
            }
            // Kết thúc nội dung chính
            if ($isDirectAccess) {
                echo '</main></div>';
                include '../../includes/footer.php';
            } else {
                echo '</main>';
            }
