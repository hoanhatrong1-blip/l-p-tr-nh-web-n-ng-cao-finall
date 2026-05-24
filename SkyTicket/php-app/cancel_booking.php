<?php
require_once __DIR__ . '/helpers.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('history.php');
}

$bookingId = (int)($_POST['booking_id'] ?? 0);
try {
    $pdo = db();
    $pdo->beginTransaction();

    $sql = "SELECT b.*, f.departure_time FROM bookings b JOIN flights f ON f.id = b.flight_id WHERE b.id = ? FOR UPDATE";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();

    if (!$booking || ($booking['user_id'] != current_user()['id'] && !is_admin())) {
        throw new RuntimeException('Không tìm thấy đơn hoặc bạn không có quyền hủy.');
    }
    if ($booking['booking_status'] === 'cancelled') {
        throw new RuntimeException('Đơn này đã được hủy trước đó.');
    }
    if (strtotime($booking['departure_time']) <= time()) {
        throw new RuntimeException('Không thể hủy vé sau giờ khởi hành.');
    }

    $seatStmt = $pdo->prepare('SELECT seat_id FROM passengers WHERE booking_id = ?');
    $seatStmt->execute([$bookingId]);
    $seatIds = array_filter(array_map('intval', array_column($seatStmt->fetchAll(), 'seat_id')));

    if ($seatIds) {
        $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
        $pdo->prepare("UPDATE seats SET status = 'available' WHERE id IN ({$placeholders})")->execute($seatIds);
        $pdo->prepare('UPDATE flights SET available_seats = available_seats + ? WHERE id = ?')->execute([count($seatIds), $booking['flight_id']]);
    }

    $pdo->prepare('UPDATE tickets SET status = "cancelled" WHERE booking_id = ?')->execute([$bookingId]);
    $pdo->prepare('UPDATE bookings SET booking_status = "cancelled" WHERE id = ?')->execute([$bookingId]);

    $pdo->commit();
    flash('success', 'Đã hủy đơn đặt vé.');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('danger', $e->getMessage());
}

redirect(is_admin() ? 'admin/bookings.php' : 'history.php');
