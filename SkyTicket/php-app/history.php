<?php
require_once __DIR__ . '/helpers.php';
require_login();

$sql = "SELECT b.*, f.flight_code, f.departure_time,
               al.airline_name,
               dep.airport_code AS dep_code, dep.city AS dep_city,
               arr.airport_code AS arr_code, arr.city AS arr_city
        FROM bookings b
        JOIN flights f ON f.id = b.flight_id
        JOIN airlines al ON al.id = f.airline_id
        JOIN airports dep ON dep.id = f.departure_airport_id
        JOIN airports arr ON arr.id = f.arrival_airport_id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute([current_user()['id']]);
$bookings = $stmt->fetchAll();

$pageTitle = 'Vé của tôi - SkyTicket';
require_once __DIR__ . '/partials/header.php';
?>

<section class="page-hero">
    <div class="page-title">
        <h1>Vé của tôi</h1>
        <p>Xem lịch sử đặt vé, thanh toán, hủy vé hoặc mở vé điện tử.</p>
    </div>
</section>

<main class="section">
    <div class="container">
        <?php if (!$bookings): ?>
            <div class="panel">
                <h3>Bạn chưa có đơn đặt vé</h3>
                <p class="text-muted">Hãy tìm chuyến bay và đặt vé đầu tiên.</p>
                <a class="btn" href="<?= url('flights.php') ?>">Tìm chuyến bay</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Mã đặt chỗ</th>
                            <th>Chuyến bay</th>
                            <th>Hành trình</th>
                            <th>Ngày bay</th>
                            <th>Tổng tiền</th>
                            <th>Thanh toán</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td><strong><?= e($b['booking_code']) ?></strong></td>
                            <td><?= e($b['airline_name']) ?><br><span class="text-muted"><?= e($b['flight_code']) ?></span></td>
                            <td><?= e($b['dep_code']) ?> → <?= e($b['arr_code']) ?></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($b['departure_time']))) ?></td>
                            <td><?= money($b['total_amount']) ?></td>
                            <td><span class="status <?= e($b['payment_status']) ?>"><?= e(status_label($b['payment_status'])) ?></span></td>
                            <td><span class="status <?= e($b['booking_status']) ?>"><?= e(status_label($b['booking_status'])) ?></span></td>
                            <td>
                                <div class="actions">
                                    <?php if ($b['payment_status'] === 'paid'): ?>
                                        <a class="btn btn-small" href="<?= url('ticket.php?code=' . urlencode($b['booking_code'])) ?>">Vé</a>
                                    <?php elseif ($b['booking_status'] !== 'cancelled'): ?>
                                        <a class="btn btn-small" href="<?= url('payment.php?booking_id=' . (int)$b['id']) ?>">Thanh toán</a>
                                    <?php endif; ?>
                                    <?php if ($b['booking_status'] !== 'cancelled' && strtotime($b['departure_time']) > time()): ?>
                                        <form method="post" action="<?= url('cancel_booking.php') ?>" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn này?');">
                                            <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                            <button class="btn btn-danger btn-small" type="submit">Hủy</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
