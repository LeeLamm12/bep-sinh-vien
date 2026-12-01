<?php
// ===== config.php: kết nối CSDL + session + hàm dùng chung =====
// Người phụ trách: Lam.
// Mọi file PHP khác đều bắt đầu bằng:  require_once __DIR__ . '/config.php';

// Không hiện lỗi cho người dùng, chỉ ghi vào file log
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Bật session: đăng nhập, giỏ hàng và thông báo đều lưu trong $_SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cho mysqli báo lỗi bằng ngoại lệ (để dùng được try/catch, rollback)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Thông tin kết nối (XAMPP mặc định: user root, mật khẩu để trống)
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'food_shop';

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
} catch (mysqli_sql_exception $e) {
    die('Kết nối CSDL thất bại: ' . $e->getMessage() . '. Hãy kiểm tra MySQL đã bật và đã import database.sql chưa.');
}
$conn->set_charset('utf8mb4');   // để hiển thị tiếng Việt đúng

// Các loại món (chữ phải trùng đúng với cột category trong bảng foods)
$CATEGORIES = ['Ăn sáng', 'Ăn trưa', 'Ăn chiều', 'Đồ uống'];

// ---------- Hàm tiện ích ----------

// In chuỗi ra HTML một cách an toàn
function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Định dạng tiền: 35000 -> 35.000đ
function money($n) {
    return number_format((float)$n, 0, ',', '.') . 'đ';
}

// Nạp các file hàm dùng chung (đặt cuối file để đã có $conn)
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
