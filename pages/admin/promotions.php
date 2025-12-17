<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
// Ensure output buffering is active so this page can perform header() redirects
if (!ob_get_level()) ob_start();

// Admin only
if (empty($_SESSION['user']) || (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] !== 'admin') && $_SESSION['user']['email'] !== 'admin@gmail.com') {
    header('Location: /index.php');
    exit;
}

include '../../config.php';

// Prepare action/id early so we can handle destructive actions before any layout output
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$promoId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// helper redirect that falls back to JS/meta when headers already sent
function do_redirect($url)
{
    if (!headers_sent()) {
        header("Location: $url");
        exit;
    }
    $safe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    echo '<script>window.location.href="' . $safe . '";</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . $safe . '"></noscript>';
    exit;
}

// Handle delete early (before including header/navbar) so header redirects work
if ($action === 'delete' && $promoId > 0) {
    $stmt = $conn->prepare('DELETE FROM promotions WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $promoId);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = 'Chương trình khuyến mãi đã được xóa';
            do_redirect('/pages/admin/dashboard.php?tab=promotions');
        }
        $stmt->close();
    }
}

// We'll include header/navbar later (after processing POST actions)
$include_layout_here = false;

$message = '';
$error = '';

// Check for success message from redirect
if (!empty($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $discount = isset($_POST['discount']) ? intval($_POST['discount']) : 0;
    $startDate = isset($_POST['start_date']) ? $_POST['start_date'] : '';
    $endDate = isset($_POST['end_date']) ? $_POST['end_date'] : '';
    $productIds = isset($_POST['products']) ? array_map('intval', (array)$_POST['products']) : [];

    if (empty($name) || $discount <= 0 || empty($startDate) || empty($productIds)) {
        $error = 'Vui lòng điền đầy đủ thông tin khuyến mãi';
    } else {
        if (isset($_POST['add_promotion'])) {
            $stmt = $conn->prepare('INSERT INTO promotions (name, discount_percent, start_date, end_date, active) VALUES (?, ?, ?, ?, 1)');
            $stmt->bind_param('siss', $name, $discount, $startDate, $endDate);
            if ($stmt->execute()) {
                $newPromoId = $stmt->insert_id;
                $stmt->close();

                // Add products to promotion
                $stmt = $conn->prepare('INSERT INTO promotion_products (promotion_id, product_id) VALUES (?, ?)');
                foreach ($productIds as $pid) {
                    $stmt->bind_param('ii', $newPromoId, $pid);
                    $stmt->execute();
                }
                $stmt->close();
                $_SESSION['success_message'] = 'Chương trình khuyến mãi đã được tạo thành công';
                do_redirect('/pages/admin/dashboard.php?tab=promotions');
            } else {
                $error = 'Lỗi khi tạo khuyến mãi: ' . $stmt->error;
            }
        } elseif (isset($_POST['edit_promotion']) && $promoId > 0) {
            $stmt = $conn->prepare('UPDATE promotions SET name = ?, discount_percent = ?, start_date = ?, end_date = ? WHERE id = ?');
            $stmt->bind_param('sissi', $name, $discount, $startDate, $endDate, $promoId);
            if ($stmt->execute()) {
                $stmt->close();

                // Delete old product associations
                $stmt = $conn->prepare('DELETE FROM promotion_products WHERE promotion_id = ?');
                $stmt->bind_param('i', $promoId);
                $stmt->execute();
                $stmt->close();

                // Add new product associations
                $stmt = $conn->prepare('INSERT INTO promotion_products (promotion_id, product_id) VALUES (?, ?)');
                foreach ($productIds as $pid) {
                    $stmt->bind_param('ii', $promoId, $pid);
                    $stmt->execute();
                }
                $stmt->close();
                $_SESSION['success_message'] = 'Chương trình khuyến mãi đã được cập nhật thành công';
                do_redirect('/pages/admin/dashboard.php?tab=promotions');
            } else {
                $error = 'Lỗi khi cập nhật khuyến mãi: ' . $stmt->error;
            }
        }
    }
}

// Fetch promotions
$promotions = [];
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
if ($action === 'list' || $action === 'edit') {
    if (!empty($searchQuery)) {
        $sql = 'SELECT * FROM promotions WHERE name LIKE ? OR CAST(discount_percent AS CHAR) LIKE ? ORDER BY start_date DESC';
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $search_param = '%' . $searchQuery . '%';
            $stmt->bind_param('ss', $search_param, $search_param);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $promotions[] = $row;
            }
            $stmt->close();
        }
    } else {
        $sql = 'SELECT * FROM promotions ORDER BY start_date DESC';
        $result = $conn->query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $promotions[] = $row;
            }
        }
    }
}

// Fetch current promotion for edit
$currentPromo = null;
$selectedProducts = [];
if ($action === 'edit' && $promoId > 0) {
    $stmt = $conn->prepare('SELECT * FROM promotions WHERE id = ?');
    $stmt->bind_param('i', $promoId);
    $stmt->execute();
    $currentPromo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($currentPromo) {
        $stmt = $conn->prepare('SELECT product_id FROM promotion_products WHERE promotion_id = ?');
        $stmt->bind_param('i', $promoId);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $selectedProducts[] = $row['product_id'];
        }
        $stmt->close();
    }
}

// Fetch all products
$allProducts = [];
$sql = 'SELECT id, name, price FROM products ORDER BY name ASC';
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $allProducts[] = $row;
    }
}

// Include header/navbar now that we've processed POST/delete actions
if (!isset($GLOBALS['admin_layout_included'])) {
    include '../../includes/header.php';
    include '../../includes/navbar.php';
    $GLOBALS['admin_layout_included'] = true;
    $include_layout_here = true;
}

?>


<div class="admin-container">
    <h1>Danh mục khuyến mãi</h1>

    <div class="promotions-section">

        <?php if (!empty($message)): ?>
            <div class="msg success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="msg error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($action === 'add' || $action === 'edit'): ?>
            <form method="post">
                <div class="form-group">
                    <label>Tên chương trình khuyến mãi</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($currentPromo['name'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label>Giảm giá (%)</label>
                    <input type="number" name="discount" min="1" max="100" value="<?php echo $currentPromo['discount_percent'] ?? ''; ?>" required>
                </div>

                <div class="form-group">
                    <label>Ngày bắt đầu</label>
                    <input type="date" name="start_date" value="<?php echo $currentPromo['start_date'] ?? ''; ?>" required>
                </div>

                <div class="form-group">
                    <label>Ngày kết thúc</label>
                    <input type="date" name="end_date" value="<?php echo $currentPromo['end_date'] ?? ''; ?>">
                </div>

                <div class="form-group">
                    <label><strong>Chọn sản phẩm áp dụng</strong></label>
                    <input type="text" id="productSearch" placeholder="🔍 Tìm kiếm sản phẩm..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 12px; font-size: 14px;">
                    <div class="products-list" id="productsList">
                        <?php foreach ($allProducts as $product): ?>
                            <div class="product-checkbox" data-product-id="<?php echo $product['id']; ?>" data-product-name="<?php echo htmlspecialchars($product['name']); ?>">
                                <label>
                                    <input type="checkbox" name="products[]" value="<?php echo $product['id']; ?>"
                                        <?php echo in_array($product['id'], $selectedProducts) ? 'checked' : ''; ?>>
                                    <?php echo htmlspecialchars($product['name']); ?> (₫<?php echo number_format($product['price'], 0, ',', '.'); ?>)
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const searchInput = document.getElementById('productSearch');
                        const productsList = document.getElementById('productsList');
                        const productCheckboxes = productsList.querySelectorAll('.product-checkbox');

                        searchInput.addEventListener('input', function(e) {
                            const query = e.target.value.toLowerCase();

                            productCheckboxes.forEach(checkbox => {
                                const productName = checkbox.getAttribute('data-product-name').toLowerCase();
                                if (productName.includes(query)) {
                                    checkbox.style.display = '';
                                } else {
                                    checkbox.style.display = 'none';
                                }
                            });
                        });
                    });
                </script>

                <div>
                    <?php if ($action === 'add'): ?>
                        <button type="submit" name="add_promotion" class="btn">Tạo khuyến mãi</button>
                    <?php else: ?>
                        <button type="submit" name="edit_promotion" class="btn">Cập nhật khuyến mãi</button>
                    <?php endif; ?>
                    <a href="/pages/admin/dashboard.php?tab=promotions" class="btn btn-secondary" style="text-decoration: none;">Hủy</a>
                </div>
            </form>
        <?php else: ?>
            <div style="margin-bottom: 16px;">
                <a href="/pages/admin/dashboard.php?tab=promotions&action=add" class="btn">+ Tạo khuyến mãi</a>
            </div>

            <div>
                <form method="get" action="/pages/admin/dashboard.php" class="order-search">
                    <input type="hidden" name="tab" value="promotions">
                    <input type="text" name="search" placeholder="Tìm kiếm theo tên hoặc % giảm giá..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <button type="submit" class="btn btn-primary">Tìm kiếm</button>
                    <?php if (!empty($searchQuery)): ?>
                        <a href="/pages/admin/dashboard.php?tab=promotions" class="btn btn-secondary" style="display: flex; align-items: center;">Xóa</a>
                    <?php endif; ?>
                </form>
            </div>

            <table class="promotions-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên chương trình</th>
                        <th>Giảm giá (%)</th>
                        <th>Bắt đầu</th>
                        <th>Kết thúc</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                    <?php if (!empty($searchQuery)): ?>
                        <tr style="background: #e3f2fd;">
                            <td colspan="7" style="text-align: center; color: #1976d2; font-size: 13px; padding: 8px;">
                                Tìm thấy <?php echo count($promotions); ?> kết quả cho: <strong><?php echo htmlspecialchars($searchQuery); ?></strong>
                            </td>
                        </tr>
                    <?php endif; ?>
                </thead>
                <tbody>
                    <?php foreach ($promotions as $promo): ?>
                        <tr>
                            <td><?php echo $promo['id']; ?></td>
                            <td><?php echo htmlspecialchars($promo['name']); ?></td>
                            <td>-<?php echo $promo['discount_percent']; ?>%</td>
                            <td><?php echo date('d/m/Y', strtotime($promo['start_date'])); ?></td>
                            <td><?php echo $promo['end_date'] ? date('d/m/Y', strtotime($promo['end_date'])) : 'Không có'; ?></td>
                            <td>
                                <?php
                                $today = date('Y-m-d');
                                $isActive = ($today >= $promo['start_date']) && (empty($promo['end_date']) || $today <= $promo['end_date']);
                                ?>
                                <span style="padding: 4px 8px; background: <?php echo $isActive ? '#d4edda' : '#e6e6e6'; ?>; border-radius: 3px; font-size: 12px;">
                                    <?php echo $isActive ? 'Đang áp dụng' : 'Chưa/Hết hạn'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="/pages/admin/dashboard.php?tab=promotions&action=edit&id=<?php echo $promo['id']; ?>" class="btn btn-secondary" style="padding: 6px 10px; font-size: 12px;">Sửa</a>
                                    <a href="/pages/admin/dashboard.php?tab=promotions&action=delete&id=<?php echo $promo['id']; ?>" class="btn btn-danger" style="padding: 6px 10px; font-size: 12px;" onclick="return confirm('Xóa chương trình này?');">Xóa</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($promotions)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #999; padding: 20px;">Không có chương trình khuyến mãi nào</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($include_layout_here)) {
    include '../../includes/footer.php';
} ?>