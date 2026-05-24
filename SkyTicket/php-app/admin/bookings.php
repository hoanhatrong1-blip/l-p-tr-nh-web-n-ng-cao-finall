<?php
require_once __DIR__ . '/_admin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'mark_paid') {
            $pdo = db();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
            $stmt->execute([$bookingId]);
            $booking = $stmt->fetch();
            if (!$booking) throw new RuntimeException('Không tìm thấy đơn.');
            if ($booking['booking_status'] === 'cancelled') throw new RuntimeException('Đơn đã hủy.');
            if ($booking['payment_status'] !== 'paid') {
                $pdo->prepare('INSERT INTO payments (booking_id, payment_method, amount, payment_status, paid_at, transaction_code) VALUES (?, "counter", ?, "success", NOW(), ?)')->execute([$bookingId, $booking['total_amount'], generate_code('PAY')]);
                $pdo->prepare('UPDATE bookings SET payment_status="paid", booking_status="confirmed" WHERE id=?')->execute([$bookingId]);
                create_tickets_for_booking($bookingId);
            }
            $pdo->commit();
            flash('success', 'Đã xác nhận thanh toán và tạo vé.');
        } elseif ($action === 'complete') {
            db()->prepare('UPDATE bookings SET booking_status="completed" WHERE id = ? AND payment_status="paid"')->execute([$bookingId]);
            flash('success', 'Đã chuyển đơn sang hoàn tất.');
        }
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        flash('danger', 'Lỗi: ' . $e->getMessage());
    }
    header('Location: bookings.php'); exit;
}

$status = $_GET['status'] ?? '';
$params = [];
$where = '1=1';
if ($status !== '' && in_array($status, ['pending','confirmed','cancelled','completed'], true)) {
    $where = 'b.booking_status = ?';
    $params[] = $status;
}
$sql = "SELECT b.*, u.full_name, u.email, f.flight_code, f.departure_time,
               dep.airport_code AS dep_code, arr.airport_code AS arr_code
        FROM bookings b
        JOIN users u ON u.id = b.user_id
        JOIN flights f ON f.id = b.flight_id
        JOIN airports dep ON dep.id = f.departure_airport_id
        JOIN airports arr ON arr.id = f.arrival_airport_id
        WHERE {$where}
        ORDER BY b.created_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
admin_header('Quản lý đơn đặt vé', 'bookings');
?>
<div class="admin-top"><div><h1>Quản lý đơn đặt vé</h1><p class="text-muted">Xem, xác nhận thanh toán, hủy hoặc hoàn tất đơn.</p></div></div>
<form class="panel form-grid three" method="get">
    <div class="form-group"><label>Lọc trạng thái</label><select name="status"><option value="">Tất cả</option><option value="pending" <?= $status==='pending'?'selected':'' ?>>Chờ xử lý</option><option value="confirmed" <?= $status==='confirmed'?'selected':'' ?>>Đã xác nhận</option><option value="cancelled" <?= $status==='cancelled'?'selected':'' ?>>Đã hủy</option><option value="completed" <?= $status==='completed'?'selected':'' ?>>Hoàn tất</option></select></div>
    <div class="form-group" style="justify-content:end"><button class="btn">Lọc</button></div>
</form>
<div class="table-wrap mt-3"><table><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Chuyến</th><th>Ngày bay</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($items as $b): ?><tr>
<td><strong><?= e($b['booking_code']) ?></strong></td><td><?= e($b['full_name']) ?><br><span class="text-muted"><?= e($b['email']) ?></span></td><td><?= e($b['flight_code']) ?><br><span class="text-muted"><?= e($b['dep_code']) ?> → <?= e($b['arr_code']) ?></span></td><td><?= e(date('d/m/Y H:i', strtotime($b['departure_time']))) ?></td><td><?= money($b['total_amount']) ?></td><td><span class="status <?= e($b['payment_status']) ?>"><?= e(status_label($b['payment_status'])) ?></span></td><td><span class="status <?= e($b['booking_status']) ?>"><?= e(status_label($b['booking_status'])) ?></span></td>
<td><div class="actions">
<?php if ($b['payment_status'] !== 'paid' && $b['booking_status'] !== 'cancelled'): ?><form method="post"><input type="hidden" name="action" value="mark_paid"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><button class="btn btn-small">Xác nhận TT</button></form><?php endif; ?>
<?php if ($b['payment_status'] === 'paid'): ?><a class="btn btn-muted btn-small" href="../ticket.php?code=<?= urlencode($b['booking_code']) ?>">Vé</a><?php endif; ?>
<?php if ($b['booking_status'] !== 'cancelled' && strtotime($b['departure_time']) > time()): ?><form method="post" action="../cancel_booking.php" onsubmit="return confirm('Hủy đơn này?');"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><button class="btn btn-danger btn-small">Hủy</button></form><?php endif; ?>
<?php if ($b['payment_status'] === 'paid' && $b['booking_status'] === 'confirmed'): ?><form method="post"><input type="hidden" name="action" value="complete"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><button class="btn btn-muted btn-small">Hoàn tất</button></form><?php endif; ?>
</div></td>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_footer(); ?>
