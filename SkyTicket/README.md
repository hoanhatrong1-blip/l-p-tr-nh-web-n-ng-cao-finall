# SkyTicket - Website bán vé máy bay

Đây là bộ mã nguồn mẫu cho đề tài **Xây dựng website bán vé máy bay** môn **Lập trình Web nâng cao**.

Bộ source gồm 2 phần:

1. `php-app/` - Website chính bằng PHP + MySQL.
2. `java-api/` - Java Spring Boot API xử lý nâng cao, gồm tìm chuyến bay và tính tổng tiền.
## Thông Tin Nhóm
- **Hà Trọng Hoàn** - Nhóm trưởng
- **Lê ĐÌnh Duy HƯng** - Thành viên
- **Trần Đỗ Hùng** - Thành viên
## Chức năng chính

### Khách hàng

- Đăng ký tài khoản.
- Đăng nhập / đăng xuất.
- Tìm kiếm chuyến bay theo điểm đi, điểm đến, ngày bay, số khách, hạng vé, hãng bay.
- Xem danh sách chuyến bay.
- Xem chi tiết chuyến bay.
- Chọn ghế theo hạng vé.
- Nhập thông tin hành khách.
- Áp dụng mã khuyến mãi.
- Tạo đơn đặt vé.
- Thanh toán giả lập.
- Tạo vé điện tử.
- Tra cứu vé theo mã đặt chỗ.
- Xem lịch sử đặt vé.
- Hủy vé trước giờ khởi hành.
- Cập nhật hồ sơ cá nhân.

### Admin

- Dashboard thống kê.
- Quản lý hãng bay.
- Quản lý sân bay.
- Quản lý máy bay.
- Quản lý chuyến bay.
- Quản lý đơn đặt vé.
- Quản lý người dùng.
- Quản lý mã khuyến mãi.
- Xác nhận thanh toán tại quầy.
- Hủy đơn đặt vé.

## Công nghệ sử dụng

- PHP 8+
- MySQL
- HTML, CSS, JavaScript
- Java 17
- Spring Boot
- JDBC
- REST API

## Cách chạy PHP website

### Bước 1: Tạo database và dữ liệu mẫu

Mở file:

```text
php-app/config/database.php
```

Sửa thông tin kết nối MySQL nếu cần:

```php
$DB_HOST = 'localhost';
$DB_NAME = 'skyticket';
$DB_USER = 'root';
$DB_PASS = '';
```

Sau đó chạy website và mở:

```text
http://localhost:8000/install.php
```

Hoặc nếu dùng XAMPP:

```text
http://localhost/SkyTicket/php-app/install.php
```

Sau khi cài đặt thành công, nên xóa hoặc đổi tên file `install.php`.

### Bước 2: Chạy website bằng PHP built-in server

```bash
cd php-app
php -S localhost:8000
```

Truy cập:

```text
http://localhost:8000
```

### Bước 3: Tài khoản mẫu

Admin:

```text
Email: admin@skyticket.vn
Mật khẩu: 123456
```

Khách hàng:

```text
Email: user@demo.vn
Mật khẩu: 123456
```

## Cách chạy Java API

Java API là phần mở rộng để đúng yêu cầu PHP + Java. PHP sẽ gọi API Java để tính tiền nếu API đang chạy. Nếu API chưa chạy, PHP vẫn tự tính tiền bằng fallback.

```bash
cd java-api
mvn spring-boot:run
```

API chạy tại:

```text
http://localhost:8080
```

Kiểm tra API:

```text
http://localhost:8080/api/health
```

## API chính

### Tìm chuyến bay

```text
GET /api/flights/search?departure=HAN&arrival=SGN&date=2026-05-20&passengers=1&ticketClass=economy
```

### Tính tổng tiền

```text
POST /api/bookings/calculate
```

Body:

```json
{
  "flightId": 1,
  "ticketClass": "economy",
  "passengerCount": 2,
  "promoCode": "SKY2026"
}
```

## Mã khuyến mãi mẫu

```text
SKY2026 - giảm 10%
STUDENT - giảm 15%
```
## Phân Công Chi Tiết

### Hà Trọng Hoàn
Phụ trách chính việc triển khai source code PHP/MySQL cho website bán vé máy bay.
Thiết kế và hoàn thiện giao diện trang chủ, header, footer, form tìm kiếm chuyến bay và responsive.
Xây dựng chức năng hiển thị danh sách chuyến bay từ database.
Xây dựng trang chi tiết chuyến bay.
Xây dựng chức năng tìm kiếm chuyến bay theo điểm đi, điểm đến, ngày bay, số hành khách và hạng vé.
Xây dựng đăng ký, đăng nhập, đăng xuất và cài đặt tài khoản người dùng.
Xây dựng chức năng đặt vé, quản lý thông tin hành khách và lịch sử đặt vé.
Xây dựng checkout nhiều phương thức và trang thanh toán demo.
Xây dựng dashboard admin, quản lý chuyến bay, hãng bay, sân bay, lịch bay và đơn đặt vé.
Cấu hình database, dữ liệu mẫu và bổ sung thông tin chuyến bay.
Sửa lỗi đường dẫn CSS/JS trong trang admin.
Triển khai website lên hosting thật
Cập nhật README, README.txt và báo cáo tiến độ.
### Trần Đỗ Hùng
Hỗ trợ xây dựng ý tưởng đề tài website bán vé máy bay.
Hỗ trợ xác định nội dung hiển thị trên các trang chính như trang chủ, trang tìm chuyến bay, trang chi tiết chuyến bay và trang thanh toán.
Góp ý bố cục giao diện trang chủ, form tìm kiếm chuyến bay và danh sách chuyến bay.
Hỗ trợ kiểm tra trải nghiệm người dùng ở các chức năng tìm chuyến bay, chọn vé và nhập thông tin hành khách.
Phối hợp rà soát nội dung tài liệu và báo cáo.
Lê Đình Duy Hưng
Hỗ trợ phân tích luồng đặt vé máy bay và thanh toán.
Hỗ trợ xây dựng ý tưởng cho phần tính tổng tiền, phương thức thanh toán và trạng thái vé.
Góp ý cho trang quản lý đơn đặt vé của admin.
Hỗ trợ kiểm tra các chức năng liên quan đến đặt vé, lịch sử đặt vé và trạng thái thanh toán.
Phối hợp kiểm tra lỗi giao diện và luồng thao tác người dùng.
### Ghi chú
- Database được tạo tự động bằng `install.php`.
- Giao diện đã responsive cho máy tính và điện thoại.
- Java API là thành phần xử lý nâng cao, không bắt buộc phải chạy liên tục vì PHP có fallback.
## wesite deploy
https://webmaybay2005.rf.gd   