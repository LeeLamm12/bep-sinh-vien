<?php
// ===== index.php: TRANG GIỮ CHỖ =====
// Người phụ trách: Kiệt. File này sẽ được viết lại hoàn toàn thành trang danh sách món
// (tìm kiếm, lọc loại, phân trang). Hiện chỉ để kiểm tra kết nối CSDL sau khi import.
require_once __DIR__ . '/config.php';
$page_title = 'Trang chủ';
require_once __DIR__ . '/header.php';

$n_foods = $conn->query('SELECT COUNT(*) AS n FROM foods')->fetch_assoc()['n'];
$n_users = $conn->query('SELECT COUNT(*) AS n FROM users')->fetch_assoc()['n'];
?>

<h1 class="page-title">Bếp Sinh Viên</h1>

<div class="panel">
    <h2>Khung dự án đã chạy</h2>
    <p>Kết nối CSDL thành công: <strong><?= (int)$n_foods ?></strong> món, <strong><?= (int)$n_users ?></strong> tài khoản.</p>
    <p class="mb-0 text-muted">Đây chỉ là trang giữ chỗ. Kiệt sẽ viết lại thành trang danh sách món.</p>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
