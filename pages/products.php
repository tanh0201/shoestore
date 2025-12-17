<?php
include '../config.php';
include '../includes/header.php';
include '../includes/navbar.php';

// Accept optional brand and category filter
$brandFilter = isset($_GET['brand']) ? trim($_GET['brand']) : '';
$categoryFilter = isset($_GET['category']) ? trim($_GET['category']) : '';
// Sale filter (products with original price > price)
$saleFilter = isset($_GET['sale']) && ($_GET['sale'] === '1' || $_GET['sale'] === 'true');
// Search term
$searchFilter = isset($_GET['search']) ? trim($_GET['search']) : '';

$items = [];

// Try to load from database if available
if (isset($conn) && $conn) {
    // Check if brand column exists first
    $checkBrand = @mysqli_query($conn, "SELECT 1 FROM products LIMIT 1");
    $hasBrandColumn = false;

    if ($checkBrand) {
        $fieldInfo = @mysqli_fetch_fields($checkBrand);
        foreach ($fieldInfo as $field) {
            if ($field->name === 'brand') {
                $hasBrandColumn = true;
                break;
            }
        }
    }

    $sql = "SELECT * FROM products ORDER BY id DESC";

    $result = @mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            // Check if product is out of stock
            $totalStock = 0;
            if (!empty($row['sizes'])) {
                $sz = json_decode($row['sizes'], true);
                if (is_array($sz)) {
                    foreach ($sz as $qty) {
                        $totalStock += intval($qty);
                    }
                }
            }

            // Get promotion discount for this product
            $promo = getProductPromotion($row['id'], $row['price'], $conn);

            $items[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'price' => $promo['new_price'],
                'original_price' => $row['price'],
                // provide both keys to keep consistent naming across the app
                'original' => $row['price'],
                'image' => (isset($row['image']) ? $row['image'] : ''),
                'brand' => (isset($row['brand']) ? $row['brand'] : ''),
                'category' => (isset($row['category']) ? $row['category'] : ''),
                'promo_discount' => $promo['discount_percent'],
                'is_out_of_stock' => ($totalStock === 0),
            ];
        }
    }
}

// Apply filters to items from database only
if ($brandFilter !== '') {
    $items = array_values(array_filter($items, function ($p) use ($brandFilter) {
        return (isset($p['brand']) && stripos($p['brand'], $brandFilter) !== false);
    }));
}

// Apply category filter to items
if ($categoryFilter !== '') {
    $items = array_values(array_filter($items, function ($p) use ($categoryFilter) {
        $isUniversal = (isset($p['category']) && $p['category'] === '');

        if ($categoryFilter === 'Nam') {
            return (isset($p['category']) && $p['category'] === 'Nam') || $isUniversal;
        } elseif ($categoryFilter === 'Nữ') {
            return (isset($p['category']) && $p['category'] === 'Nữ') || $isUniversal;
        }
        return true;
    }));
}
if ($searchFilter !== '') {
    $sf = $searchFilter;
    $items = array_values(array_filter($items, function ($p) use ($sf) {
        return (isset($p['name']) && stripos($p['name'], $sf) !== false);
    }));
}

// Apply sale filter if requested: only keep items where 'original' > 'price'
if ($saleFilter) {
    $items = array_values(array_filter($items, function ($p) {
        $orig = null;
        if (isset($p['original']) && $p['original'] !== null) $orig = $p['original'];
        elseif (isset($p['original_price']) && $p['original_price'] !== null) $orig = $p['original_price'];
        elseif (isset($p['old_price']) && $p['old_price'] !== null) $orig = $p['old_price'];
        if ($orig === null) return false;
        return floatval($orig) > floatval($p['price']);
    }));
}

// Pagination settings
$itemsPerPage = 12;
$currentPage = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$totalItems = count($items);
$totalPages = ceil($totalItems / $itemsPerPage);
$offset = ($currentPage - 1) * $itemsPerPage;

// Slice items for current page
$paginatedItems = array_slice($items, $offset, $itemsPerPage);


// Collect ALL unique brands from database (NOT from filtered items)
$brands = [];
if (isset($conn) && $conn) {
    $brandQuery = "SELECT DISTINCT brand FROM products WHERE brand != '' AND brand IS NOT NULL ORDER BY brand";
    $brandResult = @mysqli_query($conn, $brandQuery);
    if ($brandResult && mysqli_num_rows($brandResult) > 0) {
        while ($row = mysqli_fetch_assoc($brandResult)) {
            if (!empty($row['brand'])) {
                $brands[] = $row['brand'];
            }
        }
    }
}
// Fallback if database query fails - collect from filtered items
if (empty($brands)) {
    foreach ($items as $it) {
        if (isset($it['brand']) && !in_array($it['brand'], $brands)) {
            $brands[] = $it['brand'];
        }
    }
    sort($brands);
}
?>

<div class="products-container">
    <!-- Brand Filter Sidebar -->
    <div class="filter-sidebar">
        <h3>Lọc theo hãng</h3>
        <ul class="brand-list">
            <li><a href="products.php" class="<?php echo ($brandFilter === '') ? 'active' : ''; ?>">Tất cả</a></li>
            <?php foreach ($brands as $brand): ?>
                <li>
                    <a href="products.php?brand=<?php echo urlencode($brand); ?>"
                        class="<?php echo ($brandFilter === $brand) ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($brand); ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- Products Grid -->
    <div class="products-content">

        <!-- Category Filter Buttons -->
        <div class="category-filter">
            <a href="<?php echo ($brandFilter !== '') ? 'products.php?brand=' . urlencode($brandFilter) : 'products.php'; ?>"
                class="cat-btn <?php echo ($categoryFilter === '') ? 'active' : ''; ?>">
                Tất cả
            </a>
            <a href="products.php?category=Nam<?php echo ($brandFilter !== '') ? '&brand=' . urlencode($brandFilter) : ''; ?>"
                class="cat-btn <?php echo ($categoryFilter === 'Nam') ? 'active' : ''; ?>">
                Nam
            </a>
            <a href="products.php?category=Nữ<?php echo ($brandFilter !== '') ? '&brand=' . urlencode($brandFilter) : ''; ?>"
                class="cat-btn <?php echo ($categoryFilter === 'Nữ') ? 'active' : ''; ?>">
                Nữ
            </a>
        </div>

        <?php if ($brandFilter !== '' || $categoryFilter !== ''): ?>
            <p class="filter-info">
                Lọc: <?php if ($brandFilter !== '') echo '<strong>' . htmlspecialchars($brandFilter) . '</strong>'; ?>
                <?php if ($brandFilter !== '' && $categoryFilter !== '') echo ' - '; ?>
                <?php if ($categoryFilter !== '') echo '<strong>' . htmlspecialchars($categoryFilter) . '</strong>'; ?>
                <a href="products.php" class="clear-filter">Xóa bộ lọc</a>
            </p>
        <?php endif; ?>

        <?php if (empty($paginatedItems)): ?>
            <p style="text-align:center; padding:40px 0;">Không có sản phẩm nào.</p>
        <?php else: ?>
            <div class="best-grid" style="margin-top:18px;">
                <?php foreach ($paginatedItems as $it): ?>
                    <?php $img = '../assets/img/' . (isset($it['image']) ? $it['image'] : 'banner.jpg'); ?>
                    <?php
                    // Use is_out_of_stock flag from items array
                    $isOutOfStock = isset($it['is_out_of_stock']) ? $it['is_out_of_stock'] : false;
                    // Priority 1: Use promotion discount if available
                    $discount_percent = $it['promo_discount'] ?? 0;
                    // Priority 2: Fall back to original_price discount if no promotion
                    if ($discount_percent === 0 && !empty($it['original_price']) && $it['original_price'] > $it['price']) {
                        $discount_percent = round((($it['original_price'] - $it['price']) / $it['original_price']) * 100);
                    }
                    ?>
                    <div class="best-item">
                        <div class="bs-image">
                            <a class="product-link" href="product_detail.php?id=<?php echo urlencode($it['id']); ?>">
                                <img src="<?php echo $img; ?>" alt="<?php echo htmlspecialchars($it['name']); ?>">
                            </a>
                            <?php if ($isOutOfStock): ?>
                                <span class="bs-discount-badge" style="background-color: #999; opacity: 0.9;">Hết Hàng</span>
                            <?php elseif ($discount_percent > 0): ?>
                                <span class="bs-discount-badge">-<?php echo $discount_percent; ?>%</span>
                            <?php endif; ?>
                        </div>
                        <div class="bs-info">
                            <h4><a class="product-link" href="product_detail.php?id=<?php echo urlencode($it['id']); ?>"><?php echo htmlspecialchars($it['name']); ?></a></h4>
                            <p style="font-size: 12px; color: #666; margin: 4px 0;">Thương hiệu: <?php echo htmlspecialchars($it['brand'] ?? 'Khác'); ?></p>
                            <p style="font-size: 12px; color: #666; margin: 4px 0;">Danh mục: <?php echo htmlspecialchars($it['category'] ?? 'Chung'); ?></p>
                            <p style="font-size: 12px; color: #666; margin: 4px 0; line-height: 1.4; max-height: 40px; overflow: hidden;"><?php echo htmlspecialchars(substr($it['description'] ?? '', 0, 80)); ?><?php echo (strlen($it['description'] ?? '') > 80) ? '...' : ''; ?></p>
                            <div class="bs-price">
                                <span class="sale-price">₫<?php echo number_format($it['price'], 0, ',', '.'); ?></span>
                                <?php if (!empty($it['original_price']) && $it['original_price'] > $it['price']): ?>
                                    <span class="original-price" style="text-decoration: line-through; color: #999; margin-left: 8px;">₫<?php echo number_format($it['original_price'], 0, ',', '.'); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php
                    // Build query string for pagination links
                    $queryParams = [];
                    if ($brandFilter !== '') $queryParams[] = 'brand=' . urlencode($brandFilter);
                    if ($categoryFilter !== '') $queryParams[] = 'category=' . urlencode($categoryFilter);
                    if ($saleFilter) $queryParams[] = 'sale=1';
                    if ($searchFilter !== '') $queryParams[] = 'search=' . urlencode($searchFilter);
                    $queryString = !empty($queryParams) ? '&' . implode('&', $queryParams) : '';
                    ?>

                    <?php if ($currentPage > 1): ?>
                        <a href="?page=<?php echo ($currentPage - 1) . $queryString; ?>" class="page-link prev-link">
                            ← Trước
                        </a>
                    <?php endif; ?>

                    <?php
                    // Show page numbers with ellipsis for large page counts
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($totalPages, $currentPage + 2);

                    if ($startPage > 1): ?>
                        <a href="?page=1<?php echo $queryString; ?>" class="page-link">1</a>
                        <?php if ($startPage > 2): ?>
                            <span class="page-ellipsis">...</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <a href="?page=<?php echo $i . $queryString; ?>"
                            class="page-link <?php echo ($i === $currentPage) ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($endPage < $totalPages): ?>
                        <?php if ($endPage < $totalPages - 1): ?>
                            <span class="page-ellipsis">...</span>
                        <?php endif; ?>
                        <a href="?page=<?php echo $totalPages . $queryString; ?>" class="page-link"><?php echo $totalPages; ?></a>
                    <?php endif; ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <a href="?page=<?php echo ($currentPage + 1) . $queryString; ?>" class="page-link next-link">
                            Tiếp →
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Product Selection Modal -->
<div id="productModal" class="modal">
    <div class="modal-content product-modal-content">
        <span class="close" onclick="closeProductModal()">&times;</span>
        <div class="product-modal-body">
            <div class="product-modal-left">
                <div class="modal-product-img-wrapper">
                    <img id="modalProductImg" src="" alt="" class="modal-product-img">
                    <span id="modalDiscountBadge" class="bs-discount-badge"></span>
                </div>
            </div>
            <div class="product-modal-right">
                <h3 id="modalProductName"></h3>
                <div class="modal-price-info">
                    <span id="modalSalePrice" class="sale-price"></span>
                </div>

                <div class="product-options">
                    <div class="size-section">
                        <label>Size:</label>
                        <select id="sizeSelect" required>
                            <option value="">Chọn size</option>
                            <option value="35">35</option>
                            <option value="36">36</option>
                            <option value="37">37</option>
                            <option value="38">38</option>
                            <option value="39">39</option>
                            <option value="40">40</option>
                            <option value="41">41</option>
                            <option value="42">42</option>
                            <option value="43">43</option>
                        </select>
                    </div>

                    <div class="quantity-section">
                        <label>Số lượng:</label>
                        <div class="quantity-control">
                            <button type="button" class="qty-btn" onclick="decreaseQty()">-</button>
                            <input type="number" id="quantityInput" value="1" min="1" max="10" readonly>
                            <button type="button" class="qty-btn" onclick="increaseQty()">+</button>
                        </div>
                    </div>
                </div>

                <button id="addToCartBtn" class="add-to-cart-btn" type="button" onclick="addToCart(); return false;">THÊM VÀO GIỎ HÀNG</button>
            </div>
        </div>
    </div>
</div>

<!-- Success Modal -->
<div id="successModal" class="modal">
    <div class="modal-content modal-success">
        <span class="close" onclick="closeSuccessModal()">&times;</span>
        <h2>✓ Thành công!</h2>
        <p id="successMessage">Sản phẩm đã được thêm vào giỏ hàng</p>
        <div class="modal-buttons">
            <button onclick="viewCart()" class="modal-btn primary">Xem Giỏ Hàng</button>
            <button onclick="closeSuccessModal()" class="modal-btn secondary">Tiếp Tục Mua Hàng</button>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
    let currentProduct = null;

    // Hàm: openProductModal(prodId, prodJson, discount)
    // Mục đích: Mở modal hiển thị thông tin sản phẩm để người dùng chọn size và số lượng
    // Tham số:
    //  - prodId: id sản phẩm
    //  - prodJson: chuỗi JSON chứa thông tin sản phẩm
    //  - discount: phần trăm giảm giá (số) để hiển thị badge
    function openProductModal(prodId, prodJson, discount) {
        try {
            currentProduct = JSON.parse(prodJson);
            currentProduct.id = prodId;
            currentProduct.discount = discount;

            document.getElementById('modalProductName').textContent = currentProduct.name;
            // support multiple image property names
            var imgName = currentProduct.img || currentProduct.image || currentProduct.product_img || currentProduct.imgName || '';
            if (imgName) {
                document.getElementById('modalProductImg').src = '../assets/img/' + imgName;
            } else {
                document.getElementById('modalProductImg').src = '/assets/img/banner.jpg';
            }
            document.getElementById('modalSalePrice').textContent = '₫' + new Intl.NumberFormat('vi-VN').format(currentProduct.price);
            document.getElementById('modalDiscountBadge').textContent = '-' + discount + '%';

            document.getElementById('sizeSelect').value = '';
            document.getElementById('quantityInput').value = 1;
            document.getElementById('productModal').style.display = 'block';
        } catch (e) {
            console.error('Error opening product modal:', e);
        }
    }

    // Hàm: closeProductModal()
    // Mục đích: Đóng modal chọn sản phẩm
    function closeProductModal() {
        document.getElementById('productModal').style.display = 'none';
    }

    // Hàm: decreaseQty()
    // Mục đích: Giảm số lượng trong input (không giảm dưới 1)
    function decreaseQty() {
        const input = document.getElementById('quantityInput');
        if (input.value > 1) {
            input.value = parseInt(input.value) - 1;
        }
    }

    // Hàm: increaseQty()
    // Mục đích: Tăng số lượng trong input (giới hạn tối đa 10)
    function increaseQty() {
        const input = document.getElementById('quantityInput');
        if (input.value < 10) {
            input.value = parseInt(input.value) + 1;
        }
    }

    // Hàm: addToCart()
    // Mục đích: Kiểm tra lựa chọn size và số lượng, sau đó gọi addProductToCart để thêm vào giỏ
    function addToCart() {
        const size = document.getElementById('sizeSelect').value;
        const quantity = parseInt(document.getElementById('quantityInput').value);

        if (!size) {
            alert('Vui lòng chọn size!');
            return;
        }

        // Add to cart (no login check - guest can add to cart)
        addProductToCart(size, quantity);
    }

    // Hàm: addProductToCart(size, quantity)
    // Mục đích: Gửi yêu cầu POST tới server để thêm sản phẩm vào giỏ hàng
    // Tham số:
    //  - size: size được chọn
    //  - quantity: số lượng thêm
    function addProductToCart(size, quantity) {
        const formData = new FormData();
        formData.append('product_id', currentProduct.id);
        formData.append('product_name', currentProduct.name);
        var priceVal = (typeof currentProduct.price !== 'undefined') ? currentProduct.price : ((typeof currentProduct.product_price !== 'undefined') ? currentProduct.product_price : 0);
        formData.append('product_price', priceVal);
        var imgToSend = currentProduct.img || currentProduct.image || currentProduct.product_img || currentProduct.imgName || '';
        formData.append('product_img', imgToSend);
        formData.append('size', size);
        formData.append('quantity', quantity);

        fetch('../pages/add_to_cart.php', {
                method: 'POST',
                body: formData,
                credentials: 'include'
            })
            .then(response => {
                console.log('Response status:', response.status);
                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }
                return response.text();
            })
            .then(text => {
                console.log('Response text:', text);
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        closeProductModal();
                        showSuccessModal('Sản phẩm đã được thêm vào giỏ hàng thành công!');
                    } else {
                        if (typeof data.available !== 'undefined' && data.available !== null) {
                            const qInput = document.getElementById('quantityInput');
                            if (qInput) {
                                qInput.max = data.available;
                                if (parseInt(qInput.value) > data.available) qInput.value = data.available;
                            }
                            alert(data.message || ('Số lượng vượt quá tồn kho. Đã điều chỉnh về: ' + data.available));
                        } else {
                            alert('Lỗi: ' + (data.message || 'Không thể thêm sản phẩm'));
                        }
                    }
                } catch (parseError) {
                    console.error('Failed to parse JSON:', parseError, 'Response:', text);
                    alert('Lỗi: Server trả về dữ liệu không hợp lệ');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Lỗi: ' + error.message);
            });
    }

    // Hàm: showSuccessModal(message)
    // Mục đích: Hiển thị modal thông báo thành công khi thêm sản phẩm vào giỏ
    function showSuccessModal(message) {
        document.getElementById('successMessage').textContent = message;
        document.getElementById('successModal').style.display = 'block';
    }

    // Hàm: closeSuccessModal()
    // Mục đích: Đóng modal thông báo thành công
    function closeSuccessModal() {
        document.getElementById('successModal').style.display = 'none';
    }

    // Hàm: viewCart()
    // Mục đích: Chuyển tới trang giỏ hàng
    function viewCart() {
        window.location.href = '../pages/cart.php';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const productModal = document.getElementById('productModal');
        const successModal = document.getElementById('successModal');
        if (event.target === productModal) {
            productModal.style.display = 'none';
        }
        if (event.target === successModal) {
            successModal.style.display = 'none';
        }
    }
</script>