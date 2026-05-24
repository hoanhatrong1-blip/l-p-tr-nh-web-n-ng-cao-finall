<?php
require_once __DIR__ . '/_admin.php';
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM aircrafts WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (($_POST['action'] ?? '') === 'delete') {
            db()->prepare('DELETE FROM aircrafts WHERE id = ?')->execute([(int)$_POST['id']]);
            flash('success', 'Đã xóa máy bay.');
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $code = strtoupper(trim($_POST['aircraft_code'] ?? ''));
            $name = trim($_POST['aircraft_name'] ?? '');
            $manufacturer = trim($_POST['manufacturer'] ?? '');
            $economy = max(0, (int)($_POST['economy_seats'] ?? 0));
            $business = max(0, (int)($_POST['business_seats'] ?? 0));
            $status = in_array($_POST['status'] ?? 'active', ['active','maintenance','inactive'], true) ? $_POST['status'] : 'active';
            if ($code === '' || $name === '') throw new RuntimeException('Vui lòng nhập mã và tên máy bay.');
            if ($id > 0) {
                db()->prepare('UPDATE aircrafts SET aircraft_code=?, aircraft_name=?, manufacturer=?, economy_seats=?, business_seats=?, status=? WHERE id=?')->execute([$code,$name,$manufacturer,$economy,$business,$status,$id]);
                flash('success', 'Đã cập nhật máy bay.');
            } else {
                db()->prepare('INSERT INTO aircrafts (aircraft_code, aircraft_name, manufacturer, economy_seats, business_seats, status) VALUES (?, ?, ?, ?, ?, ?)')->execute([$code,$name,$manufacturer,$economy,$business,$status]);
                flash('success', 'Đã thêm máy bay.');
            }
        }
    } catch (Throwable $e) { flash('danger','Lỗi: '.$e->getMessage()); }
    header('Location: aircrafts.php'); exit;
}
$items = db()->query('SELECT * FROM aircrafts ORDER BY id DESC')->fetchAll();
admin_header('Quản lý máy bay', 'aircrafts');
?>
<div class="admin-top"><div><h1>Quản lý máy bay</h1><p class="text-muted">Quản lý mẫu máy bay và số ghế dùng để tạo sơ đồ ghế.</p></div></div>
<div class="panel"><h2><?= $edit ? 'Sửa máy bay' : 'Thêm máy bay' ?></h2>
<form method="post" class="form-grid three">
<input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
<div class="form-group"><label>Mã máy bay</label><input name="aircraft_code" value="<?= e($edit['aircraft_code'] ?? '') ?>" required></div>
<div class="form-group"><label>Tên máy bay</label><input name="aircraft_name" value="<?= e($edit['aircraft_name'] ?? '') ?>" required></div>
<div class="form-group"><label>Hãng sản xuất</label><input name="manufacturer" value="<?= e($edit['manufacturer'] ?? '') ?>"></div>
<div class="form-group"><label>Ghế phổ thông</label><input type="number" min="0" name="economy_seats" value="<?= e($edit['economy_seats'] ?? 20) ?>"></div>
<div class="form-group"><label>Ghế thương gia</label><input type="number" min="0" name="business_seats" value="<?= e($edit['business_seats'] ?? 4) ?>"></div>
<div class="form-group"><label>Trạng thái</label><select name="status"><option value="active" <?= ($edit['status'] ?? '') === 'active' ? 'selected' : '' ?>>Hoạt động</option><option value="maintenance" <?= ($edit['status'] ?? '') === 'maintenance' ? 'selected' : '' ?>>Bảo trì</option><option value="inactive" <?= ($edit['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Ngừng hoạt động</option></select></div>
<div class="form-group" style="justify-content:end"><button class="btn">Lưu</button></div>
<?php if ($edit): ?><div class="form-group" style="justify-content:end"><a class="btn btn-muted" href="aircrafts.php">Hủy sửa</a></div><?php endif; ?>
</form></div>
<div class="table-wrap mt-3"><table><thead><tr><th>ID</th><th>Mã</th><th>Tên máy bay</th><th>Nhà sản xuất</th><th>Ghế</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($items as $item): ?><tr><td><?= (int)$item['id'] ?></td><td><strong><?= e($item['aircraft_code']) ?></strong></td><td><?= e($item['aircraft_name']) ?></td><td><?= e($item['manufacturer']) ?></td><td>Eco <?= (int)$item['economy_seats'] ?> · Bus <?= (int)$item['business_seats'] ?></td><td><span class="status <?= e($item['status']) ?>"><?= e(status_label($item['status'])) ?></span></td><td><div class="actions"><a class="btn btn-small" href="?edit=<?= (int)$item['id'] ?>">Sửa</a><form method="post" onsubmit="return confirm('Xóa máy bay này?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button class="btn btn-danger btn-small">Xóa</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_footer(); ?>
