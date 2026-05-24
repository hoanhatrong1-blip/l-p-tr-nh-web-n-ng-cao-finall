<?php
require_once __DIR__ . '/helpers.php';
$code = strtoupper(trim($_GET['code'] ?? ''));
if ($code === '') {
    flash('warning', 'Vui lòng nhập mã đặt chỗ để xem vé.');
    redirect('lookup.php');
}

$sql = "SELECT b.*, u.full_name AS customer_name, u.email AS customer_email,
               f.flight_code, f.departure_time, f.arrival_time,
               al.airline_name,
               dep.airport_code AS dep_code, dep.airport_name AS dep_name, dep.city AS dep_city,
               arr.airport_code AS arr_code, arr.airport_name AS arr_name, arr.city AS arr_city
        FROM bookings b
        JOIN users u ON u.id = b.user_id
        JOIN flights f ON f.id = b.flight_id
        JOIN airlines al ON al.id = f.airline_id
        JOIN airports dep ON dep.id = f.departure_airport_id
        JOIN airports arr ON arr.id = f.arrival_airport_id
        WHERE b.booking_code = ?";
$stmt = db()->prepare($sql);
$stmt->execute([$code]);
$booking = $stmt->fetch();

if (!$booking) {
    flash('danger', 'Không tìm thấy mã đặt chỗ.');
    redirect('lookup.php');
}

if ($booking['payment_status'] !== 'paid') {
    flash('warning', 'Đơn này chưa thanh toán nên chưa có vé điện tử.');
    redirect('payment.php?booking_id=' . (int)$booking['id']);
}

$stmt = db()->prepare("SELECT t.*, p.full_name, p.identity_number, p.email, p.phone, s.seat_number
                       FROM tickets t
                       JOIN passengers p ON p.id = t.passenger_id
                       JOIN seats s ON s.id = t.seat_id
                       WHERE t.booking_id = ?
                       ORDER BY t.id");
$stmt->execute([$booking['id']]);
$tickets = $stmt->fetchAll();

$pageTitle = 'Vé điện tử ' . $booking['booking_code'];
require_once __DIR__ . '/partials/header.php';
?>

<section class="page-hero">
    <div class="page-title">
        <h1>Vé điện tử</h1>
        <p>Mã đặt chỗ: <strong><?= e($booking['booking_code']) ?></strong></p>
    </div>
</section>

<main class="section">
    <div class="container">
        <?php foreach ($tickets as $ticket): ?>
            <article class="ticket">
                <div class="ticket-head">
                    <div>
                        <h2 class="mb-0"><?= e($booking['dep_code']) ?> → <?= e($booking['arr_code']) ?></h2>
                        <p class="mb-0"><?= e($booking['airline_name']) ?> · <?= e($booking['flight_code']) ?></p>
                    </div>
                    <div class="text-right">
                        <strong><?= e($ticket['ticket_code']) ?></strong>
                        <p class="mb-0">Ghế <?= e($ticket['seat_number']) ?></p>
                    </div>
                </div>
                <div class="ticket-body">
                    <div class="info-grid">
                        <div class="info-item"><span>Hành khách</span><strong><?= e($ticket['full_name']) ?></strong></div>
                        <div class="info-item"><span>CCCD/Hộ chiếu</span><strong><?= e($ticket['identity_number']) ?></strong></div>
                        <div class="info-item"><span>Khởi hành</span><strong><?= e(date('d/m/Y H:i', strtotime($booking['departure_time']))) ?></strong></div>
                        <div class="info-item"><span>Đến nơi</span><strong><?= e(date('d/m/Y H:i', strtotime($booking['arrival_time']))) ?></strong></div>
                        <div class="info-item"><span>Sân bay đi</span><strong><?= e($booking['dep_name']) ?> - <?= e($booking['dep_city']) ?></strong></div>
                        <div class="info-item"><span>Sân bay đến</span><strong><?= e($booking['arr_name']) ?> - <?= e($booking['arr_city']) ?></strong></div>
                        <div class="info-item"><span>Hạng vé</span><strong><?= $booking['ticket_class'] === 'business' ? 'Thương gia' : 'Phổ thông' ?></strong></div>
                        <div class="info-item"><span>Trạng thái vé</span><strong><?= e(status_label($ticket['status'])) ?></strong></div>
                    </div>
                    <div>
                        <div class="qr-mock" title="QR mô phỏng"></div>
                        <p class="text-muted">  QR mô phỏng </p>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>

        <div class="actions">
            <a class="btn" href="<?= url('history.php') ?>">Vé của tôi</a>
            <a class="btn btn-muted" href="<?= url('lookup.php') ?>">Tra cứu vé khác</a>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
