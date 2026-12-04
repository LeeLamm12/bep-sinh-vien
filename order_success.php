<?php
// ===== order_success.php: thông báo đặt hàng thành công =====
// Người phụ trách: Lam.
require_once __DIR__ . '/config.php';
require_login();
$user_id = (int)($_SESSION['user_id'] ?? 0); // Lấy id người dùng từ session, nếu không có thì mặc định 0
$id      = (int)($_GET['id'] ?? 0);          // Lấy từ session, nên khách không giả được 

// Chỉ cho xem đơn CỦA CHÍNH MÌNH (có user_id trong điều kiện), tránh dò mã đơn của người khác
$stmt = $conn->prepare('SELECT id, customer_name, address, phone, total, status FROM orders WHERE id = ? AND user_id = ?');
$stmt->bind_param('ii', $id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc(); // trả về mảng 1 chiều (assoc) hoặc null nếu không có
if (!$order) {
    header('Location: index.php');
    exit;
}

// Các món trong đơn
$stmt = $conn->prepare('SELECT food_name, price, quantity FROM order_details WHERE order_id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$order_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); // trả về mảng 2 chiều (assoc) hoặc [] nếu không có

$page_title = 'Đặt hàng thành công';
require_once __DIR__ . '/header.php';
?>

<div class="success-box">
    <h1>Đặt hàng thành công!</h1>
    <p>Cảm ơn <strong><?= h($order['customer_name']) ?></strong>. Mã đơn của bạn là <strong>#<?= (int)$order['id'] ?></strong>.
       Trạng thái: <strong><?= h($order['status']) ?></strong>.</p>

    <div class="summary">
        <?php foreach ($order_items as $d): ?>
            <div class="summary-line">
                <span><?= h($d['food_name']) ?> × <?= (int)$d['quantity'] ?></span>
                <span><?= money($d['price'] * $d['quantity']) ?></span>
            </div>
        <?php endforeach; ?>
        <div class="summary-total">
            <span>Tổng tiền</span>
            <strong><?= money($order['total']) ?></strong>
        </div>
        <p class="success-note">Giao đến: <?= h($order['address']) ?> · SĐT <?= h($order['phone']) ?></p>
    </div>

    <div class="success-actions">
        <a class="btn-add" href="my_orders.php">Xem đơn của tôi</a>
        <a class="btn-view" href="index.php">Tiếp tục xem thực đơn</a>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
