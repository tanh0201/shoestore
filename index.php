<?php
session_start();
include 'config.php';

// Build banners array
$bannerBases = ['banner', 'banner1', 'banner2'];
$supportedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
$banners = [];

foreach ($bannerBases as $base) {
    $found = false;
    foreach ($supportedExt as $ext) {
        $path = __DIR__ . '/assets/img/' . $base . '.' . $ext;
        if (file_exists($path)) {
            $banners[] = '/assets/img/' . $base . '.' . $ext;
            $found = true;
            break;
        }
    }
    if (!$found) {
        $banners[] = '/assets/img/' . $base . '.jpg';
    }
}

$_SESSION['banners'] = $banners;
$_SESSION['current_slide'] = $_SESSION['current_slide'] ?? 0;

// No POST handler here - handle via AJAX instead

$current_banner = $banners[$_SESSION['current_slide']] ?? $banners[0];

// Determine tallest banner by aspect ratio (width/height)
$ratios = [];
foreach ($banners as $relPath) {
    $absPath = __DIR__ . $relPath;
    if (file_exists($absPath)) {
        $info = @getimagesize($absPath);
        if ($info && $info[0] > 0 && $info[1] > 0) {
            $ratios[] = $info[0] / $info[1];
        }
    }
}
// Choose the smallest ratio to maximize height at a given width
$sliderAspectRatio = !empty($ratios) ? min($ratios) : (1920 / 800);

// BẮT ĐẦU HTML SAU KHI XỬ LÝ POST
include 'includes/header.php';
include 'includes/navbar.php';
?>
<style>
    .slider {
        position: relative;
        overflow: hidden;
        /* Fix height based on tallest banner's aspect ratio */
        aspect-ratio: <?php echo $sliderAspectRatio; ?>;
        width: 100%;
        max-width: 100%;
    }

    /* Show full image without cropping */
    .slider-img {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: contain;
        transition: opacity 0.4s ease;
        background: #f0f0f0;
        /* neutral background for letterboxing */
    }

    /* Adjusted height to auto */
    .slider-arrow {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(0, 0, 0, 0.4);
        color: #fff;
        border: none;
        padding: 12px 16px;
        cursor: pointer;
        font-size: 18px;
        border-radius: 4px;
        transition: background 0.2s;
    }

    .slider-arrow:hover {
        background: rgba(0, 0, 0, 0.6);
    }

    .slider-prev {
        left: 16px;
    }

    .slider-next {
        right: 16px;
    }
</style>

<!-- Slider -->
<div class="slider" onmouseenter="pauseAuto()" onmouseleave="startAuto()">
    <button type="button" class="slider-arrow slider-prev" onclick="changeBanner('prev')">&#10094;</button>
    <img class="slider-img" id="sliderImg" src="<?php echo htmlspecialchars($current_banner); ?>" alt="Banner">
    <button type="button" class="slider-arrow slider-next" onclick="changeBanner('next')">&#10095;</button>
</div>

<script>
    const SLIDER_INTERVAL = 4000;
    let autoTimer;

    function startAuto() {
        clearInterval(autoTimer);
        autoTimer = setInterval(() => changeBanner('next', true), SLIDER_INTERVAL);
    }

    function pauseAuto() {
        clearInterval(autoTimer);
    }

    async function changeBanner(direction, isAuto = false) {
        try {
            const response = await fetch('api/change_banner.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'direction=' + direction,
                credentials: 'include'
            });
            if (!response.ok) throw new Error('Network error');
            const data = await response.json();
            if (data.success) {
                const img = document.getElementById('sliderImg');
                img.style.opacity = '0';
                setTimeout(() => {
                    img.src = data.banner_url;
                    img.style.opacity = '1';
                }, 150);
                if (!isAuto) startAuto();
            }
        } catch (error) {
            console.error('Error changing banner:', error);
        }
    }

    document.addEventListener('DOMContentLoaded', startAuto);
</script>

<!-- BEST SELLERS -->
<section class="best-sellers">
    <div class="bs-wrapper">
        <h2 class="bs-title">SẢN PHẨM <span class="bs-red">BÁN CHẠY</span></h2>
        <div class="best-grid">
            <?php
            $best_products = [];
            if (isset($conn) && $conn) {

                $sql = "SELECT p.*, 
                        COALESCE(oi.sold_open,0) + COALESCE(oh.sold_history,0) AS sold
                        FROM products p
                        LEFT JOIN (SELECT product_id, SUM(quantity) AS sold_open 
                                   FROM order_items GROUP BY product_id) oi 
                                   ON oi.product_id = p.id
                        LEFT JOIN (SELECT product_id, SUM(quantity) AS sold_history 
                                   FROM order_history_items GROUP BY product_id) oh 
                                   ON oh.product_id = p.id
                        ORDER BY sold DESC, p.id DESC 
                        LIMIT 12";

                $result = mysqli_query($conn, $sql);

                if ($result && mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {

                        $totalStock = 0;
                        if (!empty($row['sizes'])) {
                            $sz = json_decode($row['sizes'], true);
                            if (is_array($sz)) {
                                foreach ($sz as $qty) $totalStock += intval($qty);
                            }
                        }

                        $promo = getProductPromotion($row['id'], $row['price'], $conn);

                        $best_products[] = [
                            'id' => $row['id'],
                            'name' => $row['name'],
                            'price' => $promo['new_price'],
                            'original_price' => $row['price'],
                            'image' => $row['image'],
                            'brand' => $row['brand'] ?? 'Khác',
                            'category' => $row['category'] ?? 'Chung',
                            'description' => $row['description'] ?? '',
                            'promo_discount' => $promo['discount_percent'],
                            'is_out_of_stock' => ($totalStock === 0)
                        ];
                    }
                }
            }

            if (empty($best_products)): ?>
                <p style="text-align:center; padding:40px 0; grid-column: 1/-1;">Chưa có sản phẩm nào.</p>
            <?php else: ?>
                <?php foreach ($best_products as $prod): ?>
                    <?php
                    $img = 'assets/img/' . ($prod['image'] ?: 'banner.jpg');
                    $isOutOfStock = $prod['is_out_of_stock'] ?? false;
                    $discount_percent = $prod['promo_discount'] ?? 0;

                    if (
                        $discount_percent === 0 &&
                        !empty($prod['original_price']) &&
                        $prod['original_price'] > $prod['price']
                    ) {
                        $discount_percent = round(
                            (($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100
                        );
                    }
                    ?>
                    <form method="POST" action="pages/product_detail.php" style="display: contents;">
                        <input type="hidden" name="product_id" value="<?php echo $prod['id']; ?>">
                        <button type="submit" class="best-item"
                            style="cursor:<?php echo $isOutOfStock ? 'not-allowed' : 'pointer'; ?>;
                                   border: none; background: none; padding: 0; text-align: left;">

                            <div class="bs-image">
                                <img src="<?php echo $img; ?>"
                                    alt="<?php echo htmlspecialchars($prod['name']); ?>"
                                    style="opacity: <?php echo $isOutOfStock ? '0.6' : '1'; ?>;">

                                <?php if ($isOutOfStock): ?>
                                    <span class="bs-discount-badge" style="background:#999;">Hết Hàng</span>

                                <?php elseif ($discount_percent > 0): ?>
                                    <span class="bs-discount-badge">-<?php echo $discount_percent; ?>%</span>

                                <?php endif; ?>
                            </div>

                            <div class="bs-info">
                                <h4><?php echo htmlspecialchars($prod['name']); ?></h4>
                                <p style="font-size: 12px; color: #666;">Thương hiệu: <?php echo htmlspecialchars($prod['brand']); ?></p>
                                <p style="font-size: 12px; color: #666;">Danh mục: <?php echo htmlspecialchars($prod['category']); ?></p>
                                <p style="font-size: 12px; color: #666; max-height:40px; overflow:hidden;">
                                    <?php echo htmlspecialchars(substr($prod['description'], 0, 80)); ?>
                                    <?php echo (strlen($prod['description']) > 80) ? '...' : ''; ?>
                                </p>

                                <div class="bs-price">
                                    <span class="sale-price">₫<?php echo number_format($prod['price'], 0, ',', '.'); ?></span>

                                    <?php if ($prod['original_price'] > $prod['price']): ?>
                                        <span class="original-price" style="text-decoration: line-through; color: #999; margin-left: 8px;">
                                            ₫<?php echo number_format($prod['original_price'], 0, ',', '.'); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </button>
                    </form>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- WHY CHOOSE US -->
<section class="why-choose-us" style="background: #f8f9fa; padding: 60px 20px;">
    <div class="bs-wrapper">
        <h2 class="bs-title">TẠI SAO CHỌN <span class="bs-red">CHÚNG TÔI?</span></h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px; margin-top: 40px;">
            <div style="text-align: center; padding: 30px; background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div style="font-size: 48px; color: #e74c3c; margin-bottom: 15px;">🚚</div>
                <h3 style="margin-bottom: 10px; font-size: 18px;">Giao Hàng Nhanh</h3>
                <p style="color: #666; font-size: 14px;">Giao hàng toàn quốc, nhận hàng trong 2-3 ngày</p>
            </div>
            <div style="text-align: center; padding: 30px; background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div style="font-size: 48px; color: #e74c3c; margin-bottom: 15px;">✓</div>
                <h3 style="margin-bottom: 10px; font-size: 18px;">Chính Hãng 100%</h3>
                <p style="color: #666; font-size: 14px;">Cam kết sản phẩm chính hãng, hoàn tiền nếu phát hiện hàng giả</p>
            </div>
            <div style="text-align: center; padding: 30px; background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div style="font-size: 48px; color: #e74c3c; margin-bottom: 15px;">↻</div>
                <h3 style="margin-bottom: 10px; font-size: 18px;">Đổi Trả 30 Ngày</h3>
                <p style="color: #666; font-size: 14px;">Đổi trả miễn phí trong vòng 30 ngày nếu có lỗi</p>
            </div>
            <div style="text-align: center; padding: 30px; background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div style="font-size: 48px; color: #e74c3c; margin-bottom: 15px;">💬</div>
                <h3 style="margin-bottom: 10px; font-size: 18px;">Hỗ Trợ 24/7</h3>
                <p style="color: #666; font-size: 14px;">Đội ngũ chăm sóc khách hàng sẵn sàng hỗ trợ mọi lúc</p>
            </div>
        </div>
    </div>
</section>

<!-- BRANDS SECTION -->
<section class="brands-section" style="padding: 60px 20px;">
    <div class="bs-wrapper">
        <h2 class="bs-title">THƯƠNG HIỆU <span class="bs-red">NỔI BẬT</span></h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 20px; margin-top: 40px;">
            <?php
            $brands = ['Adidas', 'Asics', 'Converse', 'MLB', 'New Balance', 'Nike'];
            foreach ($brands as $brand):
            ?>
                <a href="/pages/products.php?brand=<?php echo urlencode($brand); ?>" style="text-decoration: none;">
                    <div style="background: white; border: 2px solid #e0e0e0; border-radius: 8px; padding: 30px; text-align: center; transition: all 0.3s; cursor: pointer;" onmouseover="this.style.borderColor='#e74c3c'; this.style.transform='translateY(-5px)'" onmouseout="this.style.borderColor='#e0e0e0'; this.style.transform='translateY(0)'">
                        <h3 style="font-size: 18px; font-weight: bold; color: #333;"><?php echo htmlspecialchars($brand); ?></h3>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- COLLABORATORS / CỘNG TÁC VIÊN -->
<section class="collaborators" style="padding: 60px 20px; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">
    <div class="bs-wrapper">
        <h2 class="bs-title">CỘNG TÁC <span class="bs-red">VIÊN</span></h2>
        <p style="text-align: center; font-size: 16px; color: #666; margin-bottom: 40px;">Cảm ơn những người đã tin tưởng và ủng hộ chúng tôi</p>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 25px;">
            <div style="background: white; padding: 25px; border-radius: 8px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: transform 0.3s;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; margin: 0 auto 15px; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 32px;">👟</div>
                <h3 style="font-size: 15px; font-weight: bold; margin-bottom: 8px; color: #333;">Sneaker Lover Club</h3>
                <p style="font-size: 13px; color: #999;">Community hơn 50k thành viên</p>
            </div>
            <div style="background: white; padding: 25px; border-radius: 8px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: transform 0.3s;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); border-radius: 50%; margin: 0 auto 15px; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 32px;">⭐</div>
                <h3 style="font-size: 15px; font-weight: bold; margin-bottom: 8px; color: #333;">Fashion Influencer</h3>
                <p style="font-size: 13px; color: #999;">Những content creator nổi tiếng</p>
            </div>
            <div style="background: white; padding: 25px; border-radius: 8px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: transform 0.3s;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); border-radius: 50%; margin: 0 auto 15px; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 32px;">🏪</div>
                <h3 style="font-size: 15px; font-weight: bold; margin-bottom: 8px; color: #333;">Cửa Hàng Bán Lẻ</h3>
                <p style="font-size: 13px; color: #999;">Hệ thống 30+ cửa hàng tại TP</p>
            </div>
            <div style="background: white; padding: 25px; border-radius: 8px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: transform 0.3s;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); border-radius: 50%; margin: 0 auto 15px; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 32px;">🎯</div>
                <h3 style="font-size: 15px; font-weight: bold; margin-bottom: 8px; color: #333;">Brand Ambassador</h3>
                <p style="font-size: 13px; color: #999;">Các đại sứ thương hiệu</p>
            </div>
        </div>
        <div style="text-align: center; margin-top: 40px;">
            <p style="font-size: 15px; color: #666; margin-bottom: 15px;">Bạn muốn trở thành cộng tác viên của chúng tôi?</p>
            <a href="/pages/contact.php" style="display: inline-block; padding: 12px 40px; background: #e74c3c; color: white; border-radius: 50px; text-decoration: none; font-weight: bold; transition: background 0.3s;" onmouseover="this.style.background='#c0392b'" onmouseout="this.style.background='#e74c3c'">Liên Hệ Ngay</a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>