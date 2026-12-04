<?php
require_once __DIR__ . '/config.php'; // nạp config.php để có $conn, session_start(), require_login()...

$logged   = !empty($_SESSION['user_id']);                     // đúng nếu đã đăng nhập
$is_admin = $logged && ($_SESSION['role'] ?? '') === 'admin'; // đúng nếu đã đăng nhập và là admin
$cart_qty = array_sum($_SESSION['cart'] ?? []);               // tổng số phần ăn trong giỏ
$title    = $page_title ?? 'Bếp Sinh Viên';                   // tiêu đề trang, mặc định là "Bếp Sinh Viên"
$full_width = $full_width ?? false;                           // đúng nếu muốn <main> giãn ra hết chiều ngang, không có container
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <!-- viewport cho co giãn đúng trên điện thoại -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- viết tắt của echo và h() -->
    <title><?= h($title) ?> - Bếp Sinh Viên</title>
    <!-- Bootstrap nạp từ CDN (trên mạng) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>" rel="stylesheet">
</head>
<!-- d-flex flex-column min-vh-100: để <main> giãn ra, đẩy footer xuống sát đáy -->
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= $is_admin ? 'admin_orders.php' : 'index.php' ?>">Bếp Sinh Viên</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav ms-auto align-items-lg-center">
            <?php if (!$logged): ?>
                <li class="nav-item"><a class="nav-link" href="login.php">Đăng nhập</a></li>
                <li class="nav-item"><a class="nav-link" href="register.php">Đăng ký</a></li>
            <?php elseif ($is_admin): ?>
                <li class="nav-item"><a class="nav-link" href="admin_foods.php">Quản lý món</a></li>
                <li class="nav-item"><a class="nav-link" href="admin_users.php">Quản lý người dùng</a></li>
                <li class="nav-item"><a class="nav-link" href="admin_orders.php">Quản lý đơn</a></li>
                <li class="nav-item"><a class="nav-link" href="logout.php">Đăng xuất</a></li>
            <?php else: ?>
                <li class="nav-item"><span class="nav-link">Xin chào, <?= h($_SESSION['fullname'] ?? $_SESSION['username']) ?></span></li>
                <li class="nav-item"><a class="nav-link" href="my_orders.php">Đơn của tôi</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="cart.php">Giỏ hàng <span class="badge bg-warning text-dark"><?= (int)$cart_qty ?></span></a>
                </li>
                <li class="nav-item"><a class="nav-link" href="logout.php">Đăng xuất</a></li>
            <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Nơi mở thẻ main, footer.php là nơi đóng thẻ này -->
<main class="flex-grow-1 <?= $full_width ? '' : 'container' ?> my-4">
<?php
// Thông báo 1 lần: hiện xong thì xóa khỏi session
if (!empty($_SESSION['flash'])) {
    echo '<div class="container"><div class="alert alert-info alert-dismissible fade show">' . h($_SESSION['flash']) .
         '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>';
    unset($_SESSION['flash']);
}
?>
