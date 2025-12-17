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
$productId = isset($_GET['id']) ? intval($_GET['id']) : 0;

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
if ($action === 'delete' && $productId > 0) {
    $imgFile = '';
    $stmt = $conn->prepare('SELECT image FROM products WHERE id = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            $imgFile = $row['image'] ?? '';
        }
        $stmt->close();
    }

    $stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $productId);
        if ($stmt->execute()) {
            if (!empty($imgFile)) {
                $countStmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM products WHERE image = ?');
                if ($countStmt) {
                    $countStmt->bind_param('s', $imgFile);
                    $countStmt->execute();
                    $cntRes = $countStmt->get_result();
                    if ($cntRes && $cntRow = $cntRes->fetch_assoc()) {
                        $cnt = intval($cntRow['cnt']);
                        if ($cnt === 0) {
                            $imgPath = __DIR__ . '/../../assets/img/' . $imgFile;
                            if (file_exists($imgPath) && is_file($imgPath)) {
                                @unlink($imgPath);
                            }
                        }
                    }
                    $countStmt->close();
                }
            }
            // Use PRG redirect back to dashboard so admin layout (sidebar) remains
            $_SESSION['success_message'] = 'Sản phẩm đã được xóa';
            do_redirect('/pages/admin/dashboard.php?tab=products');
        }
        $stmt->close();
    }
}

// We'll include header/navbar later (after processing POST actions)
$include_layout_here = false;

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$productId = isset($_GET['id']) ? intval($_GET['id']) : 0;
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
    $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    // original_price removed — no longer collected from admin form
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $brand = isset($_POST['brand']) ? trim($_POST['brand']) : '';
    $category = isset($_POST['category']) ? trim($_POST['category']) : '';
    $stock = isset($_POST['stock']) ? intval($_POST['stock']) : 0;
    // Sizes: collect quantities for sizes 35..43
    $sizesArr = [];
    for ($s = 35; $s <= 43; $s++) {
        $key = 'size_' . $s;
        if (isset($_POST[$key])) {
            $q = intval($_POST[$key]);
            if ($q > 0) $sizesArr[(string)$s] = $q;
        }
    }
    $sizesJson = !empty($sizesArr) ? json_encode($sizesArr, JSON_UNESCAPED_UNICODE) : null;

    // Handle image upload
    $image = '';
    if (!empty($_FILES['image']['name'])) {
        $file = $_FILES['image'];
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $error = 'Định dạng ảnh không hợp lệ. Chỉ chấp nhận: jpg, jpeg, png, gif, webp';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = 'Ảnh quá lớn (tối đa 5MB)';
        } else {
            $uploadDir = __DIR__ . '/../../assets/img/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                $image = $filename;
            } else {
                $error = 'Không thể tải ảnh lên';
            }
        }
    }

    if (!$error && !empty($name) && $price >= 0) {
        if (isset($_POST['add_product'])) {
            // Add new product (original_price removed)
            $stmt = $conn->prepare('INSERT INTO products (name, price, description, image, brand, category, sizes, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            if ($stmt) {
                $stmt->bind_param('sdsssssi', $name, $price, $description, $image, $brand, $category, $sizesJson, $stock);
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = 'Sản phẩm đã được thêm thành công';
                    do_redirect('/pages/admin/dashboard.php?tab=products');
                } else {
                    $error = 'Lỗi khi thêm sản phẩm: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $error = 'Lỗi chuẩn bị câu lệnh: ' . $conn->error;
            }
        } elseif (isset($_POST['edit_product']) && $productId > 0) {
            // Edit existing product
            $oldImage = '';
            $simg = $conn->prepare('SELECT image FROM products WHERE id = ? LIMIT 1');
            if ($simg) {
                $simg->bind_param('i', $productId);
                $simg->execute();
                $r = $simg->get_result();
                if ($r && $rowImg = $r->fetch_assoc()) {
                    $oldImage = $rowImg['image'] ?? '';
                }
                $simg->close();
            }
            // original_price removed from update
            $setClauses = ['name = ?', 'price = ?', 'description = ?', 'brand = ?', 'category = ?', 'stock = ?'];
            $types = 'sdsssi';
            $values = [$name, $price, $description, $brand, $category, $stock];

            if (!empty($image)) {
                $setClauses[] = 'image = ?';
                $types .= 's';
                $values[] = $image;
            }
            $setClauses[] = 'sizes = ?';
            $types .= 's';
            $values[] = $sizesJson;

            $values[] = $productId;
            $sql = 'UPDATE products SET ' . implode(', ', $setClauses) . ' WHERE id = ?';
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param($types . 'i', ...$values);
                if ($stmt->execute()) {
                    // Delete old image if new one uploaded
                    if (!empty($image) && !empty($oldImage) && $oldImage !== $image) {
                        $countStmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM products WHERE image = ?');
                        if ($countStmt) {
                            $countStmt->bind_param('s', $oldImage);
                            $countStmt->execute();
                            $cntRes = $countStmt->get_result();
                            if ($cntRes && $cntRow = $cntRes->fetch_assoc()) {
                                $cnt = intval($cntRow['cnt']);
                                if ($cnt === 0) {
                                    $oldPath = __DIR__ . '/../../assets/img/' . $oldImage;
                                    if (file_exists($oldPath) && is_file($oldPath)) {
                                        @unlink($oldPath);
                                    }
                                }
                            }
                            $countStmt->close();
                        }
                    }
                    $_SESSION['success_message'] = 'Sản phẩm đã được cập nhật thành công';
                    do_redirect('/pages/admin/dashboard.php?tab=products');
                } else {
                    $error = 'Lỗi khi cập nhật sản phẩm: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $error = 'Lỗi chuẩn bị câu lệnh: ' . $conn->error;
            }
        }
    } elseif (!$error) {
        $error = 'Vui lòng điền đầy đủ thông tin sản phẩm';
    }
}

// (delete handled earlier to allow header redirects before output)

// Load products for list view
$products = [];
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($action === 'list' || $action === 'edit') {
    if (!empty($searchQuery)) {
        // Search by product name or brand
        $searchLike = '%' . $searchQuery . '%';
        $sql = 'SELECT * FROM products WHERE name LIKE ? OR brand LIKE ? ORDER BY id DESC';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $searchLike, $searchLike);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $sql = 'SELECT * FROM products ORDER BY id DESC';
        $result = $conn->query($sql);
    }

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }
}

// Load product for edit form
$currentProduct = null;
if ($action === 'edit' && $productId > 0) {
    $stmt = $conn->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $currentProduct = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Include header/navbar now that we've processed POST/delete actions
if (!isset($GLOBALS['admin_layout_included'])) {
    include '../../includes/header.php';
    include '../../includes/navbar.php';
    $GLOBALS['admin_layout_included'] = true;
    $include_layout_here = true;
}

?>


<?php if (!isset($GLOBALS['admin_layout_included'])) { ?>
    <div class="admin-container">
        <h1>Quản lý Sản phẩm</h1>

        <div class="products-section">
        <?php } else { ?>
            <div class="products-section">
            <?php } ?>
            <h2>Danh mục sản phẩm</h2>

            <?php if (!empty($message)): ?>
                <div class="msg success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="msg error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($action === 'add' || $action === 'edit'): ?>
                <form method="post" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Tên sản phẩm</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($currentProduct['name'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Giá bán (₫)</label>
                        <input type="number" name="price" step="1000" value="<?php echo $currentProduct['price'] ?? ''; ?>" required>
                    </div>

                    <!-- original_price removed -->

                    <div class="form-group">
                        <label>Mô tả</label>
                        <textarea name="description"><?php echo htmlspecialchars($currentProduct['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Hãng</label>
                        <select name="brand" required>
                            <option value="">-- Chọn hãng --</option>
                            <option value="Adidas" <?php echo (($currentProduct['brand'] ?? '') === 'Adidas') ? 'selected' : ''; ?>>Adidas</option>
                            <option value="Asics" <?php echo (($currentProduct['brand'] ?? '') === 'Asics') ? 'selected' : ''; ?>>Asics</option>
                            <option value="Converse" <?php echo (($currentProduct['brand'] ?? '') === 'Converse') ? 'selected' : ''; ?>>Converse</option>
                            <option value="MLB" <?php echo (($currentProduct['brand'] ?? '') === 'MLB') ? 'selected' : ''; ?>>MLB</option>
                            <option value="New Balance" <?php echo (($currentProduct['brand'] ?? '') === 'New Balance') ? 'selected' : ''; ?>>New Balance</option>
                            <option value="Nike" <?php echo (($currentProduct['brand'] ?? '') === 'Nike') ? 'selected' : ''; ?>>Nike</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Danh mục</label>
                        <select name="category">
                            <option value="">-- Chọn danh mục --</option>
                            <option value="Nam" <?php echo (($currentProduct['category'] ?? '') === 'Nam') ? 'selected' : ''; ?>>Nam</option>
                            <option value="Nữ" <?php echo (($currentProduct['category'] ?? '') === 'Nữ') ? 'selected' : ''; ?>>Nữ</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Kích cỡ (số lượng theo size)</label>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;">
                            <?php
                            $curSizes = [];
                            if (!empty($currentProduct['sizes'])) {
                                $tmp = json_decode($currentProduct['sizes'], true);
                                if (is_array($tmp)) $curSizes = $tmp;
                            }
                            for ($s = 35; $s <= 43; $s++):
                                $val = isset($curSizes[(string)$s]) ? intval($curSizes[(string)$s]) : 0;
                            ?>
                                <div style="display:flex;flex-direction:column;align-items:center;min-width:80px;">
                                    <label style="font-weight:600;"><?php echo $s; ?></label>
                                    <input type="number" name="size_<?php echo $s; ?>" min="0" value="<?php echo $val; ?>" style="width:72px;">
                                </div>
                            <?php endfor; ?>
                        </div>
                        <small style="color:#666;">Nhập số lượng cho mỗi size (0 = không có)</small>
                    </div>

                    <div class="form-group">
                        <label>Ảnh sản phẩm</label>
                        <?php if (!empty($currentProduct['image'])): ?>
                            <div style="margin-bottom: 8px;">
                                <img src="/assets/img/<?php echo htmlspecialchars($currentProduct['image']); ?>" style="max-width: 120px; border-radius: 4px;">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="image" accept="image/*">
                    </div>

                    <div>
                        <?php if ($action === 'add'): ?>
                            <button type="submit" name="add_product" class="btn">Thêm sản phẩm</button>
                        <?php else: ?>
                            <button type="submit" name="edit_product" class="btn">Cập nhật sản phẩm</button>
                        <?php endif; ?>
                        <a href="/pages/admin/dashboard.php?tab=products" class="btn btn-secondary" style="text-decoration: none; display: inline-block;">Hủy</a>
                    </div>
                </form>
            <?php else: ?>
                <div style="margin-bottom: 16px;">
                    <a href="/pages/admin/dashboard.php?tab=products&action=add" class="btn">+ Thêm sản phẩm</a>
                </div>

                <div>
                    <form method="get" class="order-search">
                        <input type="hidden" name="tab" value="products">
                        <input type="text" name="search" placeholder="Tìm kiếm theo tên hoặc hãng..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                        <button type="submit" class="btn btn-primary">Tìm kiếm</button>
                        <?php if (!empty($searchQuery)): ?>
                            <a href="/pages/admin/dashboard.php?tab=products" class="btn btn-secondary" style="display: flex; align-items: center;">Xóa</a>
                        <?php endif; ?>
                    </form>
                </div>

                <table class="products-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Ảnh</th>
                            <th>Tên</th>
                            <th>Hãng</th>
                            <th>Giá (₫)</th>
                            <th>Kích cỡ</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: #999;"><?php echo !empty($searchQuery) ? 'Không tìm thấy sản phẩm nào' : 'Không có sản phẩm nào'; ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo $product['id']; ?></td>
                                    <td>
                                        <?php if (!empty($product['image'])): ?>
                                            <img src="/assets/img/<?php echo htmlspecialchars($product['image']); ?>" class="product-img">
                                        <?php else: ?>
                                            <span style="color: #999;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['brand']); ?></td>
                                    <td><?php echo number_format($product['price'], 0, ',', '.'); ?></td>
                                    <td><?php echo htmlspecialchars($product['sizes'] ?? '-'); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="/pages/admin/dashboard.php?tab=products&action=edit&id=<?php echo $product['id']; ?>" class="btn">Sửa</a>
                                            <a href="/pages/admin/dashboard.php?tab=products&action=delete&id=<?php echo $product['id']; ?>" class="btn btn-danger" onclick="return confirm('Bạn chắc chắn muốn xóa?');">Xóa</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($include_layout_here)) {
            include '../../includes/footer.php';
        } ?>