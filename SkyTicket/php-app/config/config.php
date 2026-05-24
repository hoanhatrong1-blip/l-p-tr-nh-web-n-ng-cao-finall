<?php
define('APP_NAME', 'SkyTicket');

// Nếu chạy bằng: php -S localhost:8000 thì giữ BASE_URL rỗng.
// Nếu chạy trong XAMPP ở thư mục con, ví dụ http://localhost/SkyTicket/php-app,
// hãy đổi thành: define('BASE_URL', '/SkyTicket/php-app');
define('BASE_URL', '');

// Java Spring Boot API. PHP sẽ tự fallback nếu API chưa chạy.
define('JAVA_API_URL', 'http://localhost:8080');

date_default_timezone_set('Asia/Ho_Chi_Minh');
