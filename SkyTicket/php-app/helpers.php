<?php
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    if (BASE_URL === '') {
        return $path === '' ? 'index.php' : $path;
    }
    return rtrim(BASE_URL, '/') . '/' . $path;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function money($amount): string
{
    return number_format((float)$amount, 0, ',', '.') . 'đ';
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user && $user['role'] === 'admin';
}

function require_login(): void
{
    if (!current_user()) {
        flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        flash('danger', 'Bạn không có quyền truy cập trang quản trị.');
        redirect('index.php');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function generate_code(string $prefix = 'SKY'): string
{
    return $prefix . strtoupper(bin2hex(random_bytes(4))) . date('His');
}

function get_airports(): array
{
    return db()->query('SELECT * FROM airports ORDER BY city, airport_code')->fetchAll();
}

function get_airlines(): array
{
    return db()->query('SELECT * FROM airlines WHERE status = "active" ORDER BY airline_name')->fetchAll();
}

function flight_detail(int $flightId): ?array
{
    $sql = "SELECT f.*, al.airline_name, al.airline_code,
                   dep.airport_code AS dep_code, dep.airport_name AS dep_name, dep.city AS dep_city,
                   arr.airport_code AS arr_code, arr.airport_name AS arr_name, arr.city AS arr_city,
                   ac.aircraft_name, ac.aircraft_code
            FROM flights f
            JOIN airlines al ON al.id = f.airline_id
            JOIN airports dep ON dep.id = f.departure_airport_id
            JOIN airports arr ON arr.id = f.arrival_airport_id
            JOIN aircrafts ac ON ac.id = f.aircraft_id
            WHERE f.id = ?";
    $stmt = db()->prepare($sql);
    $stmt->execute([$flightId]);
    $flight = $stmt->fetch();
    return $flight ?: null;
}

function status_label(string $status): string
{
    $map = [
        'scheduled' => 'Sắp khởi hành',
        'flying' => 'Đang bay',
        'completed' => 'Đã hoàn tất',
        'cancelled' => 'Đã hủy',
        'delayed' => 'Hoãn chuyến',
        'pending' => 'Chờ xử lý',
        'confirmed' => 'Đã xác nhận',
        'paid' => 'Đã thanh toán',
        'unpaid' => 'Chưa thanh toán',
        'failed' => 'Thất bại',
        'valid' => 'Còn hiệu lực',
        'used' => 'Đã sử dụng',
        'active' => 'Hoạt động',
        'locked' => 'Đã khóa',
        'inactive' => 'Ngừng hoạt động',
        'maintenance' => 'Bảo trì',
    ];

    return $map[$status] ?? $status;
}

function call_java_calculate(array $payload): ?array
{
    if (!function_exists('curl_init')) {
        return null;
    }

    $ch = curl_init(rtrim(JAVA_API_URL, '/') . '/api/bookings/calculate');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 2,
    ]);

    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response && $code >= 200 && $code < 300) {
        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : null;
    }

    return null;
}

function calculate_booking_amount(int $flightId, string $ticketClass, int $passengerCount, string $promoCode = ''): array
{
    $javaResult = call_java_calculate([
        'flightId' => $flightId,
        'ticketClass' => $ticketClass,
        'passengerCount' => $passengerCount,
        'promoCode' => $promoCode,
    ]);

    if ($javaResult && isset($javaResult['totalAmount'])) {
        return [
            'source' => 'Java API',
            'baseAmount' => (float)$javaResult['baseAmount'],
            'taxAmount' => (float)$javaResult['taxAmount'],
            'serviceFee' => (float)$javaResult['serviceFee'],
            'discountAmount' => (float)$javaResult['discountAmount'],
            'totalAmount' => (float)$javaResult['totalAmount'],
        ];
    }

    $stmt = db()->prepare('SELECT economy_price, business_price FROM flights WHERE id = ?');
    $stmt->execute([$flightId]);
    $flight = $stmt->fetch();
    if (!$flight) {
        throw new RuntimeException('Không tìm thấy chuyến bay.');
    }

    $price = $ticketClass === 'business' ? (float)$flight['business_price'] : (float)$flight['economy_price'];
    $baseAmount = $price * $passengerCount;
    $taxAmount = $baseAmount * 0.08;
    $serviceFee = 50000 * $passengerCount;
    $discountAmount = 0;

    if ($promoCode !== '') {
        $stmt = db()->prepare('SELECT * FROM promotions WHERE promo_code = ? AND status = "active" AND start_date <= CURDATE() AND end_date >= CURDATE() AND (usage_limit = 0 OR usage_count < usage_limit)');
        $stmt->execute([$promoCode]);
        $promo = $stmt->fetch();
        if ($promo) {
            $discountAmount = $baseAmount * ((int)$promo['discount_percent'] / 100);
        }
    }

    $totalAmount = max(0, $baseAmount + $taxAmount + $serviceFee - $discountAmount);

    return [
        'source' => 'PHP fallback',
        'baseAmount' => $baseAmount,
        'taxAmount' => $taxAmount,
        'serviceFee' => $serviceFee,
        'discountAmount' => $discountAmount,
        'totalAmount' => $totalAmount,
    ];
}

function create_tickets_for_booking(int $bookingId): void
{
    $stmt = db()->prepare('SELECT p.*, b.flight_id, b.booking_code FROM passengers p JOIN bookings b ON b.id = p.booking_id WHERE p.booking_id = ?');
    $stmt->execute([$bookingId]);
    $passengers = $stmt->fetchAll();

    foreach ($passengers as $passenger) {
        $exists = db()->prepare('SELECT id FROM tickets WHERE passenger_id = ? LIMIT 1');
        $exists->execute([$passenger['id']]);
        if ($exists->fetch()) {
            continue;
        }

        $ticketCode = generate_code('TKT');
        $insert = db()->prepare('INSERT INTO tickets (ticket_code, booking_id, passenger_id, flight_id, seat_id, status) VALUES (?, ?, ?, ?, ?, "valid")');
        $insert->execute([$ticketCode, $bookingId, $passenger['id'], $passenger['flight_id'], $passenger['seat_id']]);
    }
}
