<?php
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($fullName === '' || $email === '' || $password === '') {
        flash('danger', 'Vui lòng nhập đầy đủ thông tin bắt buộc.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('danger', 'Email không hợp lệ.');
    } elseif (strlen($password) < 6) {
        flash('danger', 'Mật khẩu phải có ít nhất 6 ký tự.');
    } elseif ($password !== $confirm) {
        flash('danger', 'Mật khẩu xác nhận không khớp.');
    } else {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            flash('danger', 'Email đã tồn tại.');
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = db()->prepare('INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, "customer")');
            $insert->execute([$fullName, $email, $phone, $hash]);
            $_SESSION['user_id'] = (int)db()->lastInsertId();
            flash('success', 'Đăng ký thành công. Chào mừng bạn đến với SkyTicket!');
            redirect('index.php');
        }
    }
}

$pageTitle = 'Đăng ký tài khoản - SkyTicket';
require_once __DIR__ . '/partials/header.php';
?>

<main class="auth-page">
    <form class="auth-card" method="post">
        <h1>Đăng ký</h1>
        <p class="text-muted">Tạo tài khoản để đặt vé và xem lịch sử chuyến bay.</p>
        <div class="form-grid one">
            <div class="form-group">
                <label>Họ tên</label>
                <input name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Số điện thoại</label>
                <input name="phone" value="<?= e($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Mật khẩu</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Xác nhận mật khẩu</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button class="btn" type="submit">Tạo tài khoản</button>
        </div>
        <p class="text-muted">Đã có tài khoản? <a href="<?= url('login.php') ?>">Đăng nhập</a></p>
    </form>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
