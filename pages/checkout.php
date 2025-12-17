<?php
ob_start();
session_start();
ob_clean();

// Redirect if not logged in
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header('Location: ../index.php');
    exit;
}

// Redirect if cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<?php
$cart = $_SESSION['cart'];
$total_price = 0;

foreach ($cart as $item) {
    $total_price += $item['product_price'] * $item['quantity'];
}

$user_email = isset($_SESSION['user']['email']) ? htmlspecialchars($_SESSION['user']['email']) : '';
$user_name = isset($_SESSION['user']['name']) ? htmlspecialchars($_SESSION['user']['name']) : '';
?>

<section class="checkout-section">
    <div class="checkout-container">
        <h1>Thanh Toán</h1>

        <div class="checkout-content">
            <div class="checkout-form">
                <h2>Thông Tin Giao Hàng</h2>
                <form id="checkoutForm">
                    <div class="form-group">
                        <label for="fullname">Họ Tên:</label>
                        <input type="text" id="fullname" name="fullname" value="<?php echo $user_name; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" value="<?php echo $user_email; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="phone">Số Điện Thoại:</label>
                        <input type="tel" id="phone" name="phone" required>
                    </div>

                    <div class="form-group">
                        <label for="address">Địa Chỉ:</label>
                        <textarea id="address" name="address" rows="3" required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="city">Tỉnh/Thành Phố:</label>
                        <select id="city" name="city" required>
                            <option value="">-- Chọn Tỉnh/Thành Phố --</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="district">Quận/Huyện:</label>
                        <select id="district" name="district" required>
                            <option value="">-- Chọn Quận/Huyện --</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="notes">Ghi Chú (Tùy Chọn):</label>
                        <textarea id="notes" name="notes" rows="3"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="payment">Phương Thức Thanh Toán:</label>
                        <select id="payment" name="payment" required>
                            <option value="">-- Chọn phương thức --</option>
                            <option value="cod">Thanh toán khi nhận hàng (COD)</option>
                            <option value="bank">Chuyển khoản ngân hàng</option>
                        </select>
                    </div>

                    <div id="bankInfo" class="bank-info" style="display:none;">
                        <div class="bank-info-header">
                            <div>
                                <p class="bank-badge">Chuyển khoản giả lập</p>
                                <h3>Vui lòng quét mã QR để thử thanh toán</h3>
                                <p class="bank-sub">Đây chỉ là QR minh họa (không thực hiện giao dịch thật)</p>
                            </div>
                            <div class="bank-amount">
                                <span>Tổng tiền</span>
                                <strong>₫<?php echo number_format($total_price, 0, ',', '.'); ?></strong>
                            </div>
                        </div>

                        <div class="bank-grid">
                            <div class="bank-details">
                                <div class="detail-row">
                                    <span>Tên ngân hàng</span>
                                    <strong>Ngân hàng Demo Bank</strong>
                                </div>
                                <div class="detail-row">
                                    <span>Chủ tài khoản</span>
                                    <strong>NGUYEN VAN A</strong>
                                </div>
                                <div class="detail-row">
                                    <span>Số tài khoản</span>
                                    <strong>000 123 456 789</strong>
                                </div>
                                <div class="detail-row">
                                    <span>Nội dung chuyển khoản</span>
                                    <strong>WEBBANGIAY-<?php echo date('Ymd'); ?>-DEMO</strong>
                                </div>
                                <div class="detail-row">
                                    <span>Lưu ý</span>
                                    <strong>Đây là mô phỏng, không chuyển tiền thật.</strong>
                                </div>
                            </div>

                            <div class="bank-qr">
                                <div class="qr-frame">
                                    <img src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='220' height='220' viewBox='0 0 220 220'><rect width='220' height='220' fill='%23f7f7f7'/><rect x='8' y='8' width='204' height='204' rx='12' fill='%23fff' stroke='%23e0e0e0' stroke-width='4'/><rect x='24' y='24' width='48' height='48' fill='%23111'/><rect x='148' y='24' width='48' height='48' fill='%23111'/><rect x='24' y='148' width='48' height='48' fill='%23111'/><rect x='92' y='92' width='36' height='36' fill='%23111'/><rect x='132' y='132' width='26' height='26' fill='%23111'/><rect x='72' y='142' width='18' height='18' fill='%23111'/><rect x='142' y='82' width='18' height='18' fill='%23111'/><rect x='84' y='54' width='20' height='20' fill='%23111'/><text x='110' y='200' text-anchor='middle' font-size='16' fill='%23666' font-family='Arial'>QR DEMO</text></svg>" alt="QR Demo">
                                </div>
                                <p class="qr-note">Quét thử bằng ứng dụng ngân hàng để xem giao diện QR (không bị trừ tiền).</p>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="checkout-summary">
                <h2>Đơn Hàng</h2>
                <div class="summary-items">
                    <?php foreach ($cart as $item): ?>
                        <div class="summary-item">
                            <div class="item-info">
                                <span class="item-name"><?php echo htmlspecialchars($item['product_name']); ?> x<?php echo $item['quantity']; ?></span>
                                <span class="item-size">Size: <?php echo htmlspecialchars($item['size']); ?></span>
                            </div>
                            <span class="item-price">₫<?php echo number_format($item['product_price'] * $item['quantity'], 0, ',', '.'); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-total">
                    <span>Tổng Tiền:</span>
                    <span class="total-amount">₫<?php echo number_format($total_price, 0, ',', '.'); ?></span>
                </div>

                <button class="btn btn-checkout-submit" onclick="submitCheckout()">Đặt Hàng</button>
                <a href="cart.php" class="btn btn-secondary">Quay Lại</a>
            </div>
        </div>
    </div>
</section>

<script>
    let vnRegions = {};

    // Load Vietnam regions from JSON
    fetch('../data/vn_regions.json')
        .then(response => response.json())
        .then(data => {
            vnRegions = data;
            populateCities();
        })
        .catch(error => console.error('Error loading regions:', error));

    const citySelect = document.getElementById('city');
    const districtSelect = document.getElementById('district');

    function populateCities() {
        if (!vnRegions.provinces) return;
        vnRegions.provinces.forEach(prov => {
            const opt = document.createElement('option');
            opt.value = prov.code;
            opt.textContent = prov.name;
            citySelect.appendChild(opt);
        });
    }

    function populateDistricts(cityCode) {
        districtSelect.innerHTML = '<option value="">-- Chọn Quận/Huyện --</option>';
        if (!cityCode || !vnRegions.provinces) return;

        const prov = vnRegions.provinces.find(p => p.code === cityCode);
        if (!prov || !prov.districts) return;

        prov.districts.forEach(d => {
            const opt = document.createElement('option');
            opt.value = d.code;
            opt.textContent = d.name;
            districtSelect.appendChild(opt);
        });
    }

    citySelect.addEventListener('change', function() {
        populateDistricts(this.value);
    });


    function submitCheckout() {
        const fullname = document.getElementById('fullname').value;
        const email = document.getElementById('email').value;
        const phone = document.getElementById('phone').value;
        const address = document.getElementById('address').value;
        const cityEl = document.getElementById('city');
        const districtEl = document.getElementById('district');
        const city = cityEl.value;
        const district = districtEl.value;
        const city_text = cityEl.options[cityEl.selectedIndex] ? cityEl.options[cityEl.selectedIndex].text : '';
        const district_text = districtEl.options[districtEl.selectedIndex] ? districtEl.options[districtEl.selectedIndex].text : '';
        const notes = document.getElementById('notes').value;
        const payment = document.getElementById('payment').value;

        if (!fullname || !email || !phone || !address || !city || !district || !payment) {
            alert('Vui lòng điền đầy đủ thông tin bắt buộc!');
            return;
        }

        const formData = new FormData();
        formData.append('fullname', fullname);
        formData.append('email', email);
        formData.append('phone', phone);
        formData.append('address', address);
        formData.append('city', city);
        formData.append('city_text', city_text);
        formData.append('district', district);
        formData.append('district_text', district_text);
        formData.append('notes', notes);
        formData.append('payment', payment);

        fetch('place_order.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Đặt hàng thành công! Mã đơn hàng: ' + data.order_id);
                    window.location.href = '../index.php';
                } else {
                    alert('Lỗi: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Lỗi khi đặt hàng');
            });
    }

    // Toggle fake bank info when selecting payment method
    const paymentSelect = document.getElementById('payment');
    const bankInfo = document.getElementById('bankInfo');

    function toggleBankInfo() {
        if (!paymentSelect || !bankInfo) return;
        bankInfo.style.display = paymentSelect.value === 'bank' ? 'block' : 'none';
    }

    if (paymentSelect) {
        paymentSelect.addEventListener('change', toggleBankInfo);
        toggleBankInfo(); // initialize on load
    }
</script>

<?php include '../includes/footer.php'; ?>