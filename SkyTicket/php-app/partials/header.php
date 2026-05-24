<?php $user = current_user(); ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= url('index.php') ?>">
        <span class="brand-icon">✈</span>
        <span>SkyTicket</span>
    </a>
    <nav class="main-nav" id="mainNav">
        <a href="<?= url('index.php') ?>">Trang chủ</a>
        <a href="<?= url('flights.php') ?>">Tìm chuyến bay</a>
        <a href="<?= url('lookup.php') ?>">Tra cứu vé</a>
        <?php if ($user): ?>
            <a href="<?= url('history.php') ?>">Vé của tôi</a>
            <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= url('admin/dashboard.php') ?>">Admin</a>
            <?php endif; ?>
            <a class="btn btn-small" href="<?= url('logout.php') ?>">Đăng xuất</a>
        <?php else: ?>
            <a href="<?= url('login.php') ?>">Đăng nhập</a>
            <a class="btn btn-small" href="<?= url('register.php') ?>">Đăng ký</a>
        <?php endif; ?>
    </nav>
    <button class="nav-toggle" type="button" data-toggle-nav>☰</button>
</header>

<?php foreach (get_flashes() as $flash): ?>
    <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
