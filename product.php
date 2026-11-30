
<?php
// ===== product.php: Trang chi tiết món ăn =====
require_once __DIR__ . '/config.php';

$page_title = 'Chi tiết món ăn';

// Lấy ID món ăn từ URL
$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);

$food = null;

if ($id && $id > 0) {
    // Chỉ lấy món đang được bán
    $sql = "SELECT id, name, category, price, image, description, stock
            FROM foods
            WHERE id = ? AND is_hidden = 0
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $food = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

require_once __DIR__ . '/header.php';
?>

<?php if (!$food): ?>

    <div class="empty">
        <h2>Không tìm thấy món ăn</h2>
        <p>Món ăn không tồn tại hoặc hiện đang tạm ngưng bán.</p>
        <a href="index.php" class="btn-add">
            Quay lại thực đơn
        </a>
    </div>

<?php else: ?>

    <a href="index.php" class="back-link">
        ← Quay lại thực đơn
    </a>

    <section class="detail">

        <!-- Hình ảnh món ăn -->
        <div class="detail-img">

            <?php if (!empty($food['image'])): ?>

                <img
                    src="<?= h($food['image']) ?>"
                    alt="<?= h($food['name']) ?>"
                >

            <?php else: ?>

                <div class="img-empty">
                    Chưa có ảnh
                </div>

            <?php endif; ?>

        </div>

        <!-- Thông tin món ăn -->
        <div class="detail-info">

            <span class="tag">
                <?= h($food['category']) ?>
            </span>

            <h1><?= h($food['name']) ?></h1>

            <p class="detail-price">
                <?= money($food['price']) ?>
            </p>

            <p class="detail-desc">
                <?= nl2br(h($food['description'] ?: 'Chưa có mô tả cho món ăn này.')) ?>
            </p>

            <p>
                <strong>Tình trạng:</strong>

                <?php if ((int)$food['stock'] > 0): ?>
                    <span class="text-success">Còn hàng</span>
                <?php else: ?>
                    <span class="text-danger">Hết hàng</span>
                <?php endif; ?>

            </p>

            <p>
                <strong>Số lượng còn lại:</strong>
                <?= (int)$food['stock'] ?>
            </p>

            <div class="detail-actions">

                <?php if ((int)$food['stock'] > 0): ?>

                    <form action="cart.php" method="get" class="buy-form">

                        <input type="hidden" name="action" value="add">

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int)$food['id'] ?>"
                        >

                        <label for="qty">Số lượng:</label>

                        <input
                            type="number"
                            id="qty"
                            name="qty"
                            class="form-control"
                            value="1"
                            min="1"
                            max="<?= min(20, (int)$food['stock']) ?>"
                            required
                        >

                        <button type="submit" class="btn-add">
                            Thêm vào giỏ hàng
                        </button>

                    </form>

                <?php else: ?>

                    <button type="button" class="btn-add" disabled>
                        Hết hàng
                    </button>

                <?php endif; ?>

                <a href="index.php" class="btn-view btn-wide">
                    Tiếp tục xem món ăn
                </a>

            </div>

        </div>

    </section>

<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
