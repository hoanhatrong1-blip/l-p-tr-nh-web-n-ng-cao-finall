<?php
require_once __DIR__ . '/_admin.php';
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM airports WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (($_POST['action'] ?? '') === 'delete') {
            db()->prepare('DELETE FROM airports WHERE id = ?')->execute([(int)$_POST['id']]);
            flash('success', 'Đã xóa sân bay.');
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $code = strtoupper(trim($_POST['airport_code'] ?? ''));
            $name = trim($_POST['airport_name'] ?? '');
            $city = trim($_POST['city'] ?? '');
            $country = trim($_POST['country'] ?? 'Vietnam');
            if ($code === '' || $name === '' || $city === '') throw new RuntimeException('Vui lòng nhập đủ thông tin sân bay.');
            if ($id > 0) {
                db()->prepare('UPDATE airports SET airport_code=?, airport_name=?, city=?, country=? WHERE id=?')->execute([$code,$name,$city,$country,$id]);
                flash('success','Đã cập nhật sân bay.');
            } else {
                db()->prepare('INSERT INTO airports (airport_code, airport_name, city, country) VALUES (?, ?, ?, ?)')->execute([$code,$name,$city,$country]);
                flash('success','Đã thêm sân bay.');
            }
        }
    } catch (Throwable $e) { flash('danger','Lỗi: '.$e->getMessage()); }
    header('Location: airports.php'); exit;
}
$items = db()->query('SELECT * FROM airports ORDER BY city')->fetchAll();
admin_header('Quản lý sân bay', 'airports');
?>
<div class="admin-top"><div><h1>Quản lý sân bay</h1><p class="text-muted">Danh sách sân bay dùng trong tuyến bay.</p></div></div>
<div class="panel">
<h2><?= $edit ? 'Sửa sân bay' : 'Thêm sân bay' ?></h2>
<form method="post" class="form-grid three">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="form-group"><label>Mã sân bay</label><input name="airport_code" value="<?= e($edit['airport_code'] ?? '') ?>" required></div>
    <div class="form-group"><label>Tên sân bay</label><input name="airport_name" value="<?= e($edit['airport_name'] ?? '') ?>" required></div>
    <div class="form-group"><label>Thành phố</label><input name="city" value="<?= e($edit['city'] ?? '') ?>" required></div>
    <div class="form-group"><label>Quốc gia</label><input name="country" value="<?= e($edit['country'] ?? 'Vietnam') ?>"></div>
    <div class="form-group" style="justify-content:end"><button class="btn">Lưu</button></div>
    <?php if ($edit): ?><div class="form-group" style="justify-content:end"><a class="btn btn-muted" href="airports.php">Hủy sửa</a></div><?php endif; ?>
</form>
</div>
<div class="table-wrap mt-3"><table><thead><tr><th>ID</th><th>Mã</th><th>Tên sân bay</th><th>Thành phố</th><th>Quốc gia</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($items as $item): ?><tr><td><?= (int)$item['id'] ?></td><td><strong><?= e($item['airport_code']) ?></strong></td><td><?= e($item['airport_name']) ?></td><td><?= e($item['city']) ?></td><td><?= e($item['country']) ?></td><td><div class="actions"><a class="btn btn-small" href="?edit=<?= (int)$item['id'] ?>">Sửa</a><form method="post" onsubmit="return confirm('Xóa sân bay này?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button class="btn btn-danger btn-small">Xóa</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_footer(); ?>
