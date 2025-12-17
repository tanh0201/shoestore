<?php
if (!isset($_SESSION)) session_start();
if (empty($_SESSION['user']) || (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] !== 'admin') && $_SESSION['user']['email'] !== 'admin@gmail.com') {
    header('Location: /index.php');
    exit;
}

include '../../config.php';
if (!isset($GLOBALS['admin_layout_included'])) {
    include '../../includes/header.php';
    include '../../includes/navbar.php';
    $GLOBALS['admin_layout_included'] = true;
}

$isDirectAccess = !isset($GLOBALS['admin_layout_included']);

// Initialize statistics variables
$total_orders = 0;
$completed_orders = 0;
$total_products = 0;
$total_customers = 0;
$total_revenue = 0;
$monthlyData = [];

try {
    // Get completed orders and revenue from order_history (exclude cancelled)
    $result = $conn->query("SELECT COUNT(*) as cnt, COALESCE(SUM(total), 0) as total FROM order_history WHERE status = 'completed'");
    if ($result) {
        $row = $result->fetch_assoc();
        $completed_orders = intval($row['cnt'] ?? 0);
        $total_revenue = floatval($row['total'] ?? 0);
    }

    // Get total active orders
    $result = $conn->query('SELECT COUNT(*) as cnt FROM orders');
    if ($result) {
        $row = $result->fetch_assoc();
        $total_orders = intval($row['cnt'] ?? 0);
    }

    // Get product count
    $result = $conn->query('SELECT COUNT(*) as cnt FROM products');
    if ($result) {
        $row = $result->fetch_assoc();
        $total_products = intval($row['cnt'] ?? 0);
    }

    // Get customer count
    $result = $conn->query('SELECT COUNT(*) as cnt FROM users');
    if ($result) {
        $row = $result->fetch_assoc();
        $total_customers = intval($row['cnt'] ?? 0);
    }

    // Get monthly revenue for the last 12 months
    for ($i = 11; $i >= 0; $i--) {
        $startDate = date('Y-m-01', strtotime("-$i months"));
        $endDate = date('Y-m-t', strtotime("-$i months"));
        $monthLabel = date('M', strtotime("-$i months"));

        // Orders from current month
        $sql1 = "SELECT COALESCE(SUM(total), 0) as total FROM orders 
                 WHERE DATE(created_at) >= '$startDate' AND DATE(created_at) <= '$endDate'";

        // Completed orders from current month
        $sql2 = "SELECT COALESCE(SUM(total), 0) as total FROM order_history 
             WHERE status = 'completed' AND DATE(completed_at) >= '$startDate' AND DATE(completed_at) <= '$endDate'";

        $monthTotal = 0;

        $result1 = $conn->query($sql1);
        if ($result1) {
            $row = $result1->fetch_assoc();
            $monthTotal += floatval($row['total'] ?? 0);
        }

        $result2 = $conn->query($sql2);
        if ($result2) {
            $row = $result2->fetch_assoc();
            $monthTotal += floatval($row['total'] ?? 0);
        }

        $monthlyData[$monthLabel] = $monthTotal;
    }
} catch (Exception $e) {
    // Silently handle any database errors
}

?>

<?php
if ($isDirectAccess):
?>
    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <h3>Admin</h3>
            <ul class="admin-nav">
                <li><a href="dashboard.php?tab=products">Danh mục sản phẩm</a></li>
                <li><a href="dashboard.php?tab=orders">Danh mục đơn hàng</a></li>
                <li><a href="dashboard.php?tab=customers">Danh mục khách hàng</a></li>
                <li><a href="dashboard.php?tab=banners">Danh mục thay đổi banner</a></li>
                <li><a href="dashboard.php?tab=promotions">Danh mục khuyến mãi</a></li>
                <li><a href="dashboard.php?tab=stats" style="background: #f1f1f1;">Danh mục thống kê</a></li>
            </ul>
        </aside>

        <main class="admin-content">
        <?php
    endif;
        ?>
        <h2 class="stats-title">Danh mục thống kê</h2>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Tổng đơn hàng</div>
                <div class="stat-value"><?php echo number_format($total_orders + $completed_orders, 0); ?></div>
            </div>
            <div class="stat-card revenue">
                <div class="stat-label">Tổng doanh thu</div>
                <div class="stat-value">₫<?php echo number_format($total_revenue, 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card completed">
                <div class="stat-label">Đơn hàng hoàn thành</div>
                <div class="stat-value"><?php echo number_format($completed_orders, 0); ?></div>
            </div>
            <div class="stat-card products">
                <div class="stat-label">Sản phẩm</div>
                <div class="stat-value"><?php echo $total_products; ?></div>
            </div>
            <div class="stat-card customers">
                <div class="stat-label">Khách hàng</div>
                <div class="stat-value"><?php echo $total_customers; ?></div>
            </div>
        </div>

        <div class="chart-container">
            <div class="chart-title">Doanh thu 12 tháng qua</div>
            <div style="position: relative; padding-bottom: 40px;">
                <?php if (!empty($monthlyData) && count($monthlyData) > 0): ?>
                    <div class="bar-chart">
                        <?php
                        $maxValue = max($monthlyData);
                        $maxValue = ($maxValue > 0) ? $maxValue : 1;

                        foreach ($monthlyData as $month => $value):
                            $value = (float)$value;
                            $percentage = ($value / $maxValue) * 100;
                            $displayValue = ($value > 0) ? '₫' . number_format($value / 1000000, 1) . 'M' : '₫0';
                        ?>
                            <div class="bar" style="height: <?php echo max($percentage, 5); ?>%;">
                                <div class="bar-value"><?php echo $displayValue; ?></div>
                                <div class="bar-label"><?php echo htmlspecialchars($month); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px 20px; color: #999;">Chưa có dữ liệu doanh thu</div>
                <?php endif; ?>
            </div>
        </div>
        </main>
        <?php
        if ($isDirectAccess):
        ?>
    </div>

    <?php include '../../includes/footer.php'; ?>
<?php
        endif;
?>