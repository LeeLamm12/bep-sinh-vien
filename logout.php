
<?php
require_once __DIR__ . '/config.php';

// Xóa toàn bộ dữ liệu đăng nhập và session
$_SESSION = [];

// Xóa cookie session nếu có
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Hủy session
session_destroy();

// Chuyển về trang chủ sau khi đăng xuất
header('Location: index.php');
exit;
