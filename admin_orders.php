<?php
require_once __DIR__ . '/config.php';
require_admin();

$page_title = 'Quản lý đơn hàng';
$error = '';

// Luồng trạng thái: thao tác => [trạng thái cũ, trạng thái mới]
$transitions = [
    'approve'  => ['Chờ duyệt', 'Đã duyệt'],
    'ship'     => ['Đã duyệt',  'Đang giao'],
    'complete' => ['Đang giao', 'Hoàn thành'],
];

if (empty($_SESSION['orders_csrf'])) {
    $_SESSION['orders_csrf'] = bin2hex(random_bytes(32));
}

// Xử lý thao tác Admin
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
        // Hàm dùng chung của Lam xử lý hủy và hoàn tồn kho
        $result = cancel_order($conn, $id, true);

        if ($result === true) {
            $_SESSION['flash'] = 'Hủy đơn hàng thành công.';
            header('Location: admin_orders.php');
            exit;
        }

        $error = is_string($result)
            ? $result
            : 'Không thể hủy đơn hàng.';

    } elseif (is_string($action) && isset($transitions[$action])) {
        [$old_status, $new_status] = $transitions[$action];

        // Điều kiện trạng thái cũ nằm ngay trong UPDATE để tránh nhảy bước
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
            header('Location: admin_orders.php');
            exit;
        }

        $error = 'Đơn hàng không tồn tại hoặc không ở trạng thái phù hợp.';
    } else {
        $error = 'Thao tác không hợp lệ.';
    }
}

// Lấy toàn bộ đơn hàng
$orders = $conn->query(
    'SELECT o.*, u.username
     FROM orders o
     LEFT JOIN users u ON o.user_id = u.id
     ORDER BY o.created_at DESC, o.id DESC'
)->fetch_all(MYSQLI_ASSOC);

// Lấy chi tiết đơn được chọn
$selected_order = null;
$details = [];

if (isset($_GET['view'])) {
    $view_id = filter_var($_GET['view'], FILTER_VALIDATE_INT);

    if ($view_id && $view_id > 0) {
        $stmt = $conn->prepare(
            'SELECT o.*, u.username
             FROM orders o
             LEFT JOIN users u ON o.user_id = u.id
             WHERE o.id = ?'
        );

        $stmt->bind_param('i', $view_id);
        $stmt->execute();
        $selected_order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($selected_order) {
            $stmt = $conn->prepare(
                'SELECT food_name, price, quantity
                 FROM order_details
                 WHERE order_id = ?
                 ORDER BY id'
            );

            $stmt->bind_param('i', $view_id);
            $stmt->execute();
            $details = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        } else {
            $error = 'Không tìm thấy đơn hàng.';
        }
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
    <div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>

<?php if ($selected_order): ?>
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <h4>Chi tiết đơn #<?= (int)$selected_order['id'] ?></h4>
                <a href="admin_orders.php" class="btn btn-secondary btn-sm">
                    Đóng
                </a>
            </div>

            <p>
                <strong>Khách hàng:</strong>
                <?= h($selected_order['customer_name']) ?>
            </p>

            <p>
                <strong>Tài khoản:</strong>
                <?= h($selected_order['username'] ?? 'Không có') ?>
            </p>

            <p>
                <strong>Số điện thoại:</strong>
                <?= h($selected_order['phone']) ?>
            </p>

            <p>
                <strong>Địa chỉ:</strong>
                <?= h($selected_order['address']) ?>
            </p>

            <p>
                <strong>Trạng thái:</strong>
                <?= h($selected_order['status']) ?>
            </p>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Tên món</th>
                            <th>Đơn giá</th>
                            <th>Số lượng</th>
                            <th>Thành tiền</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($details as $item): ?>
                            <tr>
                                <td><?= h($item['food_name']) ?></td>
                                <td><?= money($item['price']) ?></td>
                                <td><?= (int)$item['quantity'] ?></td>
                                <td>
                                    <?= money($item['price'] * $item['quantity']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h5 class="text-end">
                Tổng tiền: <?= money($selected_order['total']) ?>
            </h5>
        </div>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <h4 class="mb-3">
            Danh sách đơn hàng (<?= count($orders) ?>)
        </h4>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Ngày đặt</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php
                            $status = $order['status'];
                        ?>
                        <tr>
                            <td>#<?= (int)$order['id'] ?></td>
                            <td><?= h($order['customer_name']) ?></td>
                            <td><?= h($order['created_at']) ?></td>
                            <td><?= money($order['total']) ?></td>

                            <td>
                                <?php if ($status === 'Chờ duyệt'): ?>
                                    <span class="badge bg-warning text-dark">
                                        Chờ duyệt
                                    </span>
                                <?php elseif ($status === 'Đã duyệt'): ?>
                                    <span class="badge bg-primary">
                                        Đã duyệt
                                    </span>
                                <?php elseif ($status === 'Đang giao'): ?>
                                    <span class="badge bg-info text-dark">
                                        Đang giao
                                    </span>
                                <?php elseif ($status === 'Hoàn thành'): ?>
                                    <span class="badge bg-success">
                                        Hoàn thành
                                    </span>
                                <?php elseif ($status === 'Đã hủy'): ?>
                                    <span class="badge bg-danger">
                                        Đã hủy
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">
                                        <?= h($status) ?>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="d-flex gap-2 flex-wrap">
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="admin_orders.php?view=<?= (int)$order['id'] ?>">
                                        Chi tiết
                                    </a>

                                    <?php if ($status === 'Chờ duyệt'): ?>
                                        <form method="post">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= h($_SESSION['orders_csrf']) ?>">
                                            <input type="hidden" name="action"
                                                   value="approve">
                                            <input type="hidden" name="id"
                                                   value="<?= (int)$order['id'] ?>">
                                            <button class="btn btn-sm btn-primary">
                                                Duyệt
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($status === 'Đã duyệt'): ?>
                                        <form method="post">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= h($_SESSION['orders_csrf']) ?>">
                                            <input type="hidden" name="action"
                                                   value="ship">
                                            <input type="hidden" name="id"
                                                   value="<?= (int)$order['id'] ?>">
                                            <button class="btn btn-sm btn-info">
                                                Giao hàng
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($status === 'Đang giao'): ?>
                                        <form method="post">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= h($_SESSION['orders_csrf']) ?>">
                                            <input type="hidden" name="action"
                                                   value="complete">
                                            <input type="hidden" name="id"
                                                   value="<?= (int)$order['id'] ?>">
                                            <button class="btn btn-sm btn-success">
                                                Hoàn thành
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (in_array(
                                        $status,
                                        ['Chờ duyệt', 'Đã duyệt'],
                                        true
                                    )): ?>
                                        <form method="post">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= h($_SESSION['orders_csrf']) ?>">
                                            <input type="hidden" name="action"
                                                   value="cancel">
                                            <input type="hidden" name="id"
                                                   value="<?= (int)$order['id'] ?>">

                                            <button class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?')">
                                                Hủy
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
