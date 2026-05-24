<?php
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        flash('danger', 'Email hoặc mật khẩu không đúng.');
    } elseif ($user['status'] === 'locked') {
        flash('danger', 'Tài khoản của bạn đã bị khóa.');
    } else {
        $_SESSION['user_id'] = (int)$user['id'];
        flash('success', 'Đăng nhập thành công.');
        redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
    }
}

$pageTitle = 'Đăng nhập - SkyTicket';
require_once __DIR__ . '/partials/header.php';
?>

<main class="auth-page">
    <form class="auth-card" method="post">
        <h1>Đăng nhập</h1>
        <p class="text-muted">Tài khoản mẫu: user@demo.vn / 123456. Admin: admin@skyticket.vn / 123456.</p>
        <div class="form-grid one">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Mật khẩu</label>
                <input type="password" name="password" required>
            </div>
            <button class="btn" type="submit">Đăng nhập</button>
        </div>
        <p class="text-muted">Chưa có tài khoản? <a href="<?= url('register.php') ?>">Đăng ký</a></p>
    </form>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
