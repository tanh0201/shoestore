<?php
session_start();
include '../config.php';
include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="page-wrapper">
    <div class="page-header">
        <div class="page-header-content">
            <h1>Chính Sách Vận Chuyển</h1>
            <p>Thông tin về giao hàng và vận chuyển của Shoe Store</p>
        </div>
    </div>

    <div class="page-container">
        <div class="info-section">
            <h2>Chính Sách Giao Hàng</h2>
            <p>Chúng tôi cam kết giao hàng nhanh chóng, an toàn và đúng hẹn. Dưới đây là các thông tin chi tiết:</p>
        </div>

        <div class="policy-section">
            <h3>Khu Vực Giao Hàng</h3>
            <ul class="policy-list">
                <li>✓ TP Hồ Chí Minh: Giao trong 24 giờ (Miễn phí)</li>
                <li>✓ Các tỉnh lân cận: Giao trong 2-3 ngày (Miễn phí từ 500k)</li>
                <li>✓ Toàn quốc: Giao trong 3-5 ngày (Phí vận chuyển từ 30k)</li>
                <li>✓ Hòa Tây (Miễn phí cho đơn từ 1 triệu)</li>
            </ul>
        </div>

        <div class="policy-section">
            <h3>Phí Giao Hàng</h3>
            <table class="shipping-table">
                <thead>
                    <tr>
                        <th>Khu Vực</th>
                        <th>Giá Giao</th>
                        <th>Thời Gian</th>
                        <th>Miễn Phí</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>TP HCM Nội Thành</td>
                        <td>Miễn phí</td>
                        <td>24 giờ</td>
                        <td>Không có điều kiện</td>
                    </tr>
                    <tr>
                        <td>HCM Ngoài Thành</td>
                        <td>15.000đ</td>
                        <td>24-48 giờ</td>
                        <td>Từ 300k</td>
                    </tr>
                    <tr>
                        <td>Tỉnh Lân Cận</td>
                        <td>25.000đ</td>
                        <td>2-3 ngày</td>
                        <td>Từ 500k</td>
                    </tr>
                    <tr>
                        <td>Toàn Quốc</td>
                        <td>45.000đ</td>
                        <td>3-5 ngày</td>
                        <td>Từ 1 triệu</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="policy-section">
            <h3>Quy Trình Giao Hàng</h3>
            <ol class="policy-list">
                <li><strong>Bước 1:</strong> Đặt hàng thành công, chúng tôi sẽ xác nhận đơn</li>
                <li><strong>Bước 2:</strong> Hàng được chuẩn bị, bóc từng sản phẩm</li>
                <li><strong>Bước 3:</strong> Gửi cho đơn vị vận chuyển (GHN, Giao Xpress...)</li>
                <li><strong>Bước 4:</strong> Bạn sẽ nhận được mã vận đơn qua SMS/Email</li>
                <li><strong>Bước 5:</strong> Hàng được giao, có thể yêu cầu mở hộp kiểm tra</li>
            </ol>
        </div>

        <div class="policy-section">
            <h3>Theo Dõi Đơn Hàng</h3>
            <p>Bạn có thể theo dõi tình trạng đơn hàng qua:</p>
            <ul class="policy-list">
                <li>📧 Email: Cập nhật tự động khi có thay đổi</li>
                <li>📱 SMS: Thông báo tóm tắt về tình trạng giao hàng</li>
                <li>🌐 Website: Vào tài khoản → Theo dõi đơn hàng</li>
                <li>📲 App: Xem chi tiết và thay đổi địa chỉ giao</li>
            </ul>
        </div>

        <div class="policy-section">
            <h3>Những Điều Cần Lưu Ý</h3>
            <ul class="policy-list">
                <li>✓ Vui lòng cung cấp địa chỉ chính xác, đầy đủ</li>
                <li>✓ Hãy có mặt trong thời gian giao hàng được hẹn</li>
                <li>✓ Kiểm tra hàng trước khi ký nhận</li>
                <li>✓ Giữ lại mã vận đơn để theo dõi</li>
                <li>✓ Nếu giao không được, hàng sẽ được gửi lại hoặc hoàn tiền</li>
            </ul>
        </div>

        <div class="page-footer">
            <a href="/index.php" class="btn btn-secondary">← Quay lại</a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>