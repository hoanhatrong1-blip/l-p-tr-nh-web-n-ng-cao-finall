<?php
require_once __DIR__ . '/_admin.php';
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM promotions WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (($_POST['action'] ?? '') === 'delete') {
            db()->prepare('DELETE FROM promotions WHERE id = ?')->execute([(int)$_POST['id']]);
            flash('success','Đã xóa mã khuyến mãi.');
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $code = strtoupper(trim($_POST['promo_code'] ?? ''));
            $discount = max(1, min(100, (int)($_POST['discount_percent'] ?? 1)));
            $start = $_POST['start_date'] ?? date('Y-m-d');
            $end = $_POST['end_date'] ?? date('Y-m-d');
            $limit = max(0, (int)($_POST['usage_limit'] ?? 0));
            $status = in_array($_POST['status'] ?? 'active', ['active','inactive'], true) ? $_POST['status'] : 'active';
            if ($code === '') throw new RuntimeException('Vui lòng nhập mã khuyến mãi.');
            if ($id > 0) {
                db()->prepare('UPDATE promotions SET promo_code=?, discount_percent=?, start_date=?, end_date=?, usage_limit=?, status=? WHERE id=?')->execute([$code,$discount,$start,$end,$limit,$status,$id]);
                flash('success','Đã cập nhật khuyến mãi.');
            } else {
                db()->prepare('INSERT INTO promotions (promo_code, discount_percent, start_date, end_date, usage_limit, status) VALUES (?, ?, ?, ?, ?, ?)')->execute([$code,$discount,$start,$end,$limit,$status]);
                flash('success','Đã thêm khuyến mãi.');
            }
        }
    } catch (Throwable $e) { flash('danger','Lỗi: '.$e->getMessage()); }
    header('Location: promotions.php'); exit;
}
$items = db()->query('SELECT * FROM promotions ORDER BY id DESC')->fetchAll();
admin_header('Quản lý khuyến mãi', 'promotions');
?>
<div class="admin-top"><div><h1>Quản lý khuyến mãi</h1><p class="text-muted">Tạo mã giảm giá cho khách đặt vé.</p></div></div>
<div class="panel"><h2><?= $edit ? 'Sửa mã' : 'Thêm mã' ?></h2>
<form method="post" class="form-grid three">
<input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
<div class="form-group"><label>Mã khuyến mãi</label><input name="promo_code" value="<?= e($edit['promo_code'] ?? '') ?>" required></div>
<div class="form-group"><label>% giảm</label><input type="number" min="1" max="100" name="discount_percent" value="<?= e($edit['discount_percent'] ?? 10) ?>"></div>
<div class="form-group"><label>Giới hạn lượt</label><input type="number" min="0" name="usage_limit" value="<?= e($edit['usage_limit'] ?? 0) ?>"></div>
<div class="form-group"><label>Ngày bắt đầu</label><input type="date" name="start_date" value="<?= e($edit['start_date'] ?? date('Y-m-d')) ?>"></div>
<div class="form-group"><label>Ngày kết thúc</label><input type="date" name="end_date" value="<?= e($edit['end_date'] ?? date('Y-m-d', strtotime('+30 days'))) ?>"></div>
<div class="form-group"><label>Trạng thái</label><select name="status"><option value="active" <?= ($edit['status'] ?? '') === 'active' ? 'selected' : '' ?>>Hoạt động</option><option value="inactive" <?= ($edit['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Ngừng</option></select></div>
<div class="form-group" style="justify-content:end"><button class="btn">Lưu</button></div>
<?php if ($edit): ?><div class="form-group" style="justify-content:end"><a class="btn btn-muted" href="promotions.php">Hủy sửa</a></div><?php endif; ?>
</form></div>
<div class="table-wrap mt-3"><table><thead><tr><th>Mã</th><th>Giảm</th><th>Hiệu lực</th><th>Lượt dùng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($items as $item): ?><tr><td><strong><?= e($item['promo_code']) ?></strong></td><td><?= (int)$item['discount_percent'] ?>%</td><td><?= e($item['start_date']) ?> → <?= e($item['end_date']) ?></td><td><?= (int)$item['usage_count'] ?> / <?= (int)$item['usage_limit'] ?: '∞' ?></td><td><span class="status <?= e($item['status']) ?>"><?= e(status_label($item['status'])) ?></span></td><td><div class="actions"><a class="btn btn-small" href="?edit=<?= (int)$item['id'] ?>">Sửa</a><form method="post" onsubmit="return confirm('Xóa mã này?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button class="btn btn-danger btn-small">Xóa</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_footer(); ?>
