<?php
if (!ob_get_level()) ob_start();
session_start();
ob_clean();

// Allow both logged-in users and guests to view cart
// Redirect only if cart is empty and trying to checkout
// if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
//     header('Location: ../index.php');
//     exit;
// }
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<?php
include '../config.php';

$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$total_price = 0;

// Fetch available stock for each cart item
$cart_stock_info = [];
if (!empty($cart) && isset($conn)) {
    foreach ($cart as $key => $item) {
        $product_id = isset($item['product_id']) ? intval($item['product_id']) : 0;
        $size = isset($item['size']) ? $item['size'] : '';

        if ($product_id > 0 && $size !== '') {
            $stmt = $conn->prepare('SELECT sizes FROM products WHERE id = ? LIMIT 1');
            if ($stmt) {
                $stmt->bind_param('i', $product_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $sizesJson = $row['sizes'];
                    if (!empty($sizesJson)) {
                        $sizesArr = json_decode($sizesJson, true);
                        if (is_array($sizesArr) && isset($sizesArr[(string)$size])) {
                            $cart_stock_info[$key] = intval($sizesArr[(string)$size]);
                        }
                    }
                }
                $stmt->close();
            }
        }
    }
}

// calculate total more defensively in case some items use alternate keys
foreach ($cart as $item) {
    $price = 0;
    if (isset($item['product_price']) && $item['product_price'] !== '') {
        $price = intval($item['product_price']);
    } elseif (isset($item['price']) && $item['price'] !== '') {
        $price = intval($item['price']);
    }
    $qty = isset($item['quantity']) ? intval($item['quantity']) : 0;
    $total_price += $price * $qty;
}
?>

<section class="cart-section">
    <div class="cart-container">
        <h1>Giỏ Hàng</h1>

        <?php if (empty($cart)): ?>
            <div class="empty-cart">
                <p>Giỏ hàng của bạn trống</p>
                <a href="../index.php" class="btn btn-primary">Tiếp Tục Mua Hàng</a>
            </div>
        <?php else: ?>
            <div class="cart-content">
                <div class="cart-items-wrapper">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Sản Phẩm</th>
                                <th>Size</th>
                                <th>Giá</th>
                                <th>Số Lượng</th>
                                <th>Thành Tiền</th>
                                <th>Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody id="cartTableBody">
                            <?php foreach ($cart as $key => $item): ?>
                                <tr id="cart-item-<?php echo $key; ?>" class="cart-item-row" data-key="<?php echo htmlspecialchars($key); ?>" data-product-id="<?php echo htmlspecialchars(isset($item['product_id']) ? $item['product_id'] : (strpos($key, '_') !== false ? explode('_', $key)[0] : $key)); ?>">
                                    <td class="product-cell">
                                        <div class="cart-product-info">
                                            <?php
                                            // resolve image path robustly: accept stored filename or full path
                                            $imgFile = '';
                                            if (!empty($item['product_img'])) {
                                                $imgFile = $item['product_img'];
                                            } elseif (!empty($item['image'])) {
                                                $imgFile = $item['image'];
                                            } elseif (!empty($item['img'])) {
                                                $imgFile = $item['img'];
                                            }

                                            // default fallback
                                            if (empty($imgFile)) {
                                                $imgSrc = '/assets/img/banner.jpg';
                                            } else {
                                                // if the stored value already contains 'assets/img' or is absolute URL, use it
                                                if (strpos($imgFile, 'assets/img') !== false || strpos($imgFile, 'http') === 0 || strpos($imgFile, '/') === 0) {
                                                    $imgSrc = $imgFile;
                                                } else {
                                                    // build absolute path from web root for consistent resolution
                                                    $imgSrc = '/assets/img/' . ltrim($imgFile, '/\\');
                                                }
                                            }
                                            ?>
                                            <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars(isset($item['product_name']) ? $item['product_name'] : 'Sản phẩm'); ?>">
                                            <span><?php echo htmlspecialchars(isset($item['product_name']) ? $item['product_name'] : 'Sản phẩm'); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($item['size'] ?? '-'); ?></td>
                                    <td>
                                        <?php
                                        $display_price = 0;
                                        if (isset($item['product_price']) && $item['product_price'] !== '') {
                                            $display_price = intval($item['product_price']);
                                        } elseif (isset($item['price']) && $item['price'] !== '') {
                                            $display_price = intval($item['price']);
                                        }
                                        ?>
                                        ₫<?php echo number_format($display_price, 0, ',', '.'); ?>
                                    </td>
                                    <td>
                                        <div class="quantity-edit">
                                            <?php $max_stock = isset($cart_stock_info[$key]) ? $cart_stock_info[$key] : 999; ?>
                                            <button class="qty-btn" onclick="decreaseCartQty('<?php echo $key; ?>')">-</button>
                                            <input type="number" value="<?php echo isset($item['quantity']) ? $item['quantity'] : 1; ?>" min="1" max="<?php echo $max_stock; ?>" class="qty-input" id="qty-<?php echo $key; ?>" data-max="<?php echo $max_stock; ?>">
                                            <button class="qty-btn" onclick="increaseCartQty('<?php echo $key; ?>')">+</button>
                                        </div>
                                    </td>
                                    <td class="subtotal" id="subtotal-<?php echo $key; ?>">₫<?php echo number_format((isset($display_price) ? $display_price : 0) * (isset($item['quantity']) ? $item['quantity'] : 0), 0, ',', '.'); ?></td>
                                    <td>
                                        <button class="delete-btn" onclick="deleteItemDirect('<?php echo $key; ?>')">Xóa</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="cart-summary">
                    <div class="summary-item">
                        <span>Tổng Tiền:</span>
                        <span id="totalPrice" class="total-amount">₫<?php echo number_format($total_price, 0, ',', '.'); ?></span>
                    </div>
                    <button class="btn btn-checkout" onclick="checkout()">Đặt Hàng</button>
                    <a href="../index.php" class="btn btn-secondary">Tiếp Tục Mua Hàng</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Success Delete Modal -->
<div id="deleteSuccessModal" class="modal">
    <div class="modal-content modal-success">
        <span class="close" onclick="closeDeleteSuccessModal()">&times;</span>
        <h2>✓ Thành công!</h2>
        <p>Sản phẩm đã được xóa khỏi giỏ hàng</p>
        <button class="modal-btn primary" onclick="closeDeleteSuccessModal()" style="width: 100%;">Đóng</button>
    </div>
</div>

<script>
    function decreaseCartQty(key) {
        const input = document.getElementById('qty-' + key);
        if (input.value > 1) {
            input.value = parseInt(input.value) - 1;
            updateCartItem(key, parseInt(input.value));
        }
    }

    // Hàm: decreaseCartQty(key)
    // Mục đích: Giảm số lượng của một item trong giỏ (không giảm dưới 1) và gọi cập nhật lên server

    function increaseCartQty(key) {
        const input = document.getElementById('qty-' + key);
        const maxStock = parseInt(input.getAttribute('data-max') || input.max || '999');
        if (parseInt(input.value) < maxStock) {
            input.value = parseInt(input.value) + 1;
            updateCartItem(key, parseInt(input.value));
        }
    }

    // Hàm: increaseCartQty(key)
    // Mục đích: Tăng số lượng của item trong giỏ (giới hạn 10) và cập nhật server

    function updateCartItem(key, newQuantity) {
        const formData = new FormData();
        formData.append('action', 'update');
        formData.append('key', key);
        formData.append('quantity', newQuantity);

        fetch('update_cart.php', {
                method: 'POST',
                body: formData,
                credentials: 'include'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // If server adjusted quantity down to available, update the input and show message
                    if (typeof data.available !== 'undefined' && data.available !== null) {
                        const input = document.getElementById('qty-' + key);
                        if (input) {
                            input.max = data.available;
                            if (parseInt(input.value) > data.available) input.value = data.available;
                        }
                        alert(data.message || ('Số lượng vượt quá tồn kho. Đã điều chỉnh về số lượng tối đa: ' + data.available));
                    }

                    // Update subtotal (use returned item_price if present)
                    const price = (typeof data.item_price !== 'undefined') ? data.item_price : 0;
                    const curQtyEl = document.getElementById('qty-' + key);
                    const curQty = curQtyEl ? parseInt(curQtyEl.value) : newQuantity;
                    const subtotal = price * curQty;
                    const subEl = document.getElementById('subtotal-' + key);
                    if (subEl) subEl.textContent = '₫' + new Intl.NumberFormat('vi-VN').format(subtotal);

                    // Update total price
                    if (typeof data.total_price !== 'undefined') {
                        document.getElementById('totalPrice').textContent = '₫' + new Intl.NumberFormat('vi-VN').format(data.total_price);
                    }
                } else {
                    // Non-success responses: if server returned available info, adjust input and notify
                    if (typeof data.available !== 'undefined' && data.available !== null) {
                        const input = document.getElementById('qty-' + key);
                        if (input) {
                            input.max = data.available;
                            if (parseInt(input.value) > data.available) input.value = data.available;
                        }
                        alert(data.message || ('Số lượng vượt quá tồn kho. Đã điều chỉnh về số lượng tối đa: ' + data.available));
                        if (typeof data.total_price !== 'undefined') {
                            document.getElementById('totalPrice').textContent = '₫' + new Intl.NumberFormat('vi-VN').format(data.total_price);
                        }
                    } else {
                        alert('Lỗi: ' + data.message);
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Lỗi khi cập nhật giỏ hàng: ' + error.message);
            });
    }

    // Hàm: updateCartItem(key, newQuantity)
    // Mục đích: Gửi yêu cầu cập nhật số lượng mặt hàng trong giỏ tới `update_cart.php`
    // Tham số: key (chuỗi nhận diện item trong session), newQuantity (số nguyên)

    function deleteItemDirect(key) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('key', key);

        fetch('update_cart.php', {
                method: 'POST',
                body: formData,
                credentials: 'include'
            })
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(data => {
                console.log('Delete response:', data);
                if (data.success) {
                    const removedKey = (typeof data.removed_key !== 'undefined' && data.removed_key !== null) ? data.removed_key : key;
                    // try remove by id first
                    let row = document.getElementById('cart-item-' + removedKey);
                    if (row) {
                        row.remove();
                    } else {
                        // fallback by data attributes
                        const pid = removedKey && removedKey.toString().split('_')[0];
                        let fallback = document.querySelector('[data-key="' + removedKey + '"]');
                        if (!fallback && pid) fallback = document.querySelector('[data-product-id="' + pid + '"]');
                        if (fallback) fallback.remove();
                    }

                    if (typeof data.total_price !== 'undefined') {
                        document.getElementById('totalPrice').textContent = '₫' + new Intl.NumberFormat('vi-VN').format(data.total_price);
                    }

                    document.getElementById('deleteSuccessModal').style.display = 'block';

                    if (data.cart_empty) {
                        setTimeout(() => location.reload(), 1500);
                    }
                } else {
                    console.error('Delete failed:', data);
                    alert('Lỗi: ' + (data.message || 'Không thể xóa sản phẩm'));
                }
            })
            .catch(err => {
                console.error('Delete error', err);
                alert('Lỗi khi xóa sản phẩm: ' + err.message);
            });
    }

    // Hàm: deleteItemDirect(key)
    // Mục đích: Xóa trực tiếp một mục khỏi giỏ hàng bằng cách gọi `update_cart.php` action=delete

    function closeDeleteSuccessModal() {
        document.getElementById('deleteSuccessModal').style.display = 'none';
    }

    // Hàm: closeDeleteSuccessModal()
    // Mục đích: Đóng modal thông báo đã xóa sản phẩm khỏi giỏ hàng

    function checkout() {
        window.location.href = 'checkout.php';
    }

    // Hàm: checkout()
    // Mục đích: Chuyển người dùng tới trang thanh toán

    // Close modals when clicking outside
    window.onclick = function(event) {
        const deleteConfirmModal = document.getElementById('deleteConfirmModal');
        const deleteSuccessModal = document.getElementById('deleteSuccessModal');

        if (event.target === deleteConfirmModal) {
            closeDeleteModal();
        }
        if (event.target === deleteSuccessModal) {
            closeDeleteSuccessModal();
        }
    }
</script>

<?php include '../includes/footer.php'; ?>