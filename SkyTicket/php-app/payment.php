<?php
require_once __DIR__ . '/helpers.php';
require_login();

$bookingId = (int)($_GET['booking_id'] ?? $_POST['booking_id'] ?? 0);

function load_booking(int $bookingId): ?array
{
    $sql = "SELECT b.*, u.full_name, u.email,
                   f.flight_code, f.departure_time, f.arrival_time,
                   al.airline_name,
                   dep.airport_code AS dep_code, dep.city AS dep_city,
                   arr.airport_code AS arr_code, arr.city AS arr_city
            FROM bookings b
            JOIN users u ON u.id = b.user_id
            JOIN flights f ON f.id = b.flight_id
            JOIN airlines al ON al.id = f.airline_id
            JOIN airports dep ON dep.id = f.departure_airport_id
            JOIN airports arr ON arr.id = f.arrival_airport_id
            WHERE b.id = ?";
    $stmt = db()->prepare($sql);
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();
    return $booking ?: null;
}

$booking = load_booking($bookingId);
if (!$booking) {
    flash('danger', 'Không tìm thấy đơn đặt vé.');
    redirect('history.php');
}
if ($booking['user_id'] != current_user()['id'] && !is_admin()) {
    flash('danger', 'Bạn không có quyền xem đơn này.');
    redirect('history.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = $_POST['payment_method'] ?? 'bank_card';
    if (!in_array($method, ['bank_card','e_wallet','counter'], true)) {
        $method = 'bank_card';
    }

    try {
        $pdo = db();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
        $stmt->execute([$bookingId]);
        $locked = $stmt->fetch();
        if (!$locked) {
            throw new RuntimeException('Không tìm thấy đơn đặt vé.');
        }
        if ($locked['booking_status'] === 'cancelled') {
            throw new RuntimeException('Đơn đã bị hủy, không thể thanh toán.');
        }
        if ($locked['payment_status'] !== 'paid') {
            $insertPayment = $pdo->prepare('INSERT INTO payments (booking_id, payment_method, amount, payment_status, paid_at, transaction_code) VALUES (?, ?, ?, "success", NOW(), ?)');
            $insertPayment->execute([$bookingId, $method, $locked['total_amount'], generate_code('PAY')]);

            $update = $pdo->prepare('UPDATE bookings SET payment_status = "paid", booking_status = "confirmed" WHERE id = ?');
            $update->execute([$bookingId]);

            if (!empty($locked['promo_code']) && (float)$locked['discount_amount'] > 0) {
                $promo = $pdo->prepare('UPDATE promotions SET usage_count = usage_count + 1 WHERE promo_code = ?');
                $promo->execute([$locked['promo_code']]);
            }

            create_tickets_for_booking($bookingId);
        }

        $pdo->commit();
        flash('success', 'Thanh toán thành công. Vé điện tử đã được tạo.');
        redirect('ticket.php?code=' . urlencode($locked['booking_code']));
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('danger', $e->getMessage());
        redirect('payment.php?booking_id=' . $bookingId);
    }
}

$stmt = db()->prepare('SELECT p.*, s.seat_number FROM passengers p LEFT JOIN seats s ON s.id = p.seat_id WHERE p.booking_id = ? ORDER BY p.id');
$stmt->execute([$bookingId]);
$passengers = $stmt->fetchAll();

$pageTitle = 'Thanh toán đơn ' . $booking['booking_code'];
require_once __DIR__ . '/partials/header.php';
?>

<section class="page-hero">
    <div class="page-title">
        <h1>Thanh toán đơn đặt vé</h1>
        <p>Mã đặt chỗ: <strong><?= e($booking['booking_code']) ?></strong></p>
    </div>
</section>

<main class="section">
    <div class="container detail-grid">
        <section class="panel">
            <h2>Thông tin hành trình</h2>
            <div class="info-grid">
                <div class="info-item"><span>Chuyến bay</span><strong><?= e($booking['flight_code']) ?> - <?= e($booking['airline_name']) ?></strong></div>
                <div class="info-item"><span>Hành trình</span><strong><?= e($booking['dep_city']) ?> (<?= e($booking['dep_code']) ?>) → <?= e($booking['arr_city']) ?> (<?= e($booking['arr_code']) ?>)</strong></div>
                <div class="info-item"><span>Khởi hành</span><strong><?= e(date('d/m/Y H:i', strtotime($booking['departure_time']))) ?></strong></div>
                <div class="info-item"><span>Hạng vé</span><strong><?= $booking['ticket_class'] === 'business' ? 'Thương gia' : 'Phổ thông' ?></strong></div>
            </div>

            <h2 class="mt-3">Hành khách</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Họ tên</th><th>Giấy tờ</th><th>Ghế</th><th>Email</th></tr></thead>
                    <tbody>
                    <?php foreach ($passengers as $p): ?>
                        <tr>
                            <td><?= e($p['full_name']) ?></td>
                            <td><?= e($p['identity_number']) ?></td>
                            <td><strong><?= e($p['seat_number']) ?></strong></td>
                            <td><?= e($p['email']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="panel">
            <h2>Chi phí</h2>
            <div class="summary-list">
                <div class="summary-row"><span>Tiền vé</span><strong><?= money($booking['base_amount']) ?></strong></div>
                <div class="summary-row"><span>Thuế</span><strong><?= money($booking['tax_amount']) ?></strong></div>
                <div class="summary-row"><span>Phí dịch vụ</span><strong><?= money($booking['service_fee']) ?></strong></div>
                <div class="summary-row"><span>Giảm giá</span><strong>-<?= money($booking['discount_amount']) ?></strong></div>
                <div class="summary-row"><span>Tổng tiền</span><strong class="price"><?= money($booking['total_amount']) ?></strong></div>
                <div class="summary-row"><span>Trạng thái</span><strong><?= e(status_label($booking['payment_status'])) ?></strong></div>
            </div>

            <?php if ($booking['payment_status'] === 'paid'): ?>
                <a class="btn mt-3" style="width:100%" href="<?= url('ticket.php?code=' . urlencode($booking['booking_code'])) ?>">Xem vé điện tử</a>
            <?php else: ?>
                <form method="post" class="mt-3">
                    <input type="hidden" name="booking_id" value="<?= (int)$bookingId ?>">
                    <div class="form-group">
                        <label>Phương thức thanh toán</label>
                        <select name="payment_method">
                            <option value="bank_card">Thẻ ngân hàng giả lập</option>
                            <option value="e_wallet">Ví điện tử giả lập</option>
                            <option value="counter">Thanh toán tại quầy</option>
                        </select>
                    </div>
                    <button class="btn btn-accent mt-2" style="width:100%" type="submit">Xác nhận thanh toán</button>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
