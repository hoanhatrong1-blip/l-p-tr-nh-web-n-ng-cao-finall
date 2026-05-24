<?php
require_once __DIR__ . '/helpers.php';

$booking = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['booking_code'] ?? ''));
    if ($code === '') {
        flash('danger', 'Vui lòng nhập mã đặt chỗ.');
    } else {
        $stmt = db()->prepare('SELECT * FROM bookings WHERE booking_code = ? LIMIT 1');
        $stmt->execute([$code]);
        $booking = $stmt->fetch();
        if (!$booking) {
            flash('danger', 'Không tìm thấy mã đặt chỗ.');
        } elseif ($booking['payment_status'] === 'paid') {
            redirect('ticket.php?code=' . urlencode($code));
        } else {
            flash('warning', 'Đơn tìm thấy nhưng chưa thanh toán.');
            redirect('payment.php?booking_id=' . (int)$booking['id']);
        }
    }
}

$pageTitle = 'Tra cứu vé - SkyTicket';
require_once __DIR__ . '/partials/header.php';
?>

<section class="page-hero">
    <div class="page-title">
        <h1>Tra cứu vé</h1>
        <p>Nhập mã đặt chỗ để xem trạng thái vé và vé điện tử.</p>
    </div>
</section>

<main class="auth-page">
    <form class="auth-card" method="post">
        <h1>Nhập mã đặt chỗ</h1>
        <div class="form-grid one">
            <div class="form-group">
                <label>Mã đặt chỗ</label>
                <input name="booking_code" placeholder="VD: BKABCD1234" required>
            </div>
            <button class="btn" type="submit">Tra cứu</button>
        </div>
    </form>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
