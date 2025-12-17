<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>
<?php include '../config.php'; ?>

<?php
// Get product ID from URL GET or POST (from index form)
$product_id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['product_id']) ? intval($_POST['product_id']) : null);

if (!$product_id) {
    echo '<section class="intro-section"><div class="intro-container"><p style="text-align:center; padding:40px 0;">Sản phẩm không tồn tại.</p></div></section>';
    include '../includes/footer.php';
    exit;
}

// Load product from database
$product = null;
if (isset($conn) && $conn) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $product = $result->fetch_assoc();
        }
        $stmt->close();
    }
}

if (!$product) {
    echo '<section class="intro-section"><div class="intro-container"><p style="text-align:center; padding:40px 0;">Sản phẩm không tồn tại.</p></div></section>';
    include '../includes/footer.php';
    exit;
}

// Calculate total stock early
$totalStock = 0;
$sizes = [];
if (!empty($product['sizes'])) {
    $tmp = json_decode($product['sizes'], true);
    if (is_array($tmp)) {
        $sizes = $tmp;
        foreach ($sizes as $qty) {
            $totalStock += intval($qty);
        }
    }
}
$isOutOfStock = $totalStock === 0;

// Get promotion discount
$promo = getProductPromotion($product['id'], $product['price'], $conn);
$discount_percent = $promo['discount_percent'];
$discounted_price = $promo['new_price'];

// If there's a promotion, update the display price and show original as strikethrough
$display_price = $discounted_price;
$original_display_price = ($discount_percent > 0) ? $product['price'] : null;
?>

<section class="product-detail-section">
    <div class="product-detail-container">
        <div class="product-detail-left">
            <img src="../assets/img/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-detail-img">
        </div>

        <div class="product-detail-right">
            <h1 class="product-detail-name"><?php echo htmlspecialchars($product['name']); ?></h1>
            <p class="product-detail-brand">Thương hiệu: <strong><?php echo htmlspecialchars($product['brand'] ?? 'Khác'); ?></strong></p>
            <p class="product-detail-category">Danh mục: <strong><?php echo htmlspecialchars($product['category'] ?? 'Chung'); ?></strong></p>
            <p class="product-detail-desc"><?php echo htmlspecialchars($product['description']); ?></p>

            <div class="product-detail-prices">
                <?php if ($discount_percent > 0): ?>
                    <span class="discount-badge">Giảm <?php echo $discount_percent; ?>%</span>
                <?php endif; ?>
                <?php if ($isOutOfStock): ?>
                    <span class="discount-badge" style="background-color: #999;">Hết Hàng</span>
                <?php endif; ?>
                <div class="prices">
                    <span class="sale-price">₫<?php echo number_format($display_price, 0, ',', '.'); ?></span>
                    <?php if (!empty($original_display_price) && $original_display_price > $display_price): ?>
                        <span class="original-price" style="text-decoration: line-through; color: #999; margin-left: 8px;">₫<?php echo number_format($original_display_price, 0, ',', '.'); ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Display error or success message if present -->
            <?php if (isset($_SESSION['error_msg'])): ?>
                <div style="background-color: #fee; color: #c33; padding: 12px; border-radius: 6px; margin-bottom: 16px;">
                    <?php echo htmlspecialchars($_SESSION['error_msg']); ?>
                </div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>

            <form method="POST" action="add_to_cart.php" style="display: flex; flex-direction: column; gap: 16px;">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['name']); ?>">
                <input type="hidden" name="product_price" value="<?php echo intval($display_price); ?>">
                <input type="hidden" name="product_img" value="<?php echo htmlspecialchars($product['image']); ?>">

                <div class="product-options">
                    <div class="size-section">
                        <label for="sizeSelect">Chọn Size:</label>
                        <select id="sizeSelect" name="size" class="size-select" required <?php echo $isOutOfStock ? 'disabled' : ''; ?>>
                            <option value="">-- Chọn size --</option>
                            <?php
                            // Build size options from product.sizes JSON and only include sizes with qty > 0
                            for ($s = 35; $s <= 43; $s++) {
                                $qty = isset($sizes[(string)$s]) ? intval($sizes[(string)$s]) : 0;
                                if ($qty > 0) {
                                    echo '<option value="' . $s . '" data-qty="' . $qty . '">Size ' . $s . ' (' . $qty . ')</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>

                    <div class="quantity-section">
                        <label for="quantityInput">Số lượng:</label>
                        <div class="quantity-control">
                            <button type="button" class="qty-btn qty-minus" onclick="decreaseQty()">-</button>
                            <input type="number" id="quantityInput" name="quantity" class="qty-input" value="1" min="1" max="1" disabled>
                            <button type="button" class="qty-btn qty-plus" onclick="increaseQty()">+</button>
                        </div>
                    </div>
                </div>

                <?php if ($isOutOfStock): ?>
                    <button class="add-to-cart-btn" type="button" disabled style="background-color: #999; cursor: not-allowed;">Hết Hàng</button>
                <?php else: ?>
                    <button class="add-to-cart-btn" type="submit">Thêm Vào Giỏ Hàng</button>
                <?php endif; ?>
            </form>
        </div>
    </div>
</section>

<script>
    // Update quantity max when size is selected
    document.addEventListener('DOMContentLoaded', function() {
        const sizeSelect = document.getElementById('sizeSelect');
        const quantityInput = document.getElementById('quantityInput');

        sizeSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const availableQty = parseInt(selectedOption.getAttribute('data-qty')) || 1;
                quantityInput.max = availableQty;
                quantityInput.disabled = false;
                // Reset quantity to 1 if current value exceeds new max
                if (parseInt(quantityInput.value) > availableQty) {
                    quantityInput.value = Math.min(1, availableQty);
                }
            } else {
                quantityInput.max = 1;
                quantityInput.value = 1;
                quantityInput.disabled = true;
            }
        });
    });

    function decreaseQty() {
        const input = document.getElementById('quantityInput');
        if (input.value > 1) {
            input.value = parseInt(input.value) - 1;
        }
    }

    function increaseQty() {
        const input = document.getElementById('quantityInput');
        const max = parseInt(input.max || '1');
        if (parseInt(input.value) < max) {
            input.value = parseInt(input.value) + 1;
        }
    }
</script>

<?php include '../includes/footer.php'; ?>