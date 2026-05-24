<?php
require_once __DIR__ . '/../helpers.php';
require_admin();

function admin_header(string $title, string $active = ''): void
{
    $menus = [
        'dashboard.php' => ['Dashboard', 'dashboard'],
        'airlines.php' => ['Hãng bay', 'airlines'],
        'airports.php' => ['Sân bay', 'airports'],
        'aircrafts.php' => ['Máy bay', 'aircrafts'],
        'flights.php' => ['Chuyến bay', 'flights'],
        'bookings.php' => ['Đơn đặt vé', 'bookings'],
        'users.php' => ['Người dùng', 'users'],
        'promotions.php' => ['Khuyến mãi', 'promotions'],
    ];
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($title) ?> - Admin SkyTicket</title>
        <link rel="stylesheet" href="../assets/css/style.css">
    </head>
    <body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <a class="brand" href="dashboard.php"><span class="brand-icon">✈</span><span>Admin</span></a>
            <nav class="admin-menu">
                <?php foreach ($menus as $href => [$label, $key]): ?>
                    <a class="<?= $active === $key ? 'active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
                <a href="../index.php">Về website</a>
                <a href="../logout.php">Đăng xuất</a>
            </nav>
        </aside>
        <main class="admin-main">
            <?php foreach (get_flashes() as $flash): ?>
                <div class="flash flash-<?= e($flash['type']) ?>" style="width:100%;margin:0 0 18px"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>
    <?php
}

function admin_footer(): void
{
    ?>
        </main>
    </div>
    <script src="../assets/js/main.js"></script>
    </body>
    </html>
    <?php
}
