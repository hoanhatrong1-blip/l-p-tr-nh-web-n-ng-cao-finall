<?php
require_once __DIR__ . '/helpers.php';
require_login();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($fullName === '') {
        flash('danger', 'Họ tên không được để trống.');
    } else {
        if ($password !== '') {
            if (strlen($password) < 6) {
                flash('danger', 'Mật khẩu mới phải có ít nhất 6 ký tự.');
            } else {
                $stmt = db()->prepare('UPDATE users SET full_name = ?, phone = ?, password = ? WHERE id = ?');
                $stmt->execute([$fullName, $phone, password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                flash('success', 'Cập nhật hồ sơ và mật khẩu thành công.');
            }
        } else {
            $stmt = db()->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?');
            $stmt->execute([$fullName, $phone, $user['id']]);
            flash('success', 'Cập nhật hồ sơ thành công.');
        }
        redirect('profile.php');
    }
}

$pageTitle = 'Hồ sơ cá nhân - SkyTicket';
require_once __DIR__ . '/partials/header.php';
?>
<main class="auth-page">
    <form class="auth-card" method="post">
        <h1>Hồ sơ cá nhân</h1>
        <div class="form-grid one">
            <div class="form-group"><label>Họ tên</label><input name="full_name" value="<?= e($user['full_name']) ?>" required></div>
            <div class="form-group"><label>Email</label><input value="<?= e($user['email']) ?>" disabled></div>
            <div class="form-group"><label>Số điện thoại</label><input name="phone" value="<?= e($user['phone']) ?>"></div>
            <div class="form-group"><label>Mật khẩu mới</label><input type="password" name="password" placeholder="Để trống nếu không đổi"></div>
            <button class="btn" type="submit">Lưu thay đổi</button>
        </div>
    </form>
</main>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
