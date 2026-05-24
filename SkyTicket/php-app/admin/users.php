<?php
require_once __DIR__ . '/_admin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    try {
        if ($id === (int)current_user()['id']) {
            throw new RuntimeException('Không thể khóa chính tài khoản admin đang đăng nhập.');
        }
        if ($action === 'lock') {
            db()->prepare('UPDATE users SET status = "locked" WHERE id = ?')->execute([$id]);
            flash('success', 'Đã khóa tài khoản.');
        } elseif ($action === 'unlock') {
            db()->prepare('UPDATE users SET status = "active" WHERE id = ?')->execute([$id]);
            flash('success', 'Đã mở khóa tài khoản.');
        }
    } catch (Throwable $e) {
        flash('danger', 'Lỗi: ' . $e->getMessage());
    }
    header('Location: users.php'); exit;
}

$q = trim($_GET['q'] ?? '');
$params = [];
$where = '1=1';
if ($q !== '') {
    $where = '(full_name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $params = ["%{$q}%", "%{$q}%", "%{$q}%"];
}
$stmt = db()->prepare("SELECT * FROM users WHERE {$where} ORDER BY created_at DESC");
$stmt->execute($params);
$items = $stmt->fetchAll();
admin_header('Quản lý người dùng', 'users');
?>
<div class="admin-top"><div><h1>Quản lý người dùng</h1><p class="text-muted">Xem danh sách, khóa hoặc mở khóa tài khoản.</p></div></div>
<form class="panel form-grid three" method="get">
    <div class="form-group"><label>Tìm kiếm</label><input name="q" value="<?= e($q) ?>" placeholder="Tên, email hoặc số điện thoại"></div>
    <div class="form-group" style="justify-content:end"><button class="btn">Tìm</button></div>
</form>
<div class="table-wrap mt-3"><table><thead><tr><th>ID</th><th>Họ tên</th><th>Email</th><th>SĐT</th><th>Vai trò</th><th>Trạng thái</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($items as $u): ?><tr>
<td><?= (int)$u['id'] ?></td><td><?= e($u['full_name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td><td><?= e($u['role']) ?></td><td><span class="status <?= e($u['status']) ?>"><?= e(status_label($u['status'])) ?></span></td><td><?= e(date('d/m/Y', strtotime($u['created_at']))) ?></td>
<td><div class="actions">
<?php if ($u['status'] === 'active'): ?><form method="post"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="lock"><button class="btn btn-danger btn-small">Khóa</button></form><?php else: ?><form method="post"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="unlock"><button class="btn btn-small">Mở khóa</button></form><?php endif; ?>
</div></td>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_footer(); ?>
