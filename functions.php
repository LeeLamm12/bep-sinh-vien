<?php
// ===== functions.php: hàm dùng chung =====
// Người phụ trách: Lam.
// Đây mới là KHUNG: mọi người cứ gọi đúng tên hàm và đúng kiểu trả về dưới đây.
// Lam sẽ viết nội dung thật (các chỗ có TODO).

/**
 * Tính thông tin phân trang.
 * $total    : tổng số dòng
 * $per_page : số dòng mỗi trang
 * $page     : số trang người dùng gửi lên (có thể sai: âm, chữ, quá lớn)
 * Trả về mảng: ['page' => trang hợp lệ, 'pages' => tổng số trang,
 *               'offset' => vị trí bắt đầu để dùng cho LIMIT/OFFSET, 'per_page' => số dòng mỗi trang]
 */
function paginate($total, $per_page, $page) {
    // TODO (Lam): pages = làm tròn lên (total / per_page); ép page về khoảng 1..pages; offset = (page - 1) * per_page
    return ['page' => 1, 'pages' => 1, 'offset' => 0, 'per_page' => (int)$per_page];
}

/**
 * In thanh phân trang (Bootstrap) và giữ nguyên các tham số lọc.
 * $page   : trang hiện tại
 * $pages  : tổng số trang
 * $params : mảng tham số cần giữ trên đường dẫn, ví dụ ['q' => 'com', 'category' => 'Ăn trưa']
 * Trả về chuỗi HTML để in ra trang (dùng lệnh echo).
 */
function pagination_html($page, $pages, $params = []) {
    // TODO (Lam)
    return '';
}

/**
 * Hủy đơn hàng và cộng lại tồn kho (trong một transaction).
 * $order_id : mã đơn cần hủy
 * $is_admin : true nếu admin hủy (được hủy khi Chờ duyệt hoặc Đã duyệt);
 *             false nếu khách hủy (chỉ được hủy khi Chờ duyệt)
 * Trả về: true nếu hủy thành công, ngược lại trả về CHUỖI báo lỗi để hiện cho người dùng.
 * Lưu ý: nơi gọi phải tự kiểm tra đơn có thuộc người đang đăng nhập (khi là khách).
 */
function cancel_order($conn, $order_id, $is_admin) {
    // TODO (Lam)
    return 'Hàm cancel_order() chưa được cài đặt.';
}
