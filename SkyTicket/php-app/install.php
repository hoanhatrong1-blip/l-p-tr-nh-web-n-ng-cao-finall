<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

global $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS;

try {
    $pdoRoot = new PDO("mysql:host={$DB_HOST};charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdoRoot->exec("CREATE DATABASE IF NOT EXISTS `{$DB_NAME}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdoRoot->exec("USE `{$DB_NAME}`");

    if (isset($_GET['reset']) && $_GET['reset'] === '1') {
        $pdoRoot->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['tickets','payments','passengers','bookings','seats','flights','promotions','aircrafts','airports','airlines','users'] as $table) {
            $pdoRoot->exec("DROP TABLE IF EXISTS {$table}");
        }
        $pdoRoot->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    $statements = [
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(120) NOT NULL UNIQUE,
            phone VARCHAR(20),
            password VARCHAR(255) NOT NULL,
            role ENUM('customer','admin') DEFAULT 'customer',
            status ENUM('active','locked') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS airlines (
            id INT AUTO_INCREMENT PRIMARY KEY,
            airline_code VARCHAR(10) NOT NULL UNIQUE,
            airline_name VARCHAR(100) NOT NULL,
            logo VARCHAR(255),
            country VARCHAR(100) DEFAULT 'Vietnam',
            status ENUM('active','inactive') DEFAULT 'active'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS airports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            airport_code VARCHAR(10) NOT NULL UNIQUE,
            airport_name VARCHAR(150) NOT NULL,
            city VARCHAR(100) NOT NULL,
            country VARCHAR(100) DEFAULT 'Vietnam'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS aircrafts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            aircraft_code VARCHAR(20) NOT NULL UNIQUE,
            aircraft_name VARCHAR(100) NOT NULL,
            manufacturer VARCHAR(100),
            economy_seats INT DEFAULT 0,
            business_seats INT DEFAULT 0,
            status ENUM('active','maintenance','inactive') DEFAULT 'active'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS flights (
            id INT AUTO_INCREMENT PRIMARY KEY,
            flight_code VARCHAR(20) NOT NULL UNIQUE,
            airline_id INT NOT NULL,
            aircraft_id INT NOT NULL,
            departure_airport_id INT NOT NULL,
            arrival_airport_id INT NOT NULL,
            departure_time DATETIME NOT NULL,
            arrival_time DATETIME NOT NULL,
            economy_price DECIMAL(12,2) NOT NULL,
            business_price DECIMAL(12,2) NOT NULL,
            total_seats INT NOT NULL,
            available_seats INT NOT NULL,
            status ENUM('scheduled','flying','completed','cancelled','delayed') DEFAULT 'scheduled',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_flight_airline FOREIGN KEY (airline_id) REFERENCES airlines(id),
            CONSTRAINT fk_flight_aircraft FOREIGN KEY (aircraft_id) REFERENCES aircrafts(id),
            CONSTRAINT fk_flight_dep FOREIGN KEY (departure_airport_id) REFERENCES airports(id),
            CONSTRAINT fk_flight_arr FOREIGN KEY (arrival_airport_id) REFERENCES airports(id),
            INDEX idx_flight_search (departure_airport_id, arrival_airport_id, departure_time),
            INDEX idx_flight_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS seats (
            id INT AUTO_INCREMENT PRIMARY KEY,
            flight_id INT NOT NULL,
            seat_number VARCHAR(10) NOT NULL,
            seat_class ENUM('economy','business') DEFAULT 'economy',
            status ENUM('available','booked') DEFAULT 'available',
            CONSTRAINT fk_seat_flight FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE CASCADE,
            UNIQUE KEY uk_flight_seat (flight_id, seat_number),
            INDEX idx_seat_status (flight_id, seat_class, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS promotions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            promo_code VARCHAR(30) NOT NULL UNIQUE,
            discount_percent INT NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            usage_limit INT DEFAULT 0,
            usage_count INT DEFAULT 0,
            status ENUM('active','inactive') DEFAULT 'active'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS bookings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_code VARCHAR(30) NOT NULL UNIQUE,
            user_id INT NOT NULL,
            flight_id INT NOT NULL,
            passenger_count INT NOT NULL,
            ticket_class ENUM('economy','business') DEFAULT 'economy',
            promo_code VARCHAR(30),
            base_amount DECIMAL(12,2) DEFAULT 0,
            tax_amount DECIMAL(12,2) DEFAULT 0,
            service_fee DECIMAL(12,2) DEFAULT 0,
            discount_amount DECIMAL(12,2) DEFAULT 0,
            total_amount DECIMAL(12,2) NOT NULL,
            payment_status ENUM('unpaid','paid','failed') DEFAULT 'unpaid',
            booking_status ENUM('pending','confirmed','cancelled','completed') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(id),
            CONSTRAINT fk_booking_flight FOREIGN KEY (flight_id) REFERENCES flights(id),
            INDEX idx_booking_code (booking_code),
            INDEX idx_booking_status (payment_status, booking_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS passengers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_id INT NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            date_of_birth DATE,
            gender ENUM('male','female','other'),
            identity_number VARCHAR(50),
            nationality VARCHAR(100) DEFAULT 'Vietnam',
            phone VARCHAR(20),
            email VARCHAR(120),
            seat_id INT,
            CONSTRAINT fk_passenger_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
            CONSTRAINT fk_passenger_seat FOREIGN KEY (seat_id) REFERENCES seats(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_id INT NOT NULL,
            payment_method ENUM('bank_card','e_wallet','counter') NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            payment_status ENUM('pending','success','failed') DEFAULT 'pending',
            paid_at DATETIME,
            transaction_code VARCHAR(50),
            CONSTRAINT fk_payment_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS tickets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ticket_code VARCHAR(30) NOT NULL UNIQUE,
            booking_id INT NOT NULL,
            passenger_id INT NOT NULL,
            flight_id INT NOT NULL,
            seat_id INT NOT NULL,
            status ENUM('valid','cancelled','used') DEFAULT 'valid',
            issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_ticket_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
            CONSTRAINT fk_ticket_passenger FOREIGN KEY (passenger_id) REFERENCES passengers(id) ON DELETE CASCADE,
            CONSTRAINT fk_ticket_flight FOREIGN KEY (flight_id) REFERENCES flights(id),
            CONSTRAINT fk_ticket_seat FOREIGN KEY (seat_id) REFERENCES seats(id),
            UNIQUE KEY uk_ticket_passenger (passenger_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($statements as $sql) {
        $pdoRoot->exec($sql);
    }

    $count = (int)$pdoRoot->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        $adminPassword = password_hash('123456', PASSWORD_DEFAULT);
        $userPassword = password_hash('123456', PASSWORD_DEFAULT);
        $stmt = $pdoRoot->prepare('INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute(['Quản trị viên', 'admin@skyticket.vn', '0900000000', $adminPassword, 'admin']);
        $stmt->execute(['Nguyễn Văn A', 'user@demo.vn', '0912345678', $userPassword, 'customer']);
    }

    $count = (int)$pdoRoot->query('SELECT COUNT(*) FROM airlines')->fetchColumn();
    if ($count === 0) {
        $airlines = [
            ['VN', 'Vietnam Airlines', 'Vietnam', 'active'],
            ['VJ', 'Vietjet Air', 'Vietnam', 'active'],
            ['QH', 'Bamboo Airways', 'Vietnam', 'active'],
            ['BL', 'Pacific Airlines', 'Vietnam', 'active'],
        ];
        $stmt = $pdoRoot->prepare('INSERT INTO airlines (airline_code, airline_name, country, status) VALUES (?, ?, ?, ?)');
        foreach ($airlines as $item) {
            $stmt->execute($item);
        }
    }

    $count = (int)$pdoRoot->query('SELECT COUNT(*) FROM airports')->fetchColumn();
    if ($count === 0) {
        $airports = [
            ['HAN', 'Sân bay quốc tế Nội Bài', 'Hà Nội', 'Vietnam'],
            ['SGN', 'Sân bay quốc tế Tân Sơn Nhất', 'TP. Hồ Chí Minh', 'Vietnam'],
            ['DAD', 'Sân bay quốc tế Đà Nẵng', 'Đà Nẵng', 'Vietnam'],
            ['CXR', 'Sân bay quốc tế Cam Ranh', 'Khánh Hòa', 'Vietnam'],
            ['PQC', 'Sân bay quốc tế Phú Quốc', 'Kiên Giang', 'Vietnam'],
            ['HUI', 'Sân bay quốc tế Phú Bài', 'Huế', 'Vietnam'],
        ];
        $stmt = $pdoRoot->prepare('INSERT INTO airports (airport_code, airport_name, city, country) VALUES (?, ?, ?, ?)');
        foreach ($airports as $item) {
            $stmt->execute($item);
        }
    }

    $count = (int)$pdoRoot->query('SELECT COUNT(*) FROM aircrafts')->fetchColumn();
    if ($count === 0) {
        $aircrafts = [
            ['A321-01', 'Airbus A321', 'Airbus', 24, 4, 'active'],
            ['B787-01', 'Boeing 787 Dreamliner', 'Boeing', 30, 6, 'active'],
            ['A320-01', 'Airbus A320', 'Airbus', 20, 4, 'active'],
        ];
        $stmt = $pdoRoot->prepare('INSERT INTO aircrafts (aircraft_code, aircraft_name, manufacturer, economy_seats, business_seats, status) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($aircrafts as $item) {
            $stmt->execute($item);
        }
    }

    $count = (int)$pdoRoot->query('SELECT COUNT(*) FROM promotions')->fetchColumn();
    if ($count === 0) {
        $promos = [
            ['SKY2026', 10, '2026-01-01', '2026-12-31', 100, 0, 'active'],
            ['STUDENT', 15, '2026-01-01', '2026-12-31', 50, 0, 'active'],
        ];
        $stmt = $pdoRoot->prepare('INSERT INTO promotions (promo_code, discount_percent, start_date, end_date, usage_limit, usage_count, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($promos as $item) {
            $stmt->execute($item);
        }
    }

    $count = (int)$pdoRoot->query('SELECT COUNT(*) FROM flights')->fetchColumn();
    if ($count === 0) {
        $airportId = fn($code) => (int)$pdoRoot->query("SELECT id FROM airports WHERE airport_code = " . $pdoRoot->quote($code))->fetchColumn();
        $airlineId = fn($code) => (int)$pdoRoot->query("SELECT id FROM airlines WHERE airline_code = " . $pdoRoot->quote($code))->fetchColumn();
        $aircraftId = fn($code) => (int)$pdoRoot->query("SELECT id FROM aircrafts WHERE aircraft_code = " . $pdoRoot->quote($code))->fetchColumn();

        $flights = [
            ['VN123', 'VN', 'A321-01', 'HAN', 'SGN', '2026-05-20 08:00:00', '2026-05-20 10:10:00', 1250000, 2850000],
            ['VJ456', 'VJ', 'A320-01', 'HAN', 'SGN', '2026-05-20 13:30:00', '2026-05-20 15:40:00', 990000, 2200000],
            ['QH789', 'QH', 'B787-01', 'SGN', 'HAN', '2026-05-21 09:15:00', '2026-05-21 11:25:00', 1190000, 2750000],
            ['VN330', 'VN', 'A321-01', 'SGN', 'DAD', '2026-05-22 07:40:00', '2026-05-22 09:00:00', 850000, 1850000],
            ['VJ220', 'VJ', 'A320-01', 'DAD', 'HAN', '2026-05-22 18:10:00', '2026-05-22 19:30:00', 760000, 1650000],
            ['QH550', 'QH', 'B787-01', 'HAN', 'PQC', '2026-05-23 10:00:00', '2026-05-23 12:05:00', 1390000, 3150000],
            ['VN880', 'VN', 'A321-01', 'SGN', 'CXR', '2026-05-24 06:30:00', '2026-05-24 07:35:00', 690000, 1500000],
            ['BL610', 'BL', 'A320-01', 'HUI', 'SGN', '2026-05-25 14:00:00', '2026-05-25 15:25:00', 820000, 1750000],
        ];

        $insertFlight = $pdoRoot->prepare('INSERT INTO flights (flight_code, airline_id, aircraft_id, departure_airport_id, arrival_airport_id, departure_time, arrival_time, economy_price, business_price, total_seats, available_seats, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "scheduled")');
        $insertSeat = $pdoRoot->prepare('INSERT INTO seats (flight_id, seat_number, seat_class, status) VALUES (?, ?, ?, "available")');

        foreach ($flights as $f) {
            [$code, $airline, $aircraft, $dep, $arr, $depTime, $arrTime, $ecoPrice, $busPrice] = $f;
            $acId = $aircraftId($aircraft);
            $ac = $pdoRoot->query("SELECT * FROM aircrafts WHERE id = {$acId}")->fetch();
            $totalSeats = (int)$ac['economy_seats'] + (int)$ac['business_seats'];

            $insertFlight->execute([$code, $airlineId($airline), $acId, $airportId($dep), $airportId($arr), $depTime, $arrTime, $ecoPrice, $busPrice, $totalSeats, $totalSeats]);
            $flightId = (int)$pdoRoot->lastInsertId();

            for ($i = 1; $i <= (int)$ac['business_seats']; $i++) {
                $insertSeat->execute([$flightId, 'B' . str_pad((string)$i, 2, '0', STR_PAD_LEFT), 'business']);
            }
            for ($i = 1; $i <= (int)$ac['economy_seats']; $i++) {
                $insertSeat->execute([$flightId, 'E' . str_pad((string)$i, 2, '0', STR_PAD_LEFT), 'economy']);
            }
        }
    }

    echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Cài đặt SkyTicket</title><style>body{font-family:Arial;background:#f4f7fb;padding:40px} .box{max-width:780px;margin:auto;background:#fff;padding:30px;border-radius:20px;box-shadow:0 10px 30px #0001} a{color:#0b72e7;font-weight:bold}</style></head><body><div class="box">';
    echo '<h1>✅ Cài đặt SkyTicket thành công</h1>';
    echo '<p>Database đã được tạo và dữ liệu mẫu đã được thêm.</p>';
    echo '<p><strong>Admin:</strong> admin@skyticket.vn / 123456</p>';
    echo '<p><strong>Khách hàng mẫu:</strong> user@demo.vn / 123456</p>';
    echo '<p><a href="index.php">Vào website</a></p>';
    echo '<p style="color:#c92a2a"><strong>Lưu ý:</strong> Sau khi cài đặt xong, nên xóa hoặc đổi tên file <code>install.php</code>.</p>';
    echo '</div></body></html>';
} catch (Throwable $e) {
    echo '<pre style="white-space:pre-wrap;color:#c92a2a">Lỗi cài đặt: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
}
