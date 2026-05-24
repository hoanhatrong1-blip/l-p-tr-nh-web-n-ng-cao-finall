<?php
require_once __DIR__ . '/_admin.php';

function generate_seats_for_flight(PDO $pdo, int $flightId, int $aircraftId): int
{
    $stmt = $pdo->prepare('SELECT economy_seats, business_seats FROM aircrafts WHERE id = ?');
    $stmt->execute([$aircraftId]);
    $aircraft = $stmt->fetch();
    if (!$aircraft) {
        throw new RuntimeException('Không tìm thấy máy bay.');
    }

    $insert = $pdo->prepare('INSERT INTO seats (flight_id, seat_number, seat_class, status) VALUES (?, ?, ?, "available")');
    for ($i = 1; $i <= (int)$aircraft['business_seats']; $i++) {
        $insert->execute([$flightId, 'B' . str_pad((string)$i, 2, '0', STR_PAD_LEFT), 'business']);
    }
    for ($i = 1; $i <= (int)$aircraft['economy_seats']; $i++) {
        $insert->execute([$flightId, 'E' . str_pad((string)$i, 2, '0', STR_PAD_LEFT), 'economy']);
    }
    return (int)$aircraft['business_seats'] + (int)$aircraft['economy_seats'];
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM flights WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? 'save';
        $pdo = db();
        if ($action === 'delete') {
            $id = (int)$_POST['id'];
            $hasBooking = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE flight_id = ?');
            $hasBooking->execute([$id]);
            if ((int)$hasBooking->fetchColumn() > 0) {
                throw new RuntimeException('Chuyến bay đã có đơn đặt vé, không thể xóa. Hãy chuyển trạng thái sang Đã hủy.');
            }
            $pdo->prepare('DELETE FROM flights WHERE id = ?')->execute([$id]);
            flash('success', 'Đã xóa chuyến bay.');
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $flightCode = strtoupper(trim($_POST['flight_code'] ?? ''));
            $airlineId = (int)($_POST['airline_id'] ?? 0);
            $aircraftId = (int)($_POST['aircraft_id'] ?? 0);
            $depId = (int)($_POST['departure_airport_id'] ?? 0);
            $arrId = (int)($_POST['arrival_airport_id'] ?? 0);
            $depTime = trim($_POST['departure_time'] ?? '');
            $arrTime = trim($_POST['arrival_time'] ?? '');
            $ecoPrice = max(0, (float)($_POST['economy_price'] ?? 0));
            $busPrice = max(0, (float)($_POST['business_price'] ?? 0));
            $status = in_array($_POST['status'] ?? 'scheduled', ['scheduled','flying','completed','cancelled','delayed'], true) ? $_POST['status'] : 'scheduled';

            if ($flightCode === '' || !$airlineId || !$aircraftId || !$depId || !$arrId || $depTime === '' || $arrTime === '') {
                throw new RuntimeException('Vui lòng nhập đầy đủ thông tin chuyến bay.');
            }
            if ($depId === $arrId) {
                throw new RuntimeException('Sân bay đi và đến không được trùng nhau.');
            }
            if (strtotime($arrTime) <= strtotime($depTime)) {
                throw new RuntimeException('Giờ đến phải sau giờ khởi hành.');
            }

            if ($id > 0) {
                $sql = 'UPDATE flights SET flight_code=?, airline_id=?, aircraft_id=?, departure_airport_id=?, arrival_airport_id=?, departure_time=?, arrival_time=?, economy_price=?, business_price=?, status=? WHERE id=?';
                $pdo->prepare($sql)->execute([$flightCode,$airlineId,$aircraftId,$depId,$arrId,$depTime,$arrTime,$ecoPrice,$busPrice,$status,$id]);
                flash('success', 'Đã cập nhật chuyến bay.');
            } else {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('SELECT economy_seats, business_seats FROM aircrafts WHERE id = ?');
                $stmt->execute([$aircraftId]);
                $aircraft = $stmt->fetch();
                if (!$aircraft) throw new RuntimeException('Không tìm thấy máy bay.');
                $totalSeats = (int)$aircraft['economy_seats'] + (int)$aircraft['business_seats'];
                $insert = $pdo->prepare('INSERT INTO flights (flight_code, airline_id, aircraft_id, departure_airport_id, arrival_airport_id, departure_time, arrival_time, economy_price, business_price, total_seats, available_seats, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $insert->execute([$flightCode,$airlineId,$aircraftId,$depId,$arrId,$depTime,$arrTime,$ecoPrice,$busPrice,$totalSeats,$totalSeats,$status]);
                $flightId = (int)$pdo->lastInsertId();
                generate_seats_for_flight($pdo, $flightId, $aircraftId);
                $pdo->commit();
                flash('success', 'Đã thêm chuyến bay và tạo sơ đồ ghế.');
            }
        }
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        flash('danger', 'Lỗi: ' . $e->getMessage());
    }
    header('Location: flights.php'); exit;
}

$airlines = db()->query('SELECT * FROM airlines ORDER BY airline_name')->fetchAll();
$aircrafts = db()->query('SELECT * FROM aircrafts ORDER BY aircraft_name')->fetchAll();
$airports = db()->query('SELECT * FROM airports ORDER BY city')->fetchAll();
$items = db()->query("SELECT f.*, al.airline_name, ac.aircraft_name,
                             dep.airport_code AS dep_code, dep.city AS dep_city,
                             arr.airport_code AS arr_code, arr.city AS arr_city
                      FROM flights f
                      JOIN airlines al ON al.id = f.airline_id
                      JOIN aircrafts ac ON ac.id = f.aircraft_id
                      JOIN airports dep ON dep.id = f.departure_airport_id
                      JOIN airports arr ON arr.id = f.arrival_airport_id
                      ORDER BY f.departure_time DESC")->fetchAll();
admin_header('Quản lý chuyến bay', 'flights');
?>

<div class="admin-top">
    <div><h1>Quản lý chuyến bay</h1><p class="text-muted">Thêm chuyến bay, cập nhật giờ bay, giá vé và trạng thái.</p></div>
</div>

<div class="panel">
    <h2><?= $edit ? 'Sửa chuyến bay' : 'Thêm chuyến bay' ?></h2>
    <form method="post" class="form-grid three">
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="form-group"><label>Mã chuyến bay</label><input name="flight_code" value="<?= e($edit['flight_code'] ?? '') ?>" placeholder="VD: VN123" required></div>
        <div class="form-group"><label>Hãng bay</label><select name="airline_id" required><?php foreach ($airlines as $a): ?><option value="<?= (int)$a['id'] ?>" <?= (int)($edit['airline_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>><?= e($a['airline_name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Máy bay</label><select name="aircraft_id" required><?php foreach ($aircrafts as $ac): ?><option value="<?= (int)$ac['id'] ?>" <?= (int)($edit['aircraft_id'] ?? 0) === (int)$ac['id'] ? 'selected' : '' ?>><?= e($ac['aircraft_name']) ?> (Eco <?= (int)$ac['economy_seats'] ?>, Bus <?= (int)$ac['business_seats'] ?>)</option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Sân bay đi</label><select name="departure_airport_id" required><?php foreach ($airports as $ap): ?><option value="<?= (int)$ap['id'] ?>" <?= (int)($edit['departure_airport_id'] ?? 0) === (int)$ap['id'] ? 'selected' : '' ?>><?= e($ap['city']) ?> (<?= e($ap['airport_code']) ?>)</option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Sân bay đến</label><select name="arrival_airport_id" required><?php foreach ($airports as $ap): ?><option value="<?= (int)$ap['id'] ?>" <?= (int)($edit['arrival_airport_id'] ?? 0) === (int)$ap['id'] ? 'selected' : '' ?>><?= e($ap['city']) ?> (<?= e($ap['airport_code']) ?>)</option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Trạng thái</label><select name="status"><option value="scheduled" <?= ($edit['status'] ?? '') === 'scheduled' ? 'selected' : '' ?>>Sắp khởi hành</option><option value="delayed" <?= ($edit['status'] ?? '') === 'delayed' ? 'selected' : '' ?>>Hoãn chuyến</option><option value="flying" <?= ($edit['status'] ?? '') === 'flying' ? 'selected' : '' ?>>Đang bay</option><option value="completed" <?= ($edit['status'] ?? '') === 'completed' ? 'selected' : '' ?>>Hoàn tất</option><option value="cancelled" <?= ($edit['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option></select></div>
        <div class="form-group"><label>Giờ khởi hành</label><input type="datetime-local" name="departure_time" value="<?= $edit ? e(date('Y-m-d\\TH:i', strtotime($edit['departure_time']))) : '2026-05-30T08:00' ?>" required></div>
        <div class="form-group"><label>Giờ đến</label><input type="datetime-local" name="arrival_time" value="<?= $edit ? e(date('Y-m-d\\TH:i', strtotime($edit['arrival_time']))) : '2026-05-30T10:00' ?>" required></div>
        <div class="form-group"><label>Giá phổ thông</label><input type="number" step="1000" min="0" name="economy_price" value="<?= e($edit['economy_price'] ?? 900000) ?>" required></div>
        <div class="form-group"><label>Giá thương gia</label><input type="number" step="1000" min="0" name="business_price" value="<?= e($edit['business_price'] ?? 2000000) ?>" required></div>
        <div class="form-group" style="justify-content:end"><button class="btn">Lưu chuyến bay</button></div>
        <?php if ($edit): ?><div class="form-group" style="justify-content:end"><a class="btn btn-muted" href="flights.php">Hủy sửa</a></div><?php endif; ?>
    </form>
    <?php if ($edit): ?><p class="text-muted">Lưu ý: Khi sửa máy bay, hệ thống không tự tạo lại sơ đồ ghế để tránh ảnh hưởng đơn đã đặt.</p><?php endif; ?>
</div>

<div class="table-wrap mt-3">
    <table>
        <thead><tr><th>Mã</th><th>Hãng</th><th>Hành trình</th><th>Thời gian</th><th>Giá vé</th><th>Ghế</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($items as $f): ?>
            <tr>
                <td><strong><?= e($f['flight_code']) ?></strong><br><span class="text-muted"><?= e($f['aircraft_name']) ?></span></td>
                <td><?= e($f['airline_name']) ?></td>
                <td><?= e($f['dep_code']) ?> → <?= e($f['arr_code']) ?><br><span class="text-muted"><?= e($f['dep_city']) ?> → <?= e($f['arr_city']) ?></span></td>
                <td><?= e(date('d/m/Y H:i', strtotime($f['departure_time']))) ?><br><span class="text-muted">Đến <?= e(date('H:i', strtotime($f['arrival_time']))) ?></span></td>
                <td>Eco <?= money($f['economy_price']) ?><br>Bus <?= money($f['business_price']) ?></td>
                <td><?= (int)$f['available_seats'] ?> / <?= (int)$f['total_seats'] ?></td>
                <td><span class="status <?= e($f['status']) ?>"><?= e(status_label($f['status'])) ?></span></td>
                <td><div class="actions"><a class="btn btn-small" href="?edit=<?= (int)$f['id'] ?>">Sửa</a><form method="post" onsubmit="return confirm('Xóa chuyến bay này?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="btn btn-danger btn-small">Xóa</button></form></div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php admin_footer(); ?>
