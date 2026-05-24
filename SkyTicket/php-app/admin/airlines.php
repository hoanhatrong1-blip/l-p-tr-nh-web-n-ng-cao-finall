<?php
require_once __DIR__ . '/_admin.php';

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM airlines WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';
    try {
        if ($action === 'delete') {
            $stmt = db()->prepare('DELETE FROM airlines WHERE id = ?');
            $stmt->execute([(int)$_POST['id']]);
            flash('success', 'Đã xóa hãng bay.');
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $code = strtoupper(trim($_POST['airline_code'] ?? ''));
            $name = trim($_POST['airline_name'] ?? '');
            $country = trim($_POST['country'] ?? 'Vietnam');
            $status = in_array($_POST['status'] ?? 'active', ['active','inactive'], true) ? $_POST['status'] : 'active';
            if ($code === '' || $name === '') {
                throw new RuntimeException('Vui lòng nhập mã và tên hãng bay.');
            }
            if ($id > 0) {
                $stmt = db()->prepare('UPDATE airlines SET airline_code=?, airline_name=?, country=?, status=? WHERE id=?');
                $stmt->execute([$code, $name, $country, $status, $id]);
                flash('success', 'Đã cập nhật hãng bay.');
            } else {
                $stmt = db()->prepare('INSERT INTO airlines (airline_code, airline_name, country, status) VALUES (?, ?, ?, ?)');
                $stmt->execute([$code, $name, $country, $status]);
                flash('success', 'Đã thêm hãng bay.');
            }
        }
    } catch (Throwable $e) {
        flash('danger', 'Lỗi: ' . $e->getMessage());
    }
    header('Location: airlines.php');
    exit;
}

$items = db()->query('SELECT * FROM airlines ORDER BY id DESC')->fetchAll();
admin_header('Quản lý hãng bay', 'airlines');
?>

<div class="admin-top">
    <div><h1>Quản lý hãng bay</h1><p class="text-muted">Thêm, sửa, xóa hãng bay trong hệ thống.</p></div>
</div>

<div class="panel">
    <h2><?= $edit ? 'Sửa hãng bay' : 'Thêm hãng bay' ?></h2>
    <form method="post" class="form-grid three">
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="form-group"><label>Mã hãng</label><input name="airline_code" value="<?= e($edit['airline_code'] ?? '') ?>" required></div>
        <div class="form-group"><label>Tên hãng</label><input name="airline_name" value="<?= e($edit['airline_name'] ?? '') ?>" required></div>
        <div class="form-group"><label>Quốc gia</label><input name="country" value="<?= e($edit['country'] ?? 'Vietnam') ?>"></div>
        <div class="form-group"><label>Trạng thái</label><select name="status"><option value="active" <?= ($edit['status'] ?? '') === 'active' ? 'selected' : '' ?>>Hoạt động</option><option value="inactive" <?= ($edit['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Ngừng hoạt động</option></select></div>
        <div class="form-group" style="justify-content:end"><button class="btn" type="submit">Lưu</button></div>
        <?php if ($edit): ?><div class="form-group" style="justify-content:end"><a class="btn btn-muted" href="airlines.php">Hủy sửa</a></div><?php endif; ?>
    </form>
</div>

<div class="table-wrap mt-3">
    <table>
        <thead><tr><th>ID</th><th>Mã</th><th>Tên hãng</th><th>Quốc gia</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= (int)$item['id'] ?></td>
                <td><strong><?= e($item['airline_code']) ?></strong></td>
                <td><?= e($item['airline_name']) ?></td>
                <td><?= e($item['country']) ?></td>
                <td><span class="status <?= e($item['status']) ?>"><?= e(status_label($item['status'])) ?></span></td>
                <td><div class="actions"><a class="btn btn-small" href="?edit=<?= (int)$item['id'] ?>">Sửa</a><form method="post" onsubmit="return confirm('Xóa hãng bay này?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button class="btn btn-danger btn-small">Xóa</button></form></div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php admin_footer(); ?>
