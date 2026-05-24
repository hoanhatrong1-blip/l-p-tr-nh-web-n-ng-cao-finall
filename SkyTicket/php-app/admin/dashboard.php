<?php
require_once __DIR__ . '/_admin.php';

$stats = [
    'flights' => db()->query('SELECT COUNT(*) FROM flights')->fetchColumn(),
    'tickets' => db()->query('SELECT COUNT(*) FROM tickets WHERE status = "valid"')->fetchColumn(),
    'users' => db()->query('SELECT COUNT(*) FROM users WHERE role = "customer"')->fetchColumn(),
    'pending' => db()->query('SELECT COUNT(*) FROM bookings WHERE booking_status = "pending"')->fetchColumn(),
];
$revenue = db()->query('SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE payment_status = "paid" AND booking_status <> "cancelled"')->fetchColumn();
$recent = db()->query("SELECT b.*, u.full_name, f.flight_code
                       FROM bookings b
                       JOIN users u ON u.id = b.user_id
                       JOIN flights f ON f.id = b.flight_id
                       ORDER BY b.created_at DESC LIMIT 8")->fetchAll();

admin_header('Dashboard', 'dashboard');
?>

<div class="admin-top">
    <div>
        <h1>Dashboard</h1>
        <p class="text-muted">Tổng quan hoạt động của hệ thống bán vé máy bay.</p>
    </div>
    <a class="btn" href="flights.php">Thêm chuyến bay</a>
</div>

<div class="stats-grid">
    <div class="stat-card"><p>Tổng chuyến bay</p><strong><?= (int)$stats['flights'] ?></strong></div>
    <div class="stat-card"><p>Vé đã phát hành</p><strong><?= (int)$stats['tickets'] ?></strong></div>
    <div class="stat-card"><p>Khách hàng</p><strong><?= (int)$stats['users'] ?></strong></div>
    <div class="stat-card"><p>Đơn chờ xử lý</p><strong><?= (int)$stats['pending'] ?></strong></div>
</div>

<div class="panel mb-0">
    <h2>Doanh thu đã thanh toán</h2>
    <p class="price"><?= money($revenue) ?></p>
</div>

<section class="mt-3">
    <h2>Đơn đặt vé gần đây</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Chuyến bay</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $b): ?>
                <tr>
                    <td><strong><?= e($b['booking_code']) ?></strong></td>
                    <td><?= e($b['full_name']) ?></td>
                    <td><?= e($b['flight_code']) ?></td>
                    <td><?= money($b['total_amount']) ?></td>
                    <td><span class="status <?= e($b['payment_status']) ?>"><?= e(status_label($b['payment_status'])) ?></span></td>
                    <td><span class="status <?= e($b['booking_status']) ?>"><?= e(status_label($b['booking_status'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php admin_footer(); ?>
