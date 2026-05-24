<?php
require_once __DIR__ . '/helpers.php';
$id = (int)($_GET['id'] ?? 0);
$ticketClass = ($_GET['ticket_class'] ?? 'economy') === 'business' ? 'business' : 'economy';
$flight = $id ? flight_detail($id) : null;
if (!$flight) {
    flash('danger', 'Không tìm thấy chuyến bay.');
    redirect('flights.php');
}
$duration = (new DateTime($flight['departure_time']))->diff(new DateTime($flight['arrival_time']));
$durationText = $duration->h . 'h ' . $duration->i . 'm';
$price = $ticketClass === 'business' ? $flight['business_price'] : $flight['economy_price'];
$pageTitle = 'Chi tiết chuyến bay ' . $flight['flight_code'];
require_once __DIR__ . '/partials/header.php';
?>

<section class="page-hero">
    <div class="page-title">
        <h1><?= e($flight['dep_city']) ?> → <?= e($flight['arr_city']) ?></h1>
        <p><?= e($flight['airline_name']) ?> · Mã chuyến <?= e($flight['flight_code']) ?> · <?= e(date('d/m/Y', strtotime($flight['departure_time']))) ?></p>
    </div>
</section>

<main class="section">
    <div class="container detail-grid">
        <section class="panel">
            <h2>Thông tin chuyến bay</h2>
            <div class="info-grid">
                <div class="info-item"><span>Điểm đi</span><strong><?= e($flight['dep_city']) ?> - <?= e($flight['dep_name']) ?> (<?= e($flight['dep_code']) ?>)</strong></div>
                <div class="info-item"><span>Điểm đến</span><strong><?= e($flight['arr_city']) ?> - <?= e($flight['arr_name']) ?> (<?= e($flight['arr_code']) ?>)</strong></div>
                <div class="info-item"><span>Giờ khởi hành</span><strong><?= e(date('d/m/Y H:i', strtotime($flight['departure_time']))) ?></strong></div>
                <div class="info-item"><span>Giờ đến</span><strong><?= e(date('d/m/Y H:i', strtotime($flight['arrival_time']))) ?></strong></div>
                <div class="info-item"><span>Thời gian bay</span><strong><?= e($durationText) ?></strong></div>
                <div class="info-item"><span>Máy bay</span><strong><?= e($flight['aircraft_name']) ?> - <?= e($flight['aircraft_code']) ?></strong></div>
                <div class="info-item"><span>Ghế còn lại</span><strong><?= (int)$flight['available_seats'] ?> / <?= (int)$flight['total_seats'] ?></strong></div>
                <div class="info-item"><span>Trạng thái</span><strong><?= e(status_label($flight['status'])) ?></strong></div>
            </div>

            <h2 class="mt-3">Chính sách vé</h2>
            <div class="cards">
                <div class="card"><h3>Hành lý</h3><p>Phổ thông: 7kg xách tay. Thương gia: 12kg xách tay và ưu tiên làm thủ tục.</p></div>
                <div class="card"><h3>Hủy vé</h3><p>Có thể hủy trước giờ khởi hành nếu vé chưa sử dụng. Đây là chính sách mô phỏng cho đồ án.</p></div>
                <div class="card"><h3>Thanh toán</h3><p>Hệ thống sử dụng thanh toán giả lập để phục vụ demo và báo cáo môn học.</p></div>
            </div>
        </section>

        <aside class="panel">
            <h2>Giá vé</h2>
            <div class="summary-list">
                <div class="summary-row"><span>Phổ thông</span><strong><?= money($flight['economy_price']) ?></strong></div>
                <div class="summary-row"><span>Thương gia</span><strong><?= money($flight['business_price']) ?></strong></div>
                <div class="summary-row"><span>Đang chọn</span><strong><?= $ticketClass === 'business' ? 'Thương gia' : 'Phổ thông' ?></strong></div>
                <div class="summary-row"><span>Giá mỗi khách</span><strong><?= money($price) ?></strong></div>
            </div>
            <a class="btn btn-accent mt-3" style="width:100%" href="<?= url('booking.php?flight_id=' . (int)$flight['id'] . '&passengers=1&ticket_class=' . $ticketClass) ?>">Đặt chuyến bay này</a>
        </aside>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
