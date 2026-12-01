
<?php
require_once __DIR__ . '/config.php';
require_admin();

$page_title = 'Quản lý món ăn';
$error = '';
$editing = null;

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function food_redirect() {
    header('Location: admin_foods.php');
    exit;
}

// Upload ảnh JPG, PNG, WEBP, GIF (tối đa 2 MB)
function upload_food_image($file) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Không thể tải ảnh lên.');
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Ảnh không được vượt quá 2 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))
        ->file($file['tmp_name']);

    $types = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif'
    ];

    if (!isset($types[$mime]) ||
        @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException(
            'Chỉ chấp nhận ảnh JPG, PNG, WEBP hoặc GIF.'
        );
    }

    $folder = __DIR__ . '/uploads';

    if (!is_dir($folder) &&
        !mkdir($folder, 0755, true)) {
        throw new RuntimeException('Không thể tạo thư mục uploads.');
    }

    $filename = bin2hex(random_bytes(16))
        . '.' . $types[$mime];

    $path = $folder . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $path)) {
        throw new RuntimeException('Lưu ảnh thất bại.');
    }

    return 'uploads/' . $filename;
}

// Xử lý POST: thêm, sửa, ẩn/hiện, xóa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    $id = filter_var(
        $_POST['id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ.');
    }

    // Ẩn hoặc hiện món
    if ($action === 'toggle') {
        if (!$id || $id < 1) {
            $error = 'Mã món ăn không hợp lệ.';
        } else {
            $stmt = $conn->prepare(
                'UPDATE foods
                 SET is_hidden = 1 - is_hidden
                 WHERE id = ?'
            );
            $stmt->bind_param('i', $id);
            $stmt->execute();

            $changed = $stmt->affected_rows;
            $stmt->close();

            $_SESSION['flash'] = $changed
                ? 'Đã cập nhật trạng thái món ăn.'
                : 'Không tìm thấy món ăn.';

            food_redirect();
        }
    }

    // Xóa món bằng POST
    if ($action === 'delete') {
        if (!$id || $id < 1) {
            $error = 'Mã món ăn không hợp lệ.';
        } else {
            // Kiểm tra món đã từng được đặt chưa
            $stmt = $conn->prepare(
                'SELECT COUNT(*) AS total
                 FROM order_details
                 WHERE food_id = ?'
            );
            $stmt->bind_param('i', $id);
            $stmt->execute();

            $used = (int)$stmt->get_result()
                ->fetch_assoc()['total'];

            $stmt->close();

            if ($used > 0) {
                $_SESSION['flash'] =
                    'Món đã có đơn, hãy ẩn món thay vì xóa';
                food_redirect();
            }

            try {
                $stmt = $conn->prepare(
                    'DELETE FROM foods WHERE id = ?'
                );
                $stmt->bind_param('i', $id);
                $stmt->execute();

                $deleted = $stmt->affected_rows;
                $stmt->close();

                $_SESSION['flash'] = $deleted
                    ? 'Xóa món ăn thành công!'
                    : 'Không tìm thấy món ăn.';

                food_redirect();

            } catch (mysqli_sql_exception $e) {
                // Trường hợp món vừa được tham chiếu
                // bởi một đơn hàng khác
                $_SESSION['flash'] =
                    'Món đã có đơn, hãy ẩn món thay vì xóa';
                food_redirect();
            }
        }
    }

    // Thêm hoặc sửa món
    if ($action === 'save') {
        $name = trim($_POST['name'] ?? '');
        $category = $_POST['category'] ?? '';

        $price = filter_var(
            $_POST['price'] ?? null,
            FILTER_VALIDATE_INT
        );

        $stock = filter_var(
            $_POST['stock'] ?? null,
            FILTER_VALIDATE_INT
        );

        $description = trim($_POST['description'] ?? '');

        $editing = [
            'id' => $id ?: 0,
            'name' => $name,
            'category' => $category,
            'price' => $_POST['price'] ?? '',
            'stock' => $_POST['stock'] ?? '',
            'description' => $description,
            'image' => ''
        ];

        if ($name === '' || mb_strlen($name) > 150) {
            $error = 'Tên món phải có từ 1 đến 150 ký tự.';

        } elseif (!in_array($category, $CATEGORIES, true)) {
            $error = 'Danh mục không hợp lệ.';

        } elseif ($price === false ||
                  $price < 1 ||
                  $price > 10000000) {
            $error = 'Giá phải là số nguyên từ 1 đến 10.000.000 đồng.';

        } elseif ($stock === false || $stock < 0) {
            $error = 'Số lượng tồn kho không hợp lệ.';

        } elseif ($id === false ||
                  $id === null ||
                  $id < 0) {
            $error = 'Mã món ăn không hợp lệ.';

        } else {
            $old_image = '';

            if ($id > 0) {
                $stmt = $conn->prepare(
                    'SELECT image FROM foods WHERE id = ?'
                );
                $stmt->bind_param('i', $id);
                $stmt->execute();

                $old_food = $stmt->get_result()
                    ->fetch_assoc();

                $stmt->close();

                if (!$old_food) {
                    $error = 'Không tìm thấy món ăn cần sửa.';
                } else {
                    $old_image = $old_food['image'];
                }
            }

            $editing['image'] = $old_image;

            if ($error === '') {
                $new_image = '';

                try {
                    $new_image = upload_food_image(
                        $_FILES['image'] ?? null
                    );

                    $image = $new_image !== ''
                        ? $new_image
                        : $old_image;

                    if ($id > 0) {
                        $stmt = $conn->prepare(
                            'UPDATE foods
                             SET name=?, category=?, price=?,
                                 image=?, description=?, stock=?
                             WHERE id=?'
                        );

                        $stmt->bind_param(
                            'ssissii',
                            $name, $category, $price,
                            $image, $description, $stock, $id
                        );

                    } else {
                        $stmt = $conn->prepare(
                            'INSERT INTO foods
                             (name, category, price, image,
                              description, stock, is_hidden)
                             VALUES (?, ?, ?, ?, ?, ?, 0)'
                        );

                        $stmt->bind_param(
                            'ssissi',
                            $name, $category, $price,
                            $image, $description, $stock
                        );
                    }

                    $stmt->execute();
                    $stmt->close();

                    $_SESSION['flash'] = $id > 0
                        ? 'Cập nhật món ăn thành công!'
                        : 'Thêm món ăn thành công!';

                    food_redirect();

                } catch (Throwable $e) {
                    if ($new_image !== '') {
                        $new_path = __DIR__ . '/' . $new_image;

                        if (is_file($new_path)) {
                            unlink($new_path);
                        }
                    }

                    $error = $e instanceof RuntimeException
                        ? $e->getMessage()
                        : 'Không thể lưu món ăn.';
                }
            }
        }
    }
}

// Lấy món cần sửa
if ($editing === null && isset($_GET['edit'])) {
    $edit_id = filter_var(
        $_GET['edit'],
        FILTER_VALIDATE_INT
    );

    if ($edit_id && $edit_id > 0) {
        $stmt = $conn->prepare(
            'SELECT * FROM foods WHERE id = ?'
        );
        $stmt->bind_param('i', $edit_id);
        $stmt->execute();

        $editing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$editing) {
            $error = 'Không tìm thấy món ăn.';
        }
    }
}

// PHÂN TRANG: 8 món mỗi trang
$total_result = $conn->query(
    'SELECT COUNT(*) AS total FROM foods'
);
$total_foods = (int)$total_result
    ->fetch_assoc()['total'];

$page_input = $_GET['page'] ?? 1;

// Tránh page dạng mảng gây lỗi
if (!is_scalar($page_input)) {
    $page_input = 1;
}

$pagination = paginate(
    $total_foods,
    8,
    $page_input
);

$current_page = $pagination['page'];
$total_pages = $pagination['pages'];
$offset = $pagination['offset'];
$per_page = $pagination['per_page'];

$stmt = $conn->prepare(
    'SELECT *
     FROM foods
     ORDER BY id DESC
     LIMIT ? OFFSET ?'
);

$stmt->bind_param('ii', $per_page, $offset);
$stmt->execute();

$foods = $stmt->get_result()
    ->fetch_all(MYSQLI_ASSOC);

$stmt->close();

require __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Quản lý món ăn</h2>

    <a href="index.php" class="btn btn-success">
        &larr; Về trang chủ
    </a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger">
        <?= h($error) ?>
    </div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-body p-4">

        <h4 class="mb-4">
            <?= $editing ? 'Chỉnh sửa món ăn' : 'Thêm món ăn mới' ?>
        </h4>

        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save">

            <input type="hidden" name="csrf_token"
                   value="<?= h($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="id"
                   value="<?= (int)($editing['id'] ?? 0) ?>">

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">Tên món ăn</label>
                    <input type="text" name="name"
                           class="form-control"
                           maxlength="150" required
                           value="<?= h($editing['name'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Danh mục</label>

                    <select name="category" class="form-select">
                        <?php foreach ($CATEGORIES as $cat): ?>
                            <option value="<?= h($cat) ?>"
                                <?= ($editing['category'] ?? '') === $cat
                                    ? 'selected' : '' ?>>
                                <?= h($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Giá bán (đ)</label>

                    <input type="number" name="price"
                           class="form-control"
                           min="1" max="10000000"
                           step="1" required
                           value="<?= h($editing['price'] ?? '') ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Số lượng tồn kho</label>

                    <input type="number" name="stock"
                           class="form-control"
                           min="0" step="1" required
                           value="<?= h($editing['stock'] ?? 0) ?>">
                </div>

                <div class="col-12">
                    <label class="form-label">Mô tả món ăn</label>

                    <textarea name="description"
                              class="form-control"
                              rows="3"><?= h($editing['description'] ?? '') ?></textarea>
                </div>

                <div class="col-12">
                    <label class="form-label">Hình ảnh món ăn</label>

                    <input type="file"
                           name="image"
                           class="form-control"
                           accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif">

                    <small class="text-muted">
                        Chọn ảnh JPG, PNG, WEBP hoặc GIF, tối đa 2 MB.
                    </small>

                    <?php if (!empty($editing['image'])): ?>
                        <div class="mt-3">
                            <p class="mb-2">Ảnh hiện tại:</p>

                            <img src="<?= h($editing['image']) ?>"
                                 alt="Ảnh món ăn"
                                 width="160"
                                 style="border-radius:10px;max-width:100%;">

                            <p class="text-muted mt-2">
                                Không chọn ảnh mới thì giữ nguyên ảnh cũ.
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <?= $editing ? 'Lưu thay đổi' : 'Thêm món ăn' ?>
                </button>

                <?php if ($editing): ?>
                    <a href="admin_foods.php" class="btn btn-secondary">
                        Hủy sửa
                    </a>
                <?php endif; ?>
            </div>
        </form>

    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">

        <h4 class="mb-3">
            Danh sách món ăn (<?= $total_foods ?>)
        </h4>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Ảnh</th>
                        <th>Tên món</th>
                        <th>Danh mục</th>
                        <th>Giá</th>
                        <th>Tồn kho</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($foods)): ?>
                        <tr>
                            <td colspan="8" class="text-center">
                                Chưa có món ăn nào.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($foods as $food): ?>
                        <tr>
                            <td><?= (int)$food['id'] ?></td>

                            <td>
                                <?php if ($food['image']): ?>
                                    <img src="<?= h($food['image']) ?>"
                                         alt="<?= h($food['name']) ?>"
                                         width="70" height="60"
                                         style="object-fit:cover;border-radius:6px;">
                                <?php else: ?>
                                    Chưa có ảnh
                                <?php endif; ?>
                            </td>

                            <td><?= h($food['name']) ?></td>
                            <td><?= h($food['category']) ?></td>
                            <td><?= money($food['price']) ?></td>
                            <td><?= (int)$food['stock'] ?></td>

                            <td>
                                <?php if ($food['is_hidden']): ?>
                                    <span class="badge bg-secondary">
                                        Đang ẩn
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success">
                                        Đang bán
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="d-flex gap-2 flex-wrap">

                                    <a class="btn btn-sm btn-primary"
                                       href="admin_foods.php?edit=<?= (int)$food['id'] ?>">
                                        Sửa
                                    </a>

                                    <form method="post">
                                        <input type="hidden" name="action"
                                               value="toggle">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$food['id'] ?>">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= h($_SESSION['csrf_token']) ?>">

                                        <button type="submit"
                                                class="btn btn-sm btn-warning"
                                                onclick="return confirm('Đổi trạng thái món ăn này?')">
                                            <?= $food['is_hidden'] ? 'Hiện' : 'Ẩn' ?>
                                        </button>
                                    </form>

                                    <form method="post"
                                          onsubmit="return confirm('Bạn chắc chắn muốn xóa món ăn này?')">

                                        <input type="hidden" name="action"
                                               value="delete">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$food['id'] ?>">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= h($_SESSION['csrf_token']) ?>">

                                        <button type="submit"
                                                class="btn btn-sm btn-danger">
                                            Xóa
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>

        <div class="mt-3">
            <?= pagination_html($current_page, $total_pages) ?>
        </div>

    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
