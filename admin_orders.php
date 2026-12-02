
<?php
require_once __DIR__ . '/config.php';
require_admin();

$page_title = 'Quản lý đơn hàng';
$error = '';

// Các trạng thái đơn hàng
$statuses = [
    'Chờ duyệt'  => 'status-cho-duyet',
    'Đã duyệt'   => 'status-da-duyet',
    'Đang giao'  => 'status-dang-giao',
    'Hoàn thành' => 'status-hoan-thanh',
    'Đã hủy'     => 'status-da-huy'
];

// Chuyển trạng thái đúng thứ tự
$transitions = [
    'approve'  => ['Chờ duyệt', 'Đã duyệt'],
    'ship'     => ['Đã duyệt', 'Đang giao'],
    'complete' => ['Đang giao', 'Hoàn thành']
];

// Giữ CSRF có sẵn trong file gốc
if (empty($_SESSION['orders_csrf'])) {
    $_SESSION['orders_csrf'] = bin2hex(random_bytes(32));
}

// Đọc tham số lọc và tìm kiếm
$status_input = $_GET['status'] ?? '';
$status_filter = is_string($status_input) ? trim($status_input) : '';

if ($status_filter !== '' && !isset($statuses[$status_filter])) {
    $status_filter = '';
}

$q_input = $_GET['q'] ?? '';
$q = is_string($q_input) ? trim($q_input) : '';

$page_input = $_GET['page'] ?? 1;
$page = is_scalar($page_input) ? (int)$page_input : 1;

// Hàm tạo đường dẫn giữ lại bộ lọc
function admin_orders_url($params = [])
{
    global $status_filter, $q;

    $query = [];

    if ($status_filter !== '') {
        $query['status'] = $status_filter;
    }

    if ($q !== '') {
        $query['q'] = $q;
    }

    foreach ($params as $key => $value) {
        if ($value === '' || $value === null) {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }

    return 'admin_orders.php'
        . ($query ? '?' . http_build_query($query) : '');
}

// Xử lý thao tác của Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if (!is_string($token) ||
        !hash_equals($_SESSION['orders_csrf'], $token)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ.');
    }

    if (!$id || $id < 1) {
        $error = 'Mã đơn hàng không hợp lệ.';

    } elseif ($action === 'cancel') {

        // Giữ hàm hủy đơn và hoàn tồn kho của Lam
        $result = cancel_order($conn, $id, true);

        if ($result === true) {
            $_SESSION['flash'] = 'Hủy đơn hàng thành công.';
            header('Location: ' . admin_orders_url([
                'page' => $page
            ]));
            exit;
        }

        $error = is_string($result)
            ? $result
            : 'Không thể hủy đơn hàng.';

    } elseif (is_string($action) && isset($transitions[$action])) {

        [$old_status, $new_status] = $transitions[$action];

        // Chỉ cập nhật nếu trạng thái cũ phù hợp
        $stmt = $conn->prepare(
            'UPDATE orders
             SET status = ?
             WHERE id = ? AND status = ?'
        );

        $stmt->bind_param(
            'sis',
            $new_status,
            $id,
            $old_status
        );

        $stmt->execute();
        $changed = $stmt->affected_rows;
        $stmt->close();

        if ($changed > 0) {
            $_SESSION['flash'] = 'Đã cập nhật trạng thái đơn hàng.';
            header('Location: ' . admin_orders_url([
                'page' => $page
            ]));
            exit;
        }

        $error = 'Đơn hàng không tồn tại hoặc không ở trạng thái phù hợp.';

    } else {
        $error = 'Thao tác không hợp lệ.';
    }
}

// ========================================
// 1. ĐẾM SỐ ĐƠN THEO TRẠNG THÁI
// ========================================

$status_counts = array_fill_keys(array_keys($statuses), 0);
$total_all = 0;

$count_result = $conn->query(
    'SELECT status, COUNT(*) AS total
     FROM orders
     GROUP BY status'
);

while ($row = $count_result->fetch_assoc()) {
    $count = (int)$row['total'];
    $total_all += $count;

    if (array_key_exists($row['status'], $status_counts)) {
        $status_counts[$row['status']] = $count;
    }
}

// ========================================
// 2. TẠO ĐIỀU KIỆN WHERE CHUNG
// ========================================

$where = [];
$params = [];
$types = '';

if ($status_filter !== '') {
    $where[] = 'o.status = ?';
    $params[] = $status_filter;
    $types .= 's';
}

if ($q !== '') {
    // Tìm chính xác theo mã đơn, chấp nhận #15
    $search_id = ltrim($q, '#');

    if (ctype_digit($search_id) && $search_id !== '') {
        $where[] = 'o.id = ?';
        $params[] = (int)$search_id;
        $types .= 'i';
    } else {
        // Mã không hợp lệ thì không có kết quả
        $where[] = '1 = 0';
    }
}

$where_sql = $where
    ? ' WHERE ' . implode(' AND ', $where)
    : '';

// ========================================
// 3. ĐẾM ĐƠN SAU KHI LỌC
// ========================================

$stmt = $conn->prepare(
    'SELECT COUNT(*) AS total
     FROM orders o' . $where_sql
);

if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$total_filtered = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// ========================================
// 4. PHÂN TRANG 5 ĐƠN / TRANG
// ========================================

$pagination = paginate($total_filtered, 5, $page);

$page = $pagination['page'];
$pages = $pagination['pages'];
$offset = $pagination['offset'];
$per_page = $pagination['per_page'];

// ========================================
// 5. LẤY DANH SÁCH ĐƠN ĐÃ LỌC
// ========================================

$sql = '
    SELECT o.*, u.username
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
' . $where_sql . '
    ORDER BY o.created_at DESC, o.id DESC
    LIMIT ? OFFSET ?
';

$stmt = $conn->prepare($sql);

$list_params = $params;
$list_params[] = $per_page;
$list_params[] = $offset;

$stmt->bind_param($types . 'ii', ...$list_params);
$stmt->execute();

$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ========================================
// 6. LẤY CÁC MÓN CỦA 5 ĐƠN HIỆN TẠI
// ========================================

$order_items = [];

if (!empty($orders)) {
    $order_ids = array_map(
        function ($order) {
            return (int)$order['id'];
        },
        $orders
    );

    $placeholders = implode(
        ',',
        array_fill(0, count($order_ids), '?')
    );

    $item_sql = '
        SELECT order_id, food_name, price, quantity
        FROM order_details
        WHERE order_id IN (' . $placeholders . ')
        ORDER BY id ASC
    ';

    $stmt = $conn->prepare($item_sql);

    $item_types = str_repeat('i', count($order_ids));
    $stmt->bind_param($item_types, ...$order_ids);

    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($items as $item) {
        $order_id = (int)$item['order_id'];

        if (!isset($order_items[$order_id])) {
            $order_items[$order_id] = [];
        }

        $order_items[$order_id][] = $item;
    }
}

require __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Quản lý đơn hàng</h2>

    <a href="index.php" class="btn btn-success">
        &larr; Về trang chủ
    </a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger">
        <?= h($error) ?>
    </div>
<?php endif; ?>

<!-- =====================================
     BỘ LỌC TRẠNG THÁI
===================================== -->

<div class="card shadow-sm mb-4">
    <div class="card-body">

        <h5 class="mb-3">Lọc đơn hàng theo trạng thái</h5>

        <div class="d-flex flex-wrap gap-2 mb-4">

            <a
                href="<?= h(admin_orders_url([
                    'status' => '',
                    'page' => 1
                ])) ?>"
                class="btn btn-sm <?= $status_filter === ''
                    ? 'btn-primary'
                    : 'btn-outline-primary' ?>"
            >
                Tất cả (<?= $total_all ?>)
            </a>

            <?php foreach ($statuses as $status_name => $css_class): ?>

                <a
                    href="<?= h(admin_orders_url([
                        'status' => $status_name,
                        'page' => 1
                    ])) ?>"
                    class="btn btn-sm <?= $status_filter === $status_name
                        ? 'btn-primary'
                        : 'btn-outline-primary' ?>"
                >
                    <?= h($status_name) ?>
                    (<?= $status_counts[$status_name] ?>)
                </a>

            <?php endforeach; ?>

        </div>

        <!-- TÌM THEO MÃ ĐƠN -->

        <form method="get" action="admin_orders.php"
              class="row g-2 align-items-end">

            <?php if ($status_filter !== ''): ?>
                <input
                    type="hidden"
                    name="status"
                    value="<?= h($status_filter) ?>"
                >
            <?php endif; ?>

            <div class="col-md-8">
                <label for="q" class="form-label">
                    Tìm theo mã đơn hàng
                </label>

                <input
                    type="text"
                    id="q"
                    name="q"
                    class="form-control"
                    placeholder="Ví dụ: 15 hoặc #15"
                    value="<?= h($q) ?>"
                >
            </div>

            <div class="col-md-4 d-flex gap-2">

                <button type="submit" class="btn btn-primary">
                    Tìm kiếm
                </button>

                <a
                    href="admin_orders.php"
                    class="btn btn-outline-secondary"
                >
                    Xóa lọc
                </a>

            </div>
        </form>

    </div>
</div>

<!-- =====================================
     DANH SÁCH ĐƠN HÀNG
===================================== -->

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
        Danh sách đơn hàng
    </h4>

    <span class="text-muted">
        <?= $total_filtered ?> đơn
    </span>
</div>

<?php if (empty($orders)): ?>

    <div class="card shadow-sm">
        <div class="card-body text-center py-5">

            <h5>Không tìm thấy đơn hàng</h5>

            <p class="text-muted">
                Không có đơn hàng phù hợp với điều kiện tìm kiếm.
            </p>

            <a href="admin_orders.php" class="btn btn-primary">
                Xem tất cả đơn hàng
            </a>

        </div>
    </div>

<?php else: ?>

    <?php foreach ($orders as $order): ?>

        <?php
            $order_id = (int)$order['id'];
            $status = $order['status'];

            $status_class = $statuses[$status]
                ?? '';

            $details = $order_items[$order_id] ?? [];
        ?>

        <div class="card shadow-sm mb-4">

            <div class="card-body">

                <!-- TIÊU ĐỀ ĐƠN -->

                <div class="d-flex justify-content-between
                            align-items-center flex-wrap gap-2 mb-3">

                    <div>
                        <h5 class="mb-1">
                            Đơn hàng #<?= $order_id ?>
                        </h5>

                        <small class="text-muted">
                            Ngày đặt:
                            <?= h($order['created_at']) ?>
                        </small>
                    </div>

                    <span class="status-badge <?= h($status_class) ?>">
                        <?= h($status) ?>
                    </span>

                </div>

                <hr>

                <!-- THÔNG TIN KHÁCH HÀNG -->

                <div class="row g-2 mb-3">

                    <div class="col-md-6">
                        <strong>Khách hàng:</strong>
                        <?= h($order['customer_name']) ?>
                    </div>

                    <div class="col-md-6">
                        <strong>Tài khoản:</strong>
                        <?= h($order['username'] ?? 'Không có') ?>
                    </div>

                    <div class="col-md-6">
                        <strong>Số điện thoại:</strong>
                        <?= h($order['phone']) ?>
                    </div>

                    <div class="col-md-6">
                        <strong>Địa chỉ:</strong>
                        <?= h($order['address']) ?>
                    </div>

                </div>

                <!-- DANH SÁCH MÓN TRONG ĐƠN -->

                <h6 class="mb-3">Các món đã đặt</h6>

                <div class="table-responsive">

                    <table class="table table-bordered align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>Tên món</th>
                                <th class="text-center">Số lượng</th>
                                <th class="text-end">Đơn giá</th>
                                <th class="text-end">Thành tiền</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($details)): ?>

                                <tr>
                                    <td colspan="4" class="text-center text-muted">
                                        Không có chi tiết món ăn.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($details as $item): ?>

                                    <tr>
                                        <td>
                                            <?= h($item['food_name']) ?>
                                        </td>

                                        <td class="text-center">
                                            <?= (int)$item['quantity'] ?>
                                        </td>

                                        <td class="text-end">
                                            <?= money($item['price']) ?>
                                        </td>

                                        <td class="text-end">
                                            <?= money(
                                                $item['price']
                                                * $item['quantity']
                                            ) ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>

                <!-- TỔNG TIỀN -->

                <div class="text-end mb-3">

                    <h5 style="color: var(--red);">
                        Tổng tiền:
                        <?= money($order['total']) ?>
                    </h5>

                </div>

                <!-- NÚT THAO TÁC -->

                <div class="d-flex flex-wrap gap-2">

                    <?php if ($status === 'Chờ duyệt'): ?>

                        <form method="post"
                              action="<?= h(admin_orders_url([
                                  'page' => $page
                              ])) ?>">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= h($_SESSION['orders_csrf']) ?>">

                            <input type="hidden"
                                   name="action"
                                   value="approve">

                            <input type="hidden"
                                   name="id"
                                   value="<?= $order_id ?>">

                            <button type="submit" class="btn btn-primary">
                                Duyệt đơn
                            </button>

                        </form>

                    <?php endif; ?>

                    <?php if ($status === 'Đã duyệt'): ?>

                        <form method="post"
                              action="<?= h(admin_orders_url([
                                  'page' => $page
                              ])) ?>">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= h($_SESSION['orders_csrf']) ?>">

                            <input type="hidden"
                                   name="action"
                                   value="ship">

                            <input type="hidden"
                                   name="id"
                                   value="<?= $order_id ?>">

                            <button type="submit" class="btn btn-info">
                                Giao hàng
                            </button>

                        </form>

                    <?php endif; ?>

                    <?php if ($status === 'Đang giao'): ?>

                        <form method="post"
                              action="<?= h(admin_orders_url([
                                  'page' => $page
                              ])) ?>">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= h($_SESSION['orders_csrf']) ?>">

                            <input type="hidden"
                                   name="action"
                                   value="complete">

                            <input type="hidden"
                                   name="id"
                                   value="<?= $order_id ?>">

                            <button type="submit" class="btn btn-success">
                                Hoàn thành
                            </button>

                        </form>

                    <?php endif; ?>

                    <?php if (in_array(
                        $status,
                        ['Chờ duyệt', 'Đã duyệt'],
                        true
                    )): ?>

                        <form method="post"
                              action="<?= h(admin_orders_url([
                                  'page' => $page
                              ])) ?>">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= h($_SESSION['orders_csrf']) ?>">

                            <input type="hidden"
                                   name="action"
                                   value="cancel">

                            <input type="hidden"
                                   name="id"
                                   value="<?= $order_id ?>">

                            <button
                                type="submit"
                                class="btn btn-outline-danger"
                                onclick="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?')"
                            >
                                Hủy đơn
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            </div>
        </div>

    <?php endforeach; ?>

    <!-- =====================================
         PHÂN TRANG
    ===================================== -->

    <div class="mt-4">

        <?= pagination_html(
            $page,
            $pages,
            array_filter([
                'status' => $status_filter,
                'q' => $q
            ], function ($value) {
                return $value !== '';
            })
        ) ?>

    </div>

<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
