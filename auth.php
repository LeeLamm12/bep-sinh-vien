
<?php
// ===== auth.php: đăng nhập và phân quyền =====

// Kiểm tra người dùng đã đăng nhập chưa
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

// Yêu cầu đăng nhập
function require_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

// Yêu cầu quyền quản trị
function require_admin() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }

    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        exit("403 - Bạn không có quyền truy cập!");
    }
}
