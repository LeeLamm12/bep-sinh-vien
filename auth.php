<?php
// ===== auth.php: đăng nhập và phân quyền =====
// Người phụ trách: Khang.
// Đây mới là KHUNG. Sau khi đăng nhập, session có:
//   $_SESSION['user_id'], $_SESSION['username'], $_SESSION['fullname'], $_SESSION['role']  ('user' hoặc 'admin')

// Đã đăng nhập chưa?
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

// Gọi đầu trang cần đăng nhập: chưa đăng nhập thì chuyển sang login.php
function require_login() {
    // TODO (Khang)
}

// Gọi đầu trang quản trị: chưa đăng nhập thì sang login.php;
// đã đăng nhập nhưng không phải admin thì báo 403 "Bạn không có quyền"
function require_admin() {
    // TODO (Khang)
}
