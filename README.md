# Hướng Dẫn Sử Dụng WebBanGiay

Tài liệu này cung cấp hướng dẫn chi tiết về cách cài đặt, cấu hình và sử dụng hệ thống WebBanGiay.

## Giới Thiệu

**WebBanGiay** là một ứng dụng thương mại điện tử (e-commerce) cho phép bán giày dép trực tuyến. Hệ thống bao gồm giao diện khách hàng và bảng điều khiển quản trị dành cho người quản lý.

**Ngôn ngữ:** PHP  
**Cơ sở dữ liệu:** MySQL  
**Framework:** Vanilla PHP (không sử dụng framework)  
**Yêu cầu:** PHP 7.0+, MySQL 5.7+

## Cấu Trúc Dự Án

Dưới đây là cấu trúc thư mục chính của ứng dụng:

```
webbangiay/
├── config.php                  # Cấu hình kết nối database
├── index.php                   # Trang chủ chính
├── README.md                   # Tài liệu này
│
├── api/                        # API endpoints
│   └── change_banner.php      # API thay đổi banner trang chủ
│
├── assets/                     # Tài nguyên tĩnh
│   ├── css/
│   │   └── style.css          # Stylesheet chính
│   └── img/                   # Thư mục lưu ảnh banner
│
├── data/                       # Dữ liệu
│   └── vn_regions.json        # Danh sách tỉnh/thành phố Việt Nam
│
├── db/                         # Backup database
│
├── includes/                   # Template chung
│   ├── header.php             # Phần đầu trang
│   ├── navbar.php             # Menu điều hướng
│   └── footer.php             # Phần chân trang
│
└── pages/                      # Các trang website
    ├── about.php              # Giới thiệu
    ├── account_update.php     # Cập nhật tài khoản
    ├── add_to_cart.php        # Thêm sản phẩm vào giỏ (AJAX)
    ├── cart.php               # Trang giỏ hàng
    ├── checkout.php           # Trang thanh toán
    ├── contact.php            # Liên hệ
    ├── delete_account.php     # Xóa tài khoản
    ├── history.php            # Lịch sử đơn hàng
    ├── login_action.php       # Xử lý đăng nhập
    ├── logout.php             # Đăng xuất
    ├── my_orders.php          # Xem đơn hàng của tôi
    ├── place_order.php        # Tạo đơn hàng
    ├── privacy.php            # Chính sách bảo mật
    ├── product_detail.php     # Chi tiết sản phẩm
    ├── products.php           # Danh sách sản phẩm
    ├── register_action.php    # Xử lý đăng ký
    ├── returns.php            # Chính sách trả hàng
    ├── search_suggest.php     # Gợi ý tìm kiếm (AJAX)
    ├── shipping-policy.php    # Chính sách giao hàng
    ├── stores.php             # Các cửa hàng
    ├── terms.php              # Điều khoản sử dụng
    ├── update_cart.php        # Cập nhật giỏ hàng (AJAX)
    │
    └── admin/                 # Bảng điều khiển quản trị
        ├── dashboard.php      # Tổng quan (thống kê)
        ├── products.php       # Quản lý sản phẩm
        ├── orders.php         # Quản lý đơn hàng
        ├── customers.php      # Quản lý khách hàng
        ├── promotions.php     # Quản lý khuyến mãi/mã giảm giá
        ├── banners.php        # Quản lý banner
        └── stats.php          # Xem thống kê chi tiết
```

## Cài Đặt Ban Đầu

### Bước 1: Tải Xuống Hoặc Clone Dự Án

```bash
# Nếu sử dụng WAMP, đặt dự án vào thư mục htdocs
cd d:\wamp64\www\webbangiay

# Hoặc nếu sử dụng XAMPP
cd c:\xampp\htdocs\webbangiay
```

### Bước 2: Cấu Hình Kết Nối Database

Mở file `config.php` và cập nhật thông tin kết nối:

```php
<?php
define('DB_HOST', 'localhost');      // Địa chỉ server MySQL
define('DB_USER', 'root');           // Tên tài khoản MySQL
define('DB_PASS', '');               // Mật khẩu MySQL (để trống nếu không có)
define('DB_NAME', 'shoestore');     // Tên database
?>
```

**Ghi chú:**

- Mặc định MySQL chạy trên `localhost`
- User mặc định thường là `root`
- Nếu không đặt mật khẩu khi cài MySQL, để trống `DB_PASS`

### Bước 3: Tạo Database

#### Cách 1: Sử dụng phpMyAdmin

1. Truy cập `http://localhost/phpmyadmin`
2. Đăng nhập bằng tài khoản MySQL
3. Click vào **Databases** → nhập `webbangiay` → click **Create**
4. Chọn database vừa tạo
5. Vào tab **SQL** và chạy các lệnh tạo bảng (nếu có file `db/schema.sql`)

#### Cách 2: Sử dụng Command Line

```bash
# Mở MySQL command line
mysql -u root -p

# Sau đó nhập các lệnh:
CREATE DATABASE webbangiay;
USE webbangiay;

# Sau đó import schema (nếu có)
SOURCE /path/to/db/schema.sql;
```

### Bước 4: Tạo Tài Khoản Admin

Chạy lệnh SQL sau để tạo tài khoản admin:

```sql
INSERT INTO users (username, email, password, role, created_at) VALUES
('admin', 'admin@webbangiay.com', PASSWORD('admin123'), 'admin', NOW());
```

**Lưu ý:** Nên thay đổi mật khẩu sau khi đăng nhập lần đầu

### Bước 5: Khởi Động Ứng Dụng

1. **Khởi động WAMP/XAMPP:**

   - Mở WAMP/XAMPP Control Panel
   - Bật Apache và MySQL

2. **Truy cập ứng dụng:**
   - Trang chủ: `http://localhost/webbangiay`
   - Đăng nhập admin: `http://localhost/webbangiay/pages/admin/dashboard.php`

## Hướng Dẫn Sử Dụng - Dành Cho Khách Hàng

### 1. Đăng Ký Tài Khoản

- Truy cập trang chủ và click **Đăng ký**
- Điền thông tin:
  - Tên đăng nhập
  - Email
  - Mật khẩu (ít nhất 6 ký tự)
  - Xác nhận mật khẩu
- Click **Đăng ký**

### 2. Đăng Nhập

- Nhập email và mật khẩu
- Click **Đăng nhập**
- Nếu quên mật khẩu, liên hệ bộ phận hỗ trợ

### 3. Duyệt Sản Phẩm

- Vào trang **Sản phẩm** hoặc **Cửa hàng**
- **Tìm kiếm**: Nhập tên giày trong thanh tìm kiếm
- **Lọc**: Chọn kích cỡ, hãng, khoảng giá
- Click vào sản phẩm để xem chi tiết

### 4. Thêm Vào Giỏ Hàng

- Vào trang chi tiết sản phẩm
- Chọn kích cỡ và số lượng
- Click **Thêm vào giỏ**
- Nhấn OK để xác nhận

### 5. Xem Giỏ Hàng

- Click vào biểu tượng **Giỏ hàng** ở góc trên cùng
- Xem danh sách sản phẩm đã thêm
- **Cập nhật số lượng**: Nhập số lượng mới → click **Cập nhật**
- **Xóa sản phẩm**: Click nút **Xóa**

### 6. Thanh Toán

- Từ giỏ hàng, click **Thanh toán**
- Nhập địa chỉ giao hàng:
  - Họ tên nhận hàng
  - Số điện thoại
  - Tỉnh/Thành phố
  - Quận/Huyện
  - Phường/Xã
  - Địa chỉ chi tiết
- **Áp dụng mã khuyến mãi (nếu có)**
- Xem lại tổng tiền
- Click **Đặt hàng**

### 7. Theo Dõi Đơn Hàng

- Vào mục **Đơn hàng của tôi**
- Xem danh sách các đơn hàng đã đặt
- Click vào đơn hàng để xem chi tiết:
  - Trạng thái đơn hàng
  - Sản phẩm đã đặt
  - Ngày đặt hàng
  - Địa chỉ giao hàng

### 8. Quản Lý Tài Khoản

- Click vào **Tài khoản** (hoặc tên người dùng)
- **Cập nhật thông tin**:
  - Tên, email, số điện thoại
  - Địa chỉ
  - Thông tin khác
- **Đổi mật khẩu**: Nhập mật khẩu cũ và mật khẩu mới
- **Xóa tài khoản**: Click nút Xóa (không thể hoàn tác)

### 9. Chính Sách & Điều Khoản

- **Chính sách giao hàng**: Xem thời gian và điều kiện giao hàng
- **Chính sách bảo mật**: Xem cách bảo vệ dữ liệu cá nhân
- **Điều khoản sử dụng**: Xem các quy tắc sử dụng trang web
- **Trả hàng**: Xem chính sách và quy trình trả hàng

## Hướng Dẫn Sử Dụng - Dành Cho Quản Trị Viên

### 1. Đăng Nhập Vào Bảng Điều Khiển

Đăng nhập bằng tài khoản admin  
 Tài khoản: admin@gmail.com
 Mật khẩu: 123456

Truy cập: `http://localhost/webbangiay/pages/admin/dashboard.php`

### 2. Dashboard (Tổng Quan)

Trang chủ bảng điều khiển hiển thị:

- Tổng doanh thu
- Số đơn hàng
- Số khách hàng
- Sản phẩm bán chạy
- Biểu đồ thống kê

### 3. Quản Lý Sản Phẩm

#### Thêm Sản Phẩm Mới

- Click **Sản phẩm** → **Thêm mới**
- Điền thông tin:
  - Tên sản phẩm
  - Mô tả
  - Giá
  - Số lượng tồn kho
  - Hãng/thương hiệu
  - Kích cỡ có sẵn
- Tải lên ảnh sản phẩm
- Click **Lưu**

#### Sửa Sản Phẩm

- Vào danh sách sản phẩm
- Click vào sản phẩm cần sửa
- Cập nhật thông tin
- Click **Lưu**

#### Xóa Sản Phẩm

- Vào danh sách sản phẩm
- Click nút **Xóa** bên cạnh sản phẩm
- Xác nhận xóa

### 4. Quản Lý Đơn Hàng

- Click **Đơn hàng**
- Xem danh sách các đơn hàng
- **Cập nhật trạng thái**:
  - Chờ xác nhận
  - Đang chuẩn bị
  - Đã gửi
  - Đã giao
  - Đã hủy
- **Xem chi tiết**: Click vào đơn hàng để xem thông tin chi tiết
- **In đơn hàng**: Để chuẩn bị giao hàng

### 5. Quản Lý Khách Hàng

- Click **Khách hàng**
- Xem danh sách tất cả khách hàng
- **Xem thông tin chi tiết**:
  - Tên, email, số điện thoại
  - Số đơn hàng đã mua
  - Tổng tiền tiêu dùng
  - Ngày tham gia
- **Liên hệ khách hàng**: Gửi email từ hệ thống

### 6. Quản Lý Khuyến Mãi

- Click **Khuyến mãi**
- **Tạo mã giảm giá mới**:
  - Nhập mã (VD: SALE10, SAVE20)
  - Chọn loại giảm:
    - Giảm theo phần trăm (%)
    - Giảm theo tiền (VND)
  - Nhập số tiền/phần trăm giảm
  - Chọn ngày bắt đầu và kết thúc
  - Số lần sử dụng tối đa
  - Điều kiện áp dụng (đơn hàng tối thiểu)
  - Click **Lưu**
- **Xem mã khuyến mãi**: Xem tất cả mã đang sử dụng
- **Xóa/Vô hiệu hóa**: Click nút tương ứng

### 7. Quản Lý Banner

- Click **Banner**
- Xem banner hiện tại trên trang chủ
- **Thay đổi banner**:
  - Tải lên ảnh mới
  - Chọn vị trí (banner, banner1, banner2)
  - Click **Cập nhật**
- Ảnh sẽ được cập nhật ngay trên trang chủ

### 8. Xem Thống Kê

- Click **Thống kê**
- Xem chi tiết:
  - Doanh thu theo tháng
  - Sản phẩm bán chạy
  - Khách hàng mới
  - Đơn hàng theo trạng thái
  - Biểu đồ thống kê

## Xử Lý Sự Cố

| Vấn Đề                      | Nguyên Nhân                     | Giải Pháp                                             |
| --------------------------- | ------------------------------- | ----------------------------------------------------- |
| Không kết nối được database | Config sai hoặc MySQL chưa chạy | Kiểm tra config.php và khởi động MySQL                |
| Lỗi upload ảnh              | Thư mục không có quyền ghi      | `chmod 755 assets/img` hoặc cấp quyền Windows         |
| Session hết hạn             | Session timeout                 | Đăng nhập lại                                         |
| Giỏ hàng không cập nhật     | JavaScript lỗi hoặc AJAX fail   | Kiểm tra console (F12) hoặc khởi động lại trình duyệt |
| Không vào được admin        | Tài khoản không phải admin      | Kiểm tra role trong database                          |
| Mất dữ liệu                 | Không có backup                 | Backup định kỳ thư mục `db/`                          |

## Bảo Mật

Một số lưu ý về bảo mật:

- ⚠️ **Đổi mật khẩu admin** ngay khi cài đặt
- ⚠️ **Không chia sẻ tài khoản admin**
- ⚠️ **Backup database** thường xuyên
- ⚠️ **Cập nhật PHP** lên phiên bản mới nhất
- ⚠️ **Xóa file config.php** trước khi deploy production
- ⚠️ **Sử dụng HTTPS** trên production
- ⚠️ **Validate dữ liệu** từ người dùng
- ⚠️ **Mã hóa mật khẩu** trước khi lưu (sử dụng password_hash)

## Liên Hệ & Hỗ Trợ

**Email**: support@webbangiay.com  
**Điện thoại**: +84 xxx xxx xxx  
**Website**: http://localhost/webbangiay

---

**Cập nhật lần cuối:** 17/12/2025  
**Phiên bản:** 1.0.0
