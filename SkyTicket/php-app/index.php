<?php
require_once __DIR__ . '/helpers.php';
$pageTitle = 'SkyTicket - Đặt vé máy bay trực tuyến';
$airports = [];
$promotions = [];
try {
    $airports = get_airports();
    $promotions = db()->query('SELECT * FROM promotions WHERE status = "active" ORDER BY discount_percent DESC LIMIT 3')->fetchAll();
} catch (Throwable $e) {
    flash('warning', 'Chưa kết nối database. Hãy chạy install.php trước.');
}
require_once __DIR__ . '/partials/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div>
            <div class="hero-badges">
                <span class="badge">✓ Đặt vé nhanh</span>
                <span class="badge">✓ Thanh toán giả lập</span>
                <span class="badge">✓ Vé điện tử</span>
            </div>
            <h1>Đặt vé máy bay dễ dàng cho mọi hành trình</h1>
            <p>Tìm chuyến bay, chọn ghế, nhập thông tin hành khách và nhận vé điện tử chỉ trong vài bước.</p>
            <a class="btn btn-accent" href="<?= url('flights.php') ?>">Khám phá chuyến bay</a>
        </div>

        <form class="search-panel" action="<?= url('flights.php') ?>" method="get">
            <h2>Tìm chuyến bay</h2>
            <div class="form-grid">
                <div class="form-group">
                    <label>Điểm đi</label>
                    <select name="from" required>
                        <option value="">Chọn sân bay</option>
                        <?php foreach ($airports as $airport): ?>
                            <option value="<?= e($airport['airport_code']) ?>"><?= e($airport['city']) ?> (<?= e($airport['airport_code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Điểm đến</label>
                    <select name="to" required>
                        <option value="">Chọn sân bay</option>
                        <?php foreach ($airports as $airport): ?>
                            <option value="<?= e($airport['airport_code']) ?>"><?= e($airport['city']) ?> (<?= e($airport['airport_code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Ngày khởi hành</label>
                    <input type="date" name="departure_date" value="2026-05-20" required>
                </div>
                <div class="form-group">
                    <label>Số hành khách</label>
                    <select name="passengers">
                        <?php for ($i = 1; $i <= 6; $i++): ?>
                            <option value="<?= $i ?>"><?= $i ?> hành khách</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group full">
                    <label>Hạng vé</label>
                    <select name="ticket_class">
                        <option value="economy">Phổ thông</option>
                        <option value="business">Thương gia</option>
                    </select>
                </div>
                <button class="btn btn-accent full" type="submit">Tìm chuyến bay phù hợp</button>
            </div>
        </form>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-title">
            <div>
                <h2>Vì sao chọn SkyTicket?</h2>
                <p>Giao diện sạch đẹp, thao tác rõ ràng, chức năng đủ cho một website bán vé máy bay.</p>
            </div>
        </div>
        <div class="cards">
            <div class="card">
                <h3>Tìm chuyến bay thông minh</h3>
                <p>Lọc theo điểm đi, điểm đến, ngày bay, hãng bay, hạng vé và số lượng hành khách.</p>
            </div>
            <div class="card">
                <h3>Đặt vé hoàn chỉnh</h3>
                <p>Chọn ghế, nhập thông tin hành khách, áp dụng mã giảm giá và thanh toán giả lập.</p>
            </div>
            <div class="card">
                <h3>Quản trị đầy đủ</h3>
                <p>Admin có dashboard, quản lý chuyến bay, hãng bay, sân bay, máy bay, người dùng và đơn vé.</p>
            </div>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-title">
            <div>
                <h2>Điểm đến nổi bật</h2>
                <p>Các tuyến bay mẫu đã có sẵn trong database.</p>
            </div>
        </div>
        <div class="cards">
            <a class="destination-card" href="<?= url('flights.php?from=HAN&to=SGN&departure_date=2026-05-20&passengers=1&ticket_class=economy') ?>">
                <h3>Hà Nội → TP. Hồ Chí Minh</h3>
                <p>Giá từ 990.000đ</p>
            </a>
            <a class="destination-card" href="<?= url('flights.php?from=SGN&to=DAD&departure_date=2026-05-22&passengers=1&ticket_class=economy') ?>">
                <h3>TP. Hồ Chí Minh → Đà Nẵng</h3>
                <p>Giá từ 850.000đ</p>
            </a>
            <a class="destination-card" href="<?= url('flights.php?from=HAN&to=PQC&departure_date=2026-05-23&passengers=1&ticket_class=economy') ?>">
                <h3>Hà Nội → Phú Quốc</h3>
                <p>Giá từ 1.390.000đ</p>
            </a>
        </div>
    </div>
</section>

<?php if ($promotions): ?>
<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-title">
            <div>
                <h2>Mã khuyến mãi</h2>
                <p>Dùng khi đặt vé để giảm tổng tiền.</p>
            </div>
        </div>
        <div class="cards">
            <?php foreach ($promotions as $promo): ?>
                <div class="card">
                    <h3><?= e($promo['promo_code']) ?></h3>
                    <p>Giảm <?= e($promo['discount_percent']) ?>% cho đơn đặt vé hợp lệ.</p>
                    <p class="text-muted">Hiệu lực đến <?= e($promo['end_date']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
