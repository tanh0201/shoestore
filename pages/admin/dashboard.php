<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
// Start output buffering so included admin panels can safely send header() redirects (PRG)
if (!ob_get_level()) ob_start();
// allow only admin
if (empty($_SESSION['user']) || (empty($_SESSION['user']['role']) && $_SESSION['user']['email'] !== 'admin@gmail.com') || (!empty($_SESSION['user']['role']) && $_SESSION['user']['role'] !== 'admin')) {
    header('Location: /index.php');
    exit;
}
include '../../includes/header.php';
include '../../includes/navbar.php';
// Mark that the admin layout (header/navbar) is already included so included panels don't re-include them
$GLOBALS['admin_layout_included'] = true;

// Compute admin counts for sidebar badges (orders by status, promotions count)
$orderCounts = ['pending' => 0, 'processing' => 0, 'shipping' => 0];
$promotionsCount = 0;
try {
    $cfgPath = __DIR__ . '/../../config.php';
    if (file_exists($cfgPath)) {
        require_once $cfgPath;
        if (!empty($conn)) {
            $res = $conn->query("SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $s = strtolower(trim($r['status'] ?? ''));
                    if (isset($orderCounts[$s])) $orderCounts[$s] = intval($r['cnt']);
                }
            }
            $pRes = $conn->query('SELECT COUNT(*) AS cnt FROM promotions');
            if ($pRes) {
                $pRow = $pRes->fetch_assoc();
                $promotionsCount = intval($pRow['cnt'] ?? 0);
            }
        }
    }
} catch (Exception $e) {
    // ignore
}
?>



<div class="admin-wrapper">
    <aside class="admin-sidebar">
        <h3>Admin</h3>
        <ul class="admin-nav">
            <li><a href="dashboard.php?tab=products">Danh mục sản phẩm</a></li>
            <li><a href="dashboard.php?tab=promotions">Danh mục khuyến mãi</a></li>
            <li><a href="dashboard.php?tab=orders">Danh mục đơn hàng<?php $pendingTotal = intval($orderCounts['pending'] ?? 0) + intval($orderCounts['processing'] ?? 0) + intval($orderCounts['shipping'] ?? 0);
                                                                    if ($pendingTotal > 0) echo ' <span class="count-badge">' . $pendingTotal . '</span>'; ?></a></li>
            <li><a href="dashboard.php?tab=customers">Danh mục khách hàng</a></li>
            <li><a href="dashboard.php?tab=banners">Danh mục thay đổi banner</a></li>
            <li><a href="dashboard.php?tab=stats">Danh mục thống kê</a></li>
        </ul>
    </aside>

    <main class="admin-content">
        <?php
        $tab = isset($_GET['tab']) ? $_GET['tab'] : 'stats';

        switch ($tab) {
            case 'products':
                include 'products.php';
                break;
            case 'promotions':
                if (file_exists(__DIR__ . '/promotions.php')) include 'promotions.php';
                else echo '<p>Quản lý khuyến mãi.</p>';
                break;
            case 'orders':
                // include the full orders admin panel
                if (file_exists(__DIR__ . '/orders.php')) include 'orders.php';
                else echo '<p>Quản lý đơn hàng. Danh sách đơn hàng sẽ xuất hiện ở đây.</p>';
                break;
            case 'customers':
                if (file_exists(__DIR__ . '/customers.php')) include 'customers.php';
                else echo '<p>Quản lý khách hàng. Danh sách khách hàng và chi tiết.</p>';
                break;
            case 'banners':
                if (file_exists(__DIR__ . '/banners.php')) include 'banners.php';
                else echo '<p>Thay đổi banner hiển thị trên trang chủ.</p>';
                break;
            case 'stats':
                if (file_exists(__DIR__ . '/stats.php')) include 'stats.php';
                else echo '<p>Thống kê: doanh thu, đơn hàng, sản phẩm bán chạy.</p>';
                break;
            default:
                echo '<p>Trang quản trị</p>';
        }
        ?>
    </main>
</div>

<?php include '../../includes/footer.php'; ?>