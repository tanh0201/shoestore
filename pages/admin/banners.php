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

$message = '';
$error = '';

// Handle banner upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $position = isset($_POST['position']) ? intval($_POST['position']) : 0;

    if ($position > 0 && $position <= 3 && !empty($_FILES['banner']['name'])) {
        $file = $_FILES['banner'];
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $error = 'Định dạng ảnh không hợp lệ. Chỉ chấp nhận: jpg, jpeg, png, gif, webp';
        } elseif ($file['size'] > 10 * 1024 * 1024) {
            $error = 'Ảnh quá lớn (tối đa 10MB)';
        } else {
            $uploadDir = __DIR__ . '/../../assets/img/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            // Get current banner to backup old image
            $currentBanner = null;
            $stmt = $conn->prepare('SELECT image_file FROM banners WHERE position = ? LIMIT 1');
            $stmt->bind_param('i', $position);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result && $row = $result->fetch_assoc()) {
                $currentBanner = $row['image_file'];
            }
            $stmt->close();

            // Delete old image and any previous backups for this banner base
            if ($currentBanner && file_exists($uploadDir . $currentBanner)) {
                $baseName = pathinfo($currentBanner, PATHINFO_FILENAME);
                // Find candidates that start with the baseName, then filter so we only remove
                // files where the character after the baseName is either '.' (same name with ext)
                // or '_' (our backup naming like banner_YYYYMMDDHHMMSS.ext). This avoids
                // matching banner1, banner2, etc.
                $candidates = glob($uploadDir . $baseName . '*');
                if ($candidates) {
                    foreach ($candidates as $candidate) {
                        $bn = basename($candidate);
                        if (strpos($bn, $baseName) !== 0) continue;
                        $after = isset($bn[strlen($baseName)]) ? $bn[strlen($baseName)] : '';
                        if ($after === '.' || $after === '_') {
                            @unlink($candidate);
                        }
                    }
                }
            }

            // Upload new image
            $filename = 'banner' . ($position > 1 ? $position - 1 : '') . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                // Update database
                $stmt = $conn->prepare('UPDATE banners SET image_file = ? WHERE position = ?');
                $stmt->bind_param('si', $filename, $position);
                $stmt->execute();
                $stmt->close();
                $message = 'Banner #' . $position . ' đã được cập nhật thành công';
            } else {
                $error = 'Không thể tải ảnh lên';
            }
        }
    } else {
        $error = 'Vui lòng chọn vị trí banner và chọn ảnh';
    }
}

// Fetch banners
$banners = [];
$sql = 'SELECT * FROM banners ORDER BY position ASC';
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $banners[] = $row;
    }
}

?>

<?php
$isDirectAccess = !isset($GLOBALS['admin_layout_included']);
if ($isDirectAccess):
?>
    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <h3>Admin</h3>
            <ul class="admin-nav">
                <li><a href="/pages/admin/dashboard.php?tab=products">Danh mục sản phẩm</a></li>
                <li><a href="/pages/admin/dashboard.php?tab=orders">Danh mục đơn hàng</a></li>
                <li><a href="/pages/admin/dashboard.php?tab=customers">Danh mục khách hàng</a></li>
                <li><a href="/pages/admin/dashboard.php?tab=banners" style="background: #f1f1f1;">Danh mục thay đổi banner</a></li>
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
            <h2>Danh mục thay đổi banner</h2>

            <?php if (!empty($message)): ?>
                <div class="msg"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="msg error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="banner-grid">
                <?php foreach ($banners as $banner): ?>
                    <div class="banner-card">
                        <h4>Banner #<?php echo $banner['position']; ?></h4>
                        <div class="banner-preview">
                            <img src="/assets/img/<?php echo htmlspecialchars($banner['image_file']); ?>" alt="Banner <?php echo $banner['position']; ?>">
                        </div>
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="position" value="<?php echo $banner['position']; ?>">
                            <div class="form-group">
                                <label>Chọn ảnh mới</label>
                                <input type="file" name="banner" accept="image/*" required>
                            </div>
                            <button type="submit" class="btn">Cập nhật Banner</button>
                        </form>
                    </div>
                <?php endforeach; ?>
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