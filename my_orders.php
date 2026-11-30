
<?php
require_once __DIR__ . '/config.php';
require_login();

$user_id = (int)$_SESSION['user_id'];
$error = '';

// Tao token để bao ve thao tac huy don
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Xu ly huy don
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = filter_var(
        $_POST['order_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Yêu cầu không hợp lệ.';
    } elseif (!$order_id || $order_id < 1) {
        $error = 'Mã đơn hàng không hợp lệ.';
    } else {
        // Chi duoc huy don cua chinh minh
        $stmt = $conn->prepare(
            "SELECT id, status FROM orders
             WHERE id = ? AND user_id = ?"
        );
        $stmt->bind_param('ii', $order_id, $user_id);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$order) {
            $error = 'Không tìm thấy đơn hàng.';
        } elseif ($order['status'] !== 'Chờ duyệt') {
            $error = 'Chỉ được hủy đơn đang chờ duyệt.';
        } else {
            // Cap nhat an toan, tranh huy don da duyet
            $stmt = $conn->prepare(
                "UPDATE orders
                 SET status = 'Đã hủy'
                 WHERE id = ?
                   AND user_id = ?
                   AND status = 'Chờ duyệt'"
            );
            $stmt->bind_param('ii', $order_id, $user_id);
            $stmt->execute();
            $changed = $stmt->affected_rows;
            $stmt->close();

            if ($changed === 1) {
                $_SESSION['flash'] = 'Hủy đơn hàng thành công.';
                header('Location: my_orders.php');
                exit;
            }

            $error = 'Không thể hủy đơn hàng này.';
        }
    }
}

// Phan trang: 5 don moi trang
$per_page = 5;

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE user_id = ?"
);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$pages = max(1, (int)ceil($total / $per_page));
$page = filter_var(
    $_GET['page'] ?? 1,
    FILTER_VALIDATE_INT
);

$page = $page ? max(1, min($page, $pages)) : 1;
$offset = ($page - 1) * $per_page;

// Lay don hang moi nhat
$stmt = $conn->prepare(
    "SELECT id, customer_name, address, phone,
            total, status, created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC
     LIMIT ? OFFSET ?"
);

$stmt->bind_param('iii', $user_id, $per_page, $offset);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = 'Đơn hàng của tôi';
require_once __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Đơn hàng của tôi</h2>

    <a href="index.php" class="btn btn-success">
        &larr; Về trang chủ
    </a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger">
        <?= h($error) ?>
    </div>
<?php endif; ?>

<?php if (empty($orders)): ?>

    <div class="alert alert-info">
        Bạn chưa có đơn hàng nào.
        <a href="index.php">Đặt món ngay</a>
    </div>

<?php else: ?>

    <?php foreach ($orders as $order): ?>

        <div class="card mb-4 shadow-sm">
            <div class="card-body">

                <div class="d-flex justify-content-between
                            align-items-center mb-3">
                    <h5 class="mb-0">
                        Đơn hàng #<?= (int)$order['id'] ?>
                    </h5>

                    <?php
                    $status = $order['status'];

                    $badge_class = match ($status) {
                        'Chờ duyệt' => 'bg-warning text-dark',
                        'Đã duyệt' => 'bg-primary',
                        'Đang giao' => 'bg-info text-dark',
                        'Hoàn thành' => 'bg-success',
                        'Đã hủy' => 'bg-danger',
                        default => 'bg-secondary'
                    };
                    ?>

                    <span class="badge <?= $badge_class ?>">
                        <?= h($status) ?>
                    </span>
                </div>

                <p>
                    <strong>Ngày đặt:</strong>
                    <?= h($order['created_at']) ?>
                </p>

                <p>
                    <strong>Người nhận:</strong>
                    <?= h($order['customer_name']) ?>
                </p>

                <p>
                    <strong>Địa chỉ:</strong>
                    <?= h($order['address']) ?>
                </p>

                <p>
                    <strong>Số điện thoại:</strong>
                    <?= h($order['phone']) ?>
                </p>

                <h6>Danh sách món ăn:</h6>

                <?php
                $order_id = (int)$order['id'];

                $detail_stmt = $conn->prepare(
                    "SELECT food_name, price, quantity
                     FROM order_details
                     WHERE order_id = ?"
                );

                $detail_stmt->bind_param('i', $order_id);
                $detail_stmt->execute();

                $details = $detail_stmt
                    ->get_result()
                    ->fetch_all(MYSQLI_ASSOC);

                $detail_stmt->close();
                ?>

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Tên món</th>
                                <th>Số lượng</th>
                                <th>Đơn giá</th>
                                <th>Thành tiền</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($details as $item): ?>
                                <tr>
                                    <td>
                                        <?= h($item['food_name']) ?>
                                    </td>
                                    <td>
                                        <?= (int)$item['quantity'] ?>
                                    </td>
                                    <td>
                                        <?= money($item['price']) ?>
                                    </td>
                                    <td>
                                        <?= money(
                                            $item['price'] *
                                            $item['quantity']
                                        ) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <h5 class="text-end mt-3">
                    Tổng tiền:
                    <?= money($order['total']) ?>
                </h5>

                <?php if ($status === 'Chờ duyệt'): ?>
                    <form method="POST"
                          class="text-end mt-3"
                          onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?');">

                        <input type="hidden"
                               name="order_id"
                               value="<?= $order_id ?>">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= h($_SESSION['csrf_token']) ?>">

                        <button type="submit"
                                class="btn btn-outline-danger">
                            Hủy đơn hàng
                        </button>
                    </form>
                <?php endif; ?>

            </div>
        </div>

    <?php endforeach; ?>

    <?php if ($pages > 1): ?>
        <nav aria-label="Phân trang đơn hàng">
            <ul class="pagination justify-content-center">

                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link"
                           href="my_orders.php?page=<?= $i ?>">
                            <?= $i ?>
                        </a>
                    </li>
                <?php endfor; ?>

            </ul>
        </nav>
    <?php endif; ?>

<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
