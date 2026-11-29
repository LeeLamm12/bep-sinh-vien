<?php
// ===== header.php: phần đầu trang dùng chung (menu, ô tìm kiếm, thông báo) =====
// Người phụ trách: Hân. Đây là bản khung để các trang chạy được; Hân hoàn thiện sau.
require_once __DIR__ . '/config.php';
$page_title = $page_title ?? 'Thực đơn';
$cart_n = array_sum($_SESSION['cart'] ?? []);   // tổng số phần ăn trong giỏ
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($page_title) ?> | Bếp Sinh Viên</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>

<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="index.php">Bếp Sinh Viên</a>

        <!-- Ô tìm kiếm: gửi từ khóa q sang index.php -->
        <form class="search" action="index.php" method="get" role="search">
            <input type="search" name="q" value="<?= h($_GET['q'] ?? '') ?>" placeholder="Tìm món ăn..." aria-label="Tìm món ăn">
            <?php if (!empty($_GET['category'])): ?>
                <input type="hidden" name="category" value="<?= h($_GET['category']) ?>">
            <?php endif; ?>
            <button type="submit">Tìm</button>
        </form>

        <nav class="top-links">
            <?php if (is_logged_in()): ?>
                <span class="hello">Xin chào, <?= h($_SESSION['fullname'] ?? $_SESSION['username'] ?? '') ?></span>
                <a href="my_orders.php">Đơn của tôi</a>
                <a href="logout.php">Đăng xuất</a>
            <?php else: ?>
                <a href="login.php">Đăng nhập</a>
                <a href="register.php">Đăng ký</a>
            <?php endif; ?>
            <a class="cart-link" href="cart.php">
                Giỏ hàng
                <span class="cart-badge"><?= (int)$cart_n ?></span>
            </a>
        </nav>
    </div>
</header>

<?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
    <div class="admin-bar">
        <div class="container">
            <strong>Quản trị:</strong>
            <a href="admin_foods.php">Quản lý món</a>
            <a href="admin_users.php">Quản lý người dùng</a>
            <a href="admin_orders.php">Quản lý đơn</a>
            <a href="index.php">Xem trang khách</a>
        </div>
    </div>
<?php endif; ?>

<main class="container py-4">

<?php if (!empty($_SESSION['flash'])): ?>
    <div class="flash"><?= h($_SESSION['flash']) ?></div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
