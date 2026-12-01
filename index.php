<?php
// ===== index.php: Trang danh sách món ăn =====
require_once __DIR__ . '/config.php';

// Tiêu đề trang
$page_title = 'Trang chủ';
$full_width = true;

// Nhận dữ liệu tìm kiếm và lọc
$q = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');

// Chỉ chấp nhận danh mục có trong danh sách
if (!in_array($category, $CATEGORIES, true)) {
    $category = '';
}

// Số món mỗi trang
$per_page = 8;

// Nhận số trang
$current_page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
if ($current_page === false || $current_page < 1) {
    $current_page = 1;
}

// Điều kiện tìm kiếm
$search = '%' . $q . '%';

$where = " WHERE is_hidden = 0
           AND name LIKE ?
           AND (? = '' OR category = ?) ";

// Đếm tổng số món
$count_sql = "SELECT COUNT(*) AS total FROM foods" . $where;

$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param("sss", $search, $category, $category);
$count_stmt->execute();

$total = (int)$count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

// Tính phân trang bằng hàm dùng chung của Lam
$page_info = paginate($total, $per_page, $current_page);

$page = $page_info['page'];
$pages = $page_info['pages'];
$offset = $page_info['offset'];

// Lấy danh sách món ăn
$sql = "SELECT id, name, category, price, image, description, stock
        FROM foods"
        . $where .
        " ORDER BY id DESC
          LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "sssii",
    $search,
    $category,
    $category,
    $per_page,
    $offset
);

$stmt->execute();
$result = $stmt->get_result();

// Lưu danh sách món vào mảng
$foods = [];

while ($row = $result->fetch_assoc()) {
    $foods[] = $row;
}

$stmt->close();

// Nạp giao diện đầu trang
require_once __DIR__ . '/header.php';
?>

<!-- Banner -->
<section class="hero">
    <div>
        <h1>Bữa ngon mỗi ngày, giá sinh viên</h1>
        <p>
            Khám phá những món ăn thơm ngon, hấp dẫn
            với mức giá phù hợp dành cho sinh viên.
        </p>

        <!-- Ô tìm kiếm -->
        <form method="GET" action="index.php" class="search-form">
            <?php if ($category !== ''): ?>
                <input type="hidden" name="category" value="<?= h($category) ?>">
            <?php endif; ?>
            <input type="text" name="q" placeholder="Tìm món ăn..."
                   value="<?= h($q) ?>" autocomplete="off">
            <button type="submit">Tìm</button>
        </form>

        <div class="chips">
            <a href="index.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>"
               class="<?= $category === '' ? 'on' : '' ?>">
                Tất cả
            </a>

            <?php foreach ($CATEGORIES as $cat): ?>
                <a href="index.php?category=<?= urlencode($cat) ?>&q=<?= urlencode($q) ?>"
                   class="<?= $category === $cat ? 'on' : '' ?>">
                    <?= h($cat) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Danh sách món ăn -->
<section class="menu-section">

    <div class="result-bar">
        <h2>Danh sách món ăn</h2>

        <span class="result-count">
            Tìm thấy <?= $total ?> món ăn
        </span>

        <?php if ($q !== '' || $category !== ''): ?>
            <a class="result-clear" href="index.php">
                Xóa bộ lọc
            </a>
        <?php endif; ?>
    </div>

    <?php if (empty($foods)): ?>

        <div class="empty">
            <h2>Không tìm thấy món ăn</h2>
            <p>Không có món ăn phù hợp với nội dung tìm kiếm của bạn.</p>
            <a href="index.php" class="btn-add">
                Xem tất cả món ăn
            </a>
        </div>

    <?php else: ?>

        <div class="row g-4">

            <?php foreach ($foods as $food): ?>

                <div class="col-6 col-md-4 col-lg-3">

                    <article class="food-card">

                        <?php if (!empty($food['image'])): ?>
                            <img
                                src="<?= h($food['image']) ?>"
                                alt="<?= h($food['name']) ?>"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <div class="img-empty">
                                Chưa có ảnh
                            </div>
                        <?php endif; ?>

                        <div class="food-body">

                            <span class="food-cat">
                                <?= h($food['category']) ?>
                            </span>

                            <h3 class="food-name">
                                <a href="product.php?id=<?= (int)$food['id'] ?>">
                                    <?= h($food['name']) ?>
                                </a>
                            </h3>

                            <p class="food-price">
                                <?= money($food['price']) ?>
                            </p>

                            <div class="food-actions">

                                <a
                                    class="btn-view"
                                    href="product.php?id=<?= (int)$food['id'] ?>"
                                >
                                    Chi tiết
                                </a>

                                <?php if ((int)$food['stock'] > 0): ?>

                                    <a
                                        class="btn-add"
                                        href="cart.php?action=add&id=<?= (int)$food['id'] ?>&qty=1"
                                    >
                                        Thêm
                                    </a>

                                <?php else: ?>

                                    <button
                                        class="btn-add"
                                        type="button"
                                        disabled
                                    >
                                        Hết hàng
                                    </button>

                                <?php endif; ?>

                            </div>

                        </div>

                    </article>

                </div>

            <?php endforeach; ?>

        </div>

        <!-- Thanh phân trang -->
        <?php
        echo pagination_html(
            $page,
            $pages,
            [
                'q' => $q,
                'category' => $category
            ]
        );
        ?>

    <?php endif; ?>

</section>

<?php require_once __DIR__ . '/footer.php'; ?>
