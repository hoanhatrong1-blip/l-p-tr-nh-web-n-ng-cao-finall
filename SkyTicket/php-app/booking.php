<?php
require_once __DIR__ . '/helpers.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flightId = (int)($_POST['flight_id'] ?? 0);
    $passengerCount = max(1, min(6, (int)($_POST['passenger_count'] ?? 1)));
    $ticketClass = ($_POST['ticket_class'] ?? 'economy') === 'business' ? 'business' : 'economy';
    $promoCode = strtoupper(trim($_POST['promo_code'] ?? ''));
    $seatIds = array_values(array_unique(array_map('intval', $_POST['seat_ids'] ?? [])));
    $names = $_POST['passenger_name'] ?? [];
    $birthdays = $_POST['passenger_dob'] ?? [];
    $genders = $_POST['passenger_gender'] ?? [];
    $ids = $_POST['passenger_identity'] ?? [];
    $nationalities = $_POST['passenger_nationality'] ?? [];
    $phones = $_POST['passenger_phone'] ?? [];
    $emails = $_POST['passenger_email'] ?? [];

    try {
        $flight = flight_detail($flightId);
        if (!$flight) {
            throw new RuntimeException('Không tìm thấy chuyến bay.');
        }
        if (!in_array($flight['status'], ['scheduled', 'delayed'], true) || strtotime($flight['departure_time']) <= time()) {
            throw new RuntimeException('Chuyến bay không còn khả dụng để đặt vé.');
        }
        if (count($seatIds) !== $passengerCount) {
            throw new RuntimeException('Bạn cần chọn đúng ' . $passengerCount . ' ghế.');
        }
        for ($i = 0; $i < $passengerCount; $i++) {
            if (trim($names[$i] ?? '') === '') {
                throw new RuntimeException('Vui lòng nhập họ tên cho hành khách số ' . ($i + 1) . '.');
            }
        }

        $amount = calculate_booking_amount($flightId, $ticketClass, $passengerCount, $promoCode);
        $pdo = db();
        $pdo->beginTransaction();

        $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
        $seatStmt = $pdo->prepare("SELECT * FROM seats WHERE id IN ({$placeholders}) AND flight_id = ? FOR UPDATE");
        $seatStmt->execute([...$seatIds, $flightId]);
        $selectedSeats = $seatStmt->fetchAll();

        if (count($selectedSeats) !== $passengerCount) {
            throw new RuntimeException('Danh sách ghế không hợp lệ.');
        }

        $seatMap = [];
        foreach ($selectedSeats as $seat) {
            if ($seat['status'] !== 'available' || $seat['seat_class'] !== $ticketClass) {
                throw new RuntimeException('Một hoặc nhiều ghế đã được đặt hoặc không đúng hạng vé.');
            }
            $seatMap[(int)$seat['id']] = $seat;
        }

        $bookingCode = generate_code('BK');
        $insertBooking = $pdo->prepare('INSERT INTO bookings (booking_code, user_id, flight_id, passenger_count, ticket_class, promo_code, base_amount, tax_amount, service_fee, discount_amount, total_amount, payment_status, booking_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "unpaid", "pending")');
        $insertBooking->execute([
            $bookingCode,
            current_user()['id'],
            $flightId,
            $passengerCount,
            $ticketClass,
            $promoCode ?: null,
            $amount['baseAmount'],
            $amount['taxAmount'],
            $amount['serviceFee'],
            $amount['discountAmount'],
            $amount['totalAmount'],
        ]);
        $bookingId = (int)$pdo->lastInsertId();

        $updateSeats = $pdo->prepare("UPDATE seats SET status = 'booked' WHERE id IN ({$placeholders})");
        $updateSeats->execute($seatIds);

        $updateFlight = $pdo->prepare('UPDATE flights SET available_seats = available_seats - ? WHERE id = ? AND available_seats >= ?');
        $updateFlight->execute([$passengerCount, $flightId, $passengerCount]);
        if ($updateFlight->rowCount() !== 1) {
            throw new RuntimeException('Số ghế còn lại không đủ.');
        }

        $insertPassenger = $pdo->prepare('INSERT INTO passengers (booking_id, full_name, date_of_birth, gender, identity_number, nationality, phone, email, seat_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($seatIds as $i => $seatId) {
            $insertPassenger->execute([
                $bookingId,
                trim($names[$i] ?? ''),
                $birthdays[$i] ?: null,
                in_array($genders[$i] ?? '', ['male','female','other'], true) ? $genders[$i] : 'other',
                trim($ids[$i] ?? ''),
                trim($nationalities[$i] ?? 'Vietnam') ?: 'Vietnam',
                trim($phones[$i] ?? ''),
                trim($emails[$i] ?? ''),
                $seatId,
            ]);
        }

        $pdo->commit();
        flash('success', 'Tạo đơn đặt vé thành công. Vui lòng thanh toán để nhận vé điện tử.');
        redirect('payment.php?booking_id=' . $bookingId);
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('danger', $e->getMessage());
        redirect('booking.php?flight_id=' . $flightId . '&passengers=' . $passengerCount . '&ticket_class=' . $ticketClass);
    }
}

$flightId = (int)($_GET['flight_id'] ?? 0);
$passengerCount = max(1, min(6, (int)($_GET['passengers'] ?? 1)));
$ticketClass = ($_GET['ticket_class'] ?? 'economy') === 'business' ? 'business' : 'economy';
$flight = $flightId ? flight_detail($flightId) : null;

if (!$flight) {
    flash('danger', 'Không tìm thấy chuyến bay.');
    redirect('flights.php');
}

$stmt = db()->prepare('SELECT * FROM seats WHERE flight_id = ? AND seat_class = ? ORDER BY seat_number');
$stmt->execute([$flightId, $ticketClass]);
$seats = $stmt->fetchAll();

$amount = calculate_booking_amount($flightId, $ticketClass, $passengerCount, '');
$pageTitle = 'Đặt vé chuyến ' . $flight['flight_code'];
require_once __DIR__ . '/partials/header.php';
?>

<section class="page-hero">
    <div class="page-title">
        <h1>Đặt vé chuyến <?= e($flight['flight_code']) ?></h1>
        <p><?= e($flight['dep_city']) ?> → <?= e($flight['arr_city']) ?> · <?= e(date('d/m/Y H:i', strtotime($flight['departure_time']))) ?></p>
    </div>
</section>

<main class="section">
    <form class="container detail-grid" method="post">
        <input type="hidden" name="flight_id" value="<?= (int)$flightId ?>">
        <input type="hidden" name="passenger_count" value="<?= (int)$passengerCount ?>" data-seat-limit>
        <input type="hidden" name="ticket_class" value="<?= e($ticketClass) ?>">

        <section class="panel">
            <h2>1. Chọn ghế</h2>
            <p class="text-muted">Hạng vé: <strong><?= $ticketClass === 'business' ? 'Thương gia' : 'Phổ thông' ?></strong>. <span data-seat-counter></span></p>
            <div class="seat-grid">
                <?php foreach ($seats as $seat): ?>
                    <label class="seat <?= $seat['status'] !== 'available' ? 'unavailable' : '' ?>">
                        <input type="checkbox" name="seat_ids[]" value="<?= (int)$seat['id'] ?>" <?= $seat['status'] !== 'available' ? 'disabled' : '' ?>>
                        <span><?= e($seat['seat_number']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <h2 class="mt-3">2. Thông tin hành khách</h2>
            <?php for ($i = 0; $i < $passengerCount; $i++): ?>
                <div class="passenger-box">
                    <h3>Hành khách <?= $i + 1 ?></h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Họ tên</label>
                            <input name="passenger_name[]" required>
                        </div>
                        <div class="form-group">
                            <label>Ngày sinh</label>
                            <input type="date" name="passenger_dob[]">
                        </div>
                        <div class="form-group">
                            <label>Giới tính</label>
                            <select name="passenger_gender[]">
                                <option value="male">Nam</option>
                                <option value="female">Nữ</option>
                                <option value="other">Khác</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>CCCD / Hộ chiếu</label>
                            <input name="passenger_identity[]">
                        </div>
                        <div class="form-group">
                            <label>Quốc tịch</label>
                            <input name="passenger_nationality[]" value="Vietnam">
                        </div>
                        <div class="form-group">
                            <label>Số điện thoại</label>
                            <input name="passenger_phone[]" value="<?= e(current_user()['phone'] ?? '') ?>">
                        </div>
                        <div class="form-group full">
                            <label>Email nhận vé</label>
                            <input type="email" name="passenger_email[]" value="<?= e(current_user()['email'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            <?php endfor; ?>
        </section>

        <aside class="panel">
            <h2>Tóm tắt đơn</h2>
            <div class="summary-list">
                <div class="summary-row"><span>Hãng bay</span><strong><?= e($flight['airline_name']) ?></strong></div>
                <div class="summary-row"><span>Hành trình</span><strong><?= e($flight['dep_code']) ?> → <?= e($flight['arr_code']) ?></strong></div>
                <div class="summary-row"><span>Ngày giờ</span><strong><?= e(date('d/m/Y H:i', strtotime($flight['departure_time']))) ?></strong></div>
                <div class="summary-row"><span>Số khách</span><strong><?= (int)$passengerCount ?></strong></div>
                <div class="summary-row"><span>Giá tạm tính</span><strong><?= money($amount['baseAmount']) ?></strong></div>
                <div class="summary-row"><span>Thuế dự kiến</span><strong><?= money($amount['taxAmount']) ?></strong></div>
                <div class="summary-row"><span>Phí dịch vụ</span><strong><?= money($amount['serviceFee']) ?></strong></div>
            </div>
            <div class="form-group mt-3">
                <label>Mã khuyến mãi</label>
                <input name="promo_code" placeholder="VD: SKY2026">
            </div>
            <button class="btn btn-accent mt-3" style="width:100%" type="submit">Tiếp tục thanh toán</button>
            <p class="text-muted">Hệ thống sẽ tính lại tổng tiền sau khi áp dụng mã giảm giá.</p>
        </aside>
    </form>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
