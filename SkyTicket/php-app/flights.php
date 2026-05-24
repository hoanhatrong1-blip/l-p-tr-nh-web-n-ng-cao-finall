<?php
require_once __DIR__ . '/helpers.php';
$pageTitle = 'Tìm chuyến bay - SkyTicket';

$airports = get_airports();
$airlines = get_airlines();

$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
$date = trim($_GET['departure_date'] ?? '');
$passengers = max(1, min(6, (int)($_GET['passengers'] ?? 1)));
$ticketClass = ($_GET['ticket_class'] ?? 'economy') === 'business' ? 'business' : 'economy';
$airlineId = (int)($_GET['airline_id'] ?? 0);
$sort = $_GET['sort'] ?? 'price_asc';

$where = ['f.status IN ("scheduled", "delayed")', 'f.departure_time > NOW()', 'f.available_seats >= ?'];
$params = [$passengers];

if ($from !== '') {
    $where[] = 'dep.airport_code = ?';
    $params[] = $from;
}
if ($to !== '') {
    $where[] = 'arr.airport_code = ?';
    $params[] = $to;
}
if ($date !== '') {
    $where[] = 'DATE(f.departure_time) = ?';
    $params[] = $date;
}
if ($airlineId > 0) {
    $where[] = 'f.airline_id = ?';
    $params[] = $airlineId;
}

$priceColumn = $ticketClass === 'business' ? 'f.business_price' : 'f.economy_price';
switch ($sort) {
    case 'price_desc':
        $orderBy = "$priceColumn DESC";
        break;
    case 'time_asc':
        $orderBy = 'f.departure_time ASC';
        break;
    case 'duration_asc':
        $orderBy = 'TIMESTAMPDIFF(MINUTE, f.departure_time, f.arrival_time) ASC';
        break;
    default:
        $orderBy = "$priceColumn ASC";
        break;
}

$sql = "SELECT f.*, {$priceColumn} AS selected_price,
               al.airline_name, al.airline_code,
               dep.airport_code AS dep_code, dep.city AS dep_city,
               arr.airport_code AS arr_code, arr.city AS arr_city,
               ac.aircraft_name
        FROM flights f
        JOIN airlines al ON al.id = f.airline_id
        JOIN airports dep ON dep.id = f.departure_airport_id
        JOIN airports arr ON arr.id = f.arrival_airport_id
        JOIN aircrafts ac ON ac.id = f.aircraft_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY {$orderBy}";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$flights = $stmt->fetchAll();

require_once __DIR__ . '/partials/header.php';
?>

<section class="page-hero">
    <div class="page-title">
        <h1>Tìm chuyến bay</h1>
        <p>Lọc chuyến bay theo hành trình, ngày đi, hãng bay và hạng vé.</p>
        <form class="inline-search" method="get">
            <div class="form-grid three">
                <div class="form-group">
                    <label>Điểm đi</label>
                    <select name="from">
                        <option value="">Tất cả</option>
                        <?php foreach ($airports as $airport): ?>
                            <option value="<?= e($airport['airport_code']) ?>" <?= $from === $airport['airport_code'] ? 'selected' : '' ?>><?= e($airport['city']) ?> (<?= e($airport['airport_code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Điểm đến</label>
                    <select name="to">
                        <option value="">Tất cả</option>
                        <?php foreach ($airports as $airport): ?>
                            <option value="<?= e($airport['airport_code']) ?>" <?= $to === $airport['airport_code'] ? 'selected' : '' ?>><?= e($airport['city']) ?> (<?= e($airport['airport_code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Ngày khởi hành</label>
                    <input type="date" name="departure_date" value="<?= e($date) ?>">
                </div>
                <div class="form-group">
                    <label>Số hành khách</label>
                    <select name="passengers">
                        <?php for ($i=1; $i<=6; $i++): ?>
                            <option value="<?= $i ?>" <?= $passengers === $i ? 'selected' : '' ?>><?= $i ?> hành khách</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Hạng vé</label>
                    <select name="ticket_class">
                        <option value="economy" <?= $ticketClass === 'economy' ? 'selected' : '' ?>>Phổ thông</option>
                        <option value="business" <?= $ticketClass === 'business' ? 'selected' : '' ?>>Thương gia</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Hãng bay</label>
                    <select name="airline_id">
                        <option value="0">Tất cả hãng</option>
                        <?php foreach ($airlines as $airline): ?>
                            <option value="<?= (int)$airline['id'] ?>" <?= $airlineId === (int)$airline['id'] ? 'selected' : '' ?>><?= e($airline['airline_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Sắp xếp</label>
                    <select name="sort">
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                        <option value="time_asc" <?= $sort === 'time_asc' ? 'selected' : '' ?>>Giờ bay sớm nhất</option>
                        <option value="duration_asc" <?= $sort === 'duration_asc' ? 'selected' : '' ?>>Thời gian bay ngắn nhất</option>
                    </select>
                </div>
                <div class="form-group" style="justify-content:end">
                    <button class="btn" type="submit">Tìm chuyến bay</button>
                </div>
            </div>
        </form>
    </div>
</section>

<main class="section">
    <div class="container">
        <div class="section-title">
            <div>
                <h2><?= count($flights) ?> chuyến bay phù hợp</h2>
                <p>Giá hiển thị theo hạng <?= $ticketClass === 'business' ? 'thương gia' : 'phổ thông' ?> cho mỗi hành khách.</p>
            </div>
        </div>

        <?php if (!$flights): ?>
            <div class="panel">
                <h3>Không tìm thấy chuyến bay</h3>
                <p class="text-muted">Hãy đổi ngày, điểm đi/đến hoặc giảm số lượng hành khách.</p>
            </div>
        <?php else: ?>
            <div class="flight-list">
                <?php foreach ($flights as $flight):
                    $duration = (new DateTime($flight['departure_time']))->diff(new DateTime($flight['arrival_time']));
                    $durationText = $duration->h . 'h ' . $duration->i . 'm';
                    $bookingUrl = 'booking.php?flight_id=' . (int)$flight['id'] . '&passengers=' . $passengers . '&ticket_class=' . $ticketClass;
                ?>
                    <article class="flight-card">
                        <div>
                            <div class="airline-name"><?= e($flight['airline_name']) ?></div>
                            <div class="meta">Mã chuyến: <?= e($flight['flight_code']) ?> · <?= e($flight['aircraft_name']) ?></div>
                            <div class="mt-1"><span class="status <?= e($flight['status']) ?>"><?= e(status_label($flight['status'])) ?></span></div>
                        </div>
                        <div class="route">
                            <div>
                                <div class="airport-code"><?= e($flight['dep_code']) ?></div>
                                <div class="airport-city"><?= e($flight['dep_city']) ?></div>
                                <strong><?= e(date('H:i', strtotime($flight['departure_time']))) ?></strong>
                            </div>
                            <div class="route-line"></div>
                            <div>
                                <div class="airport-code"><?= e($flight['arr_code']) ?></div>
                                <div class="airport-city"><?= e($flight['arr_city']) ?></div>
                                <strong><?= e(date('H:i', strtotime($flight['arrival_time']))) ?></strong>
                            </div>
                        </div>
                        <div class="price-box">
                            <div class="price"><?= money($flight['selected_price']) ?></div>
                            <div class="meta">Còn <?= (int)$flight['available_seats'] ?> ghế · <?= e($durationText) ?></div>
                            <div class="actions mt-2" style="justify-content:flex-end">
                                <a class="btn btn-muted btn-small" href="<?= url('flight_detail.php?id=' . (int)$flight['id'] . '&ticket_class=' . $ticketClass) ?>">Chi tiết</a>
                                <a class="btn btn-small" href="<?= url($bookingUrl) ?>">Đặt vé</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
