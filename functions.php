<?php
// ===== functions.php: hàm dùng chung =====
// Người phụ trách: Lam.

/**
 * Tính thông tin phân trang.
 * $total    : tổng số dòng
 * $per_page : số dòng mỗi trang
 * $page     : số trang người dùng gửi lên (có thể sai: âm, chữ, quá lớn)
 * Trả về mảng: ['page' => trang hợp lệ, 'pages' => tổng số trang,
 *               'offset' => vị trí bắt đầu để dùng cho LIMIT/OFFSET, 'per_page' => số dòng mỗi trang]
 * LIMIT lấy tối đa bao nhiêu dòng
 * OFFSET bỏ qua bao nhiêu dòng
 */
function paginate($total, $per_page, $page) {
    $per_page = max(1, (int)$per_page);               // mỗi trang ít nhất 1 dòng
    $total    = max(0, (int)$total);
    $pages    = max(1, (int)ceil($total / $per_page)); // tổng số trang, làm tròn lên, luôn có ít nhất 1 trang

    $page = (int)$page;                               // 'abc' thành 0, '-5' thành -5
    if ($page < 1) {
        $page = 1;                                    // nhỏ hơn 1 thì về trang đầu
    }
    if ($page > $pages) {
        $page = $pages;                               // quá lớn thì về trang cuối
    }

    return [
        'page'     => $page,
        'pages'    => $pages,
        'offset'   => ($page - 1) * $per_page,        // dùng cho: LIMIT ? OFFSET ?
        'per_page' => $per_page,
    ];
}

/**
 * In thanh phân trang (Bootstrap) và giữ nguyên các tham số lọc.
 * $page   : trang hiện tại
 * $pages  : tổng số trang
 * $params : mảng tham số cần giữ trên đường dẫn, ví dụ ['q' => 'com', 'category' => 'Ăn trưa']
 * Trả về chuỗi HTML để in ra trang (dùng lệnh echo). Chỉ có 1 trang thì trả về chuỗi rỗng.
 */
function pagination_html($page, $pages, $params = []) {
    if ($pages <= 1) {
        return '';
    } // Chỉ có 1 trang thì không cần phân trang
    
    unset($params['page']);                           // tham số page sẽ được gắn lại cho từng liên kết (1, 2, 3...) nên xóa đi nếu có
    $params = array_filter($params, function ($v) {   // 
        return $v !== '' && $v !== null;              // bỏ sort bị rỗng, null, '' để đường dẫn gọn
    });


    // Tạo đường dẫn cho trang số $p: giữ q, category... và thêm page=$p
    $link = function ($p) use ($params) {
        $params['page'] = $p;
        return '?' . http_build_query($params);
    }; // Gọi $link(2) trả về kiểu ?q=com&page=2

    $html = '<nav aria-label="Phân trang"><ul class="pagination justify-content-center">';

    $off = ($page <= 1) ? ' disabled' : ''; // Toán tử 3 ngôi, nếu $page <= 1 thì $off = ' disabled', ngược lại $off = '' (nếu đang ở trang đầu thì thêm class disabled cho nút trước, không thì để rỗng, nút sau làm ngược lại ở trang cuối)
    $html .= '<li class="page-item' . $off . '"><a class="page-link" href="' . h($link($page - 1)) . '">Trước</a></li>';

    for ($i = 1; $i <= $pages; $i++) {
        $on = ($i == $page) ? ' active' : '';
        $html .= '<li class="page-item' . $on . '"><a class="page-link" href="' . h($link($i)) . '">' . $i . '</a></li>';
    } // vòng lặp in ra các trang 1, 2, 3... và đánh dấu trang hiện tại bằng class active

    $off = ($page >= $pages) ? ' disabled' : '';
    $html .= '<li class="page-item' . $off . '"><a class="page-link" href="' . h($link($page + 1)) . '">Sau</a></li>';

    $html .= '</ul></nav>'; // đóng thẻ ul, nav
    return $html;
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
    $order_id = (int)$order_id;

    // Xem đơn có tồn tại không (để báo lỗi rõ ràng)
    $stmt = $conn->prepare('SELECT status FROM orders WHERE id = ?');
    $stmt->bind_param('i', $order_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    if (!$order) {
        return 'Không tìm thấy đơn hàng.';
    }

    // Trạng thái nào thì được hủy
    if ($is_admin) {
        $sql = "UPDATE orders SET status = 'Đã hủy' WHERE id = ? AND status IN ('Chờ duyệt', 'Đã duyệt')";
    } else {
        $sql = "UPDATE orders SET status = 'Đã hủy' WHERE id = ? AND status = 'Chờ duyệt'";
    }

    $conn->begin_transaction();
    try {
        // Bước 1: đổi trạng thái. Điều kiện trạng thái nằm ngay trong câu UPDATE
        // nên nếu hai người cùng bấm hủy thì chỉ một người thành công (không cộng tồn hai lần).
        $upd = $conn->prepare($sql);
        $upd->bind_param('i', $order_id);
        $upd->execute();
        if ($upd->affected_rows === 0) { // không có dòng nào bị đổi trạng thái (Vì đã được đổi rồi), nghĩa là đơn đang ở trạng thái không được hủy
            $conn->rollback();
            return 'Đơn đang ở trạng thái "' . $order['status'] . '" nên không thể hủy.';
        }

        // Bước 2: cộng lại số lượng từng món vào kho
        $get = $conn->prepare('SELECT food_id, quantity FROM order_details WHERE order_id = ?');
        $get->bind_param('i', $order_id);
        $get->execute();
        $details = $get->get_result()->fetch_all(MYSQLI_ASSOC);

        $back = $conn->prepare('UPDATE foods SET stock = stock + ? WHERE id = ?');
        foreach ($details as $d) {
            $q   = (int)$d['quantity'];
            $fid = (int)$d['food_id'];
            $back->bind_param('ii', $q, $fid);
            $back->execute();
        }

        $conn->commit();   // cả hai bước đều xong mới lưu
        return true;
    } catch (Throwable $e) {
        $conn->rollback(); // có lỗi thì hoàn tác cả hai bước
        return 'Không hủy được đơn, vui lòng thử lại.';
    }
}

// Ghi giá trị biến vào file log (không in ra trang)
// Mảng/object dùng print_r cho dễ đọc, còn lại dùng var_export để thấy rõ kiểu
function dbg($label, $value) {
    if (is_array($value) || is_object($value)) {
        $text = print_r($value, true);
    } else {
        $text = var_export($value, true);
    }
    error_log('[DBG] ' . $label . ' = ' . $text);
}